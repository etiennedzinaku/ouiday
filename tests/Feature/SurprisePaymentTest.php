<?php

namespace Tests\Feature;

use App\Enums\Surprise\CardStatus;
use App\Enums\Surprise\LedgerType;
use App\Enums\Surprise\PaymentStatus;
use App\Enums\Surprise\RejectionReason;
use App\Models\SurpriseAmbassador;
use App\Models\SurpriseBlockedPhone;
use App\Models\SurpriseCard;
use App\Models\SurpriseLedgerEntry;
use App\Models\SurprisePayment;
use App\Models\SurprisePromoCode;
use App\Models\User;
use App\Support\Surprise\Payments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Paiement d'une carte surprise par Flooz / T-Money : déclaration,
 * validation ou refus par l'admin, et les règles (ID unique, 3 refus,
 * double paiement, montant incomplet, contact après 2 h).
 */
class SurprisePaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-10 12:00:00');
        config(['surprise.payment_numbers' => ['flooz' => '22879721482', 'tmoney' => '22892812489']]);
        $this->admin = User::factory()->admin()->create();
    }

    private function readyCard(array $attributes = []): SurpriseCard
    {
        return SurpriseCard::factory()->create(['recipient_name' => 'Afi', 'sender_name' => 'Kofi', 'age' => 25, 'opens_at' => '2027-03-14 00:00:00', ...$attributes]);
    }

    private function declare(SurpriseCard $card, array $data = [])
    {
        return $this->post(route('surprise.payment.store', $card->owner_token), [
            'network' => 'flooz',
            'transaction_id' => 'CI270110.1200.A00001',
            'payer_phone' => '90 12 34 56',
            ...$data,
        ]);
    }

    private function ambassadorCode(string $phone = '+22899000000'): SurprisePromoCode
    {
        return SurprisePromoCode::factory()->for(SurpriseAmbassador::factory()->create(['phone' => $phone]), 'ambassador')->create(['code' => 'KOFI47']);
    }

    public function test_une_carte_incomplete_renvoie_a_la_question_oubliee(): void
    {
        $card = $this->readyCard(['sender_name' => null]);

        $this->get(route('surprise.payment.show', $card->owner_token))
            ->assertRedirect(route('surprise.builder.edit', $card->owner_token))
            ->assertSessionHas('surprise_missing', 'sender');
    }

    public function test_la_page_de_paiement_montre_le_prix_avec_code_et_les_numeros(): void
    {
        $card = $this->readyCard(['promo_code_id' => SurprisePromoCode::findForInput('LANCEMENT')->id]);

        $this->get(route('surprise.payment.show', $card->owner_token))
            ->assertOk()
            ->assertSeeInOrder(['500 F', '250 F'])
            ->assertSee('79 72 14 82')
            ->assertSee('92 81 24 89')
            ->assertSee('Ajoute la capture du SMS');
    }

    public function test_declarer_son_paiement_met_la_carte_en_verification(): void
    {
        Storage::fake('local');
        $card = $this->readyCard();

        $this->declare($card, ['screenshot' => UploadedFile::fake()->image('sms.jpg')])
            ->assertRedirect(route('surprise.payment.waiting', $card->owner_token));

        $payment = SurprisePayment::sole();
        $card->refresh();
        $this->assertSame(CardStatus::PendingVerification, $card->status);
        $this->assertSame('+22890123456', $card->sender_phone);
        $this->assertSame(500, $card->price);
        $this->assertSame(500, $payment->amount_expected);
        Storage::disk('local')->assertExists($payment->screenshot_path);

        $this->get(route('surprise.payment.waiting', $card->owner_token))->assertOk()->assertSee('Vérification en cours');
        $this->getJson(route('surprise.payment.status', $card->owner_token))->assertJson(['state' => 'pending']);
    }

    public function test_valider_active_la_carte_et_l_ecrit_dans_l_historique(): void
    {
        $card = $this->readyCard(['promo_code_id' => SurprisePromoCode::findForInput('LANCEMENT')->id]);
        $this->declare($card);

        $this->actingAs($this->admin)->post(route('admin.surprise.payments.validate', SurprisePayment::sole()))->assertRedirect();

        $card->refresh();
        $this->assertSame(CardStatus::Active, $card->status);
        $this->assertNotNull($card->gift_token);
        $this->assertSame([['card_payment', 250]], SurpriseLedgerEntry::all()->map(fn ($entry) => [$entry->type->value, $entry->amount])->all());
        $this->get(route('surprise.payment.waiting', $card->owner_token))->assertSee('Ta carte est prête')->assertSee(route('surprise.card', $card->gift_token));
    }

    public function test_un_code_ambassadeur_lui_rapporte_100_f_a_la_validation_seulement(): void
    {
        $code = $this->ambassadorCode();
        $card = $this->readyCard(['promo_code_id' => $code->id]);
        $this->declare($card);

        $this->assertSame(0, SurpriseLedgerEntry::where('type', LedgerType::CommissionEarned)->count());

        Payments::validate(SurprisePayment::sole(), $this->admin);

        $commission = SurpriseLedgerEntry::where('type', LedgerType::CommissionEarned)->sole();
        $this->assertSame(100, $commission->amount);
        $this->assertSame($code->ambassador_id, $commission->ambassador_id);
    }

    public function test_on_ne_peut_pas_utiliser_son_propre_code(): void
    {
        $card = $this->readyCard(['promo_code_id' => $this->ambassadorCode('+22890123456')->id]);

        $this->declare($card)->assertSessionHasErrors(['payer_phone' => 'Tu ne peux pas utiliser ton propre code. Retire-le pour continuer.']);
        $this->assertSame(0, SurprisePayment::count());
    }

    public function test_un_id_deja_utilise_est_refuse_automatiquement(): void
    {
        $this->declare($this->readyCard());
        $other = $this->readyCard();

        $this->declare($other, ['transaction_id' => 'ci270110 1200 a00001', 'payer_phone' => '91 00 00 00'])
            ->assertSessionHasErrors(['transaction_id' => 'Cet ID de transaction a déjà été utilisé. Vérifie le SMS de ton paiement.']);

        $refused = SurprisePayment::where('card_id', $other->id)->sole();
        $this->assertSame(RejectionReason::DuplicateId, $refused->rejection_reason);
        $this->assertNotSame(CardStatus::PendingVerification, $other->fresh()->status);
    }

    public function test_trois_refus_pour_un_meme_numero_le_bloquent(): void
    {
        foreach (['A1', 'A2', 'A3'] as $id) {
            $card = $this->readyCard();
            $this->declare($card, ['transaction_id' => "CI{$id}XXXX"]);
            Payments::reject(SurprisePayment::latest('id')->first(), RejectionReason::IdNotFound, admin: $this->admin);
        }

        $this->assertTrue(SurpriseBlockedPhone::isBlocked('+22890123456'));
        $this->get(route('surprise.payment.waiting', $card->owner_token))->assertSee('Numéro bloqué')->assertSee('wa.me/');

        $this->declare($this->readyCard(), ['transaction_id' => 'CINOUVEAU1'])
            ->assertSessionHasErrors(['payer_phone' => 'Ce numéro est bloqué après plusieurs paiements refusés. Contacte-nous sur WhatsApp.']);
    }

    public function test_un_id_introuvable_peut_etre_corrige(): void
    {
        $card = $this->readyCard();
        $this->declare($card, ['transaction_id' => 'CIFAUTE']);
        Payments::reject(SurprisePayment::sole(), RejectionReason::IdNotFound, admin: $this->admin);

        $this->get(route('surprise.payment.show', $card->owner_token))->assertSee('Nous n\'avons pas trouvé l\'ID', false);
        $this->declare($card, ['transaction_id' => 'CIFAUTE'])->assertRedirect(route('surprise.payment.waiting', $card->owner_token));
        $this->assertSame(2, $card->payments()->count());
    }

    public function test_un_montant_incomplet_est_garde_et_le_client_paie_ce_qui_manque(): void
    {
        $card = $this->readyCard();
        $this->declare($card);

        $this->actingAs($this->admin)->post(route('admin.surprise.payments.reject', SurprisePayment::sole()), ['reason' => 'wrong_amount'])
            ->assertSessionHasErrors('amount_received');
        $this->actingAs($this->admin)->post(route('admin.surprise.payments.reject', SurprisePayment::sole()), ['reason' => 'wrong_amount', 'amount_received' => 300]);

        $this->assertSame(200, $card->fresh()->amountDue());
        $this->get(route('surprise.payment.show', $card->owner_token))->assertSee('il manque <strong>200 F</strong>', false);

        // L'argent reçu garde son ID : il ne peut pas resservir.
        $this->declare($card)->assertSessionHasErrors('transaction_id');

        $this->declare($card, ['transaction_id' => 'CICOMPLEMENT1']);
        $complement = SurprisePayment::where('transaction_id', 'CICOMPLEMENT1')->sole();
        $this->assertSame(200, $complement->amount_expected);

        Payments::validate($complement, $this->admin);

        $this->assertTrue($card->fresh()->isActive());
        $this->assertSame(500, (int) SurpriseLedgerEntry::where('type', LedgerType::CardPayment)->sum('amount'));
    }

    public function test_un_second_paiement_d_une_carte_active_est_a_rembourser(): void
    {
        $card = $this->readyCard();
        $this->declare($card);
        $this->declare($card, ['transaction_id' => 'CIDOUBLON1']);
        [$first, $second] = SurprisePayment::orderBy('id')->get();

        Payments::validate($first, $this->admin);
        Payments::validate($second, $this->admin);

        $this->assertSame(PaymentStatus::RefundDue, $second->fresh()->status);
        $this->assertSame(500, SurpriseLedgerEntry::where('type', LedgerType::RefundDue)->sole()->amount);
    }

    public function test_me_contacter_apparait_seulement_apres_deux_heures(): void
    {
        $card = $this->readyCard();
        $this->declare($card);

        $this->get(route('surprise.payment.waiting', $card->owner_token))->assertDontSee('Me contacter');

        Carbon::setTestNow(now()->addMinutes(121));
        $this->get(route('surprise.payment.waiting', $card->owner_token))->assertSee('Me contacter')->assertSee('wa.me/22879721482', false);
    }

    public function test_j_ai_deja_paye_retrouve_la_carte_avec_le_numero_et_l_id(): void
    {
        $card = $this->readyCard();
        $this->declare($card);

        $this->post(route('surprise.recover.find'), ['payer_phone' => '+228 90 12 34 56', 'transaction_id' => 'ci270110.1200.a00001'])
            ->assertRedirect(route('surprise.payment.waiting', $card->owner_token));

        $this->post(route('surprise.recover.find'), ['payer_phone' => '90123456', 'transaction_id' => 'AUTRE'])
            ->assertSessionHasErrors('transaction_id');
        $this->post(route('surprise.recover.find'), ['payer_phone' => '90123456'])->assertSessionHasErrors('transaction_id');
    }

    public function test_le_code_promo_se_change_seulement_avant_le_paiement(): void
    {
        $card = $this->readyCard();

        $this->post(route('surprise.payment.code', $card->owner_token), ['code' => 'lancement'])->assertSessionHas('status');
        $this->assertNotNull($card->fresh()->promo_code_id);
        $this->post(route('surprise.payment.code', $card->owner_token), ['code' => 'FAUX'])->assertSessionHasErrors('code');

        $this->declare($card);
        $this->delete(route('surprise.payment.code.remove', $card->owner_token))->assertForbidden();
        $this->assertSame(250, $card->fresh()->price);
    }

    public function test_remplir_sa_carte_rapidement_n_empeche_pas_de_payer_juste_apres(): void
    {
        $card = $this->readyCard();

        foreach (range(1, 15) as $ignored) {
            $this->patchJson(route('surprise.builder.update', $card->owner_token), ['step' => 'recipient', 'data' => ['name' => 'Afi']])->assertOk();
        }

        $this->declare($card)->assertRedirect(route('surprise.payment.waiting', $card->owner_token));
    }

    public function test_seul_l_admin_voit_et_traite_les_paiements(): void
    {
        $this->declare($this->readyCard());
        $payment = SurprisePayment::sole();

        $this->get(route('admin.surprise.payments'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('admin.surprise.payments.validate', $payment))->assertForbidden();
        $this->assertTrue($payment->fresh()->isPending());

        $this->actingAs($this->admin)->get(route('admin.surprise.payments'))->assertOk()->assertSee('CI270110.1200.A00001');
    }
}
