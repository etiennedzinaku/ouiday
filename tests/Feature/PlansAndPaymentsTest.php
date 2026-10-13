<?php

namespace Tests\Feature;

use App\Enums\WeddingPlan;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlansAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    /* ---------------- Limite d'invitations ---------------- */

    public function test_la_version_d_essai_limite_le_nombre_d_invitations(): void
    {
        $wedding = Wedding::factory()->trial()->create();
        Guest::factory()->for($wedding)->count(10)->create();

        $this->actingAs($wedding->user)->post('/mon-mariage/invites', ['full_name' => 'Onzième', 'max_companions' => 0])
            ->assertRedirect(route('couple.plan'));
        $this->actingAs($wedding->user)->get('/mon-mariage/invites/ajouter')->assertRedirect(route('couple.plan'));

        $this->assertSame(10, $wedding->guests()->count());
    }

    public function test_l_import_s_arrete_a_la_limite_de_la_formule(): void
    {
        $wedding = Wedding::factory()->trial()->create();
        Guest::factory()->for($wedding)->count(9)->create();
        $csv = UploadedFile::fake()->createWithContent('invites.csv', "nom,telephone\nAma Mensah,90000001\nKofi Lawson,90000002\nEsi Ayité,90000003\n");

        $this->actingAs($wedding->user)->post('/mon-mariage/invites/importer', ['file' => $csv])
            ->assertRedirect()
            ->assertSessionHas('import', fn ($import) => $import['created'] === 1 && $import['over_limit'] === 2);

        $this->assertSame(10, $wedding->guests()->count());
    }

    /* ---------------- Paiement (simulation) ---------------- */

    public function test_paiement_simule_active_la_formule(): void
    {
        $wedding = Wedding::factory()->trial()->create();

        $response = $this->actingAs($wedding->user)->post('/mon-mariage/formule', ['plan' => 'premium']);
        $payment = Payment::sole();
        $response->assertRedirect(route('couple.plan.simulation', $payment));
        $this->assertSame(45000, $payment->amount);

        $this->actingAs($wedding->user)->get("/mon-mariage/formule/paiement/{$payment->id}")->assertOk()->assertSee('45 000');
        $this->actingAs($wedding->user)->post("/mon-mariage/formule/paiement/{$payment->id}", ['result' => 'paid'])
            ->assertRedirect(route('couple.plan'));

        $wedding->refresh();
        $this->assertTrue($wedding->isPaid());
        $this->assertSame(WeddingPlan::Premium, $wedding->plan);
        $this->assertSame(300, $wedding->maxGuests());
    }

    public function test_un_paiement_refuse_n_active_rien(): void
    {
        $wedding = Wedding::factory()->trial()->create();
        $payment = Payment::factory()->for($wedding)->create();

        $this->actingAs($wedding->user)->post("/mon-mariage/formule/paiement/{$payment->id}", ['result' => 'failed']);

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPaid());
    }

    public function test_passer_a_la_formule_superieure_coute_la_difference(): void
    {
        $wedding = Wedding::factory()->create(['plan' => WeddingPlan::Essentiel]);

        $this->actingAs($wedding->user)->post('/mon-mariage/formule', ['plan' => 'prestige']);

        $this->assertSame(75000 - 25000, Payment::sole()->amount);
    }

    public function test_impossible_de_payer_une_formule_inferieure_ou_trop_petite(): void
    {
        $paid = Wedding::factory()->create(['plan' => WeddingPlan::Premium]);
        $this->actingAs($paid->user)->post('/mon-mariage/formule', ['plan' => 'essentiel'])->assertRedirect();

        $big = Wedding::factory()->trial()->create();
        Guest::factory()->for($big)->count(101)->create();
        config(['ouiday.trial_max_guests' => 200]);
        $this->actingAs($big->user)->post('/mon-mariage/formule', ['plan' => 'essentiel'])->assertRedirect();

        $this->assertSame(0, Payment::count());
    }

    public function test_un_couple_ne_peut_pas_valider_le_paiement_d_un_autre(): void
    {
        $payment = Payment::factory()->create();
        $intruder = Wedding::factory()->trial()->create();

        $this->actingAs($intruder->user)->post("/mon-mariage/formule/paiement/{$payment->id}", ['result' => 'paid'])->assertNotFound();
        $this->assertFalse($payment->wedding->fresh()->isPaid());
    }

    /* ---------------- Paiement réel (FedaPay) ---------------- */

    public function test_fedapay_redirige_vers_la_page_de_paiement_puis_verifie_le_statut(): void
    {
        config(['ouiday.payments.provider' => 'fedapay', 'ouiday.payments.fedapay.secret_key' => 'sk_sandbox_test']);
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/4242/token' => Http::response(['token' => 'tok', 'url' => 'https://process.fedapay.com/tok']),
            'sandbox-api.fedapay.com/v1/transactions/4242' => Http::response(['v1/transaction' => ['id' => 4242, 'status' => 'approved']]),
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['v1/transaction' => ['id' => 4242, 'status' => 'pending']]),
        ]);
        $wedding = Wedding::factory()->trial()->create();

        $this->actingAs($wedding->user)->post('/mon-mariage/formule', ['plan' => 'essentiel'])
            ->assertRedirect('https://process.fedapay.com/tok');

        $payment = Payment::sole();
        $this->assertSame('fedapay', $payment->provider);
        $this->assertSame('4242', $payment->provider_reference);

        // Le retour ne suffit pas : le statut est redemandé à FedaPay.
        $this->actingAs($wedding->user)->get("/paiement/{$payment->id}/retour?status=approved")->assertRedirect(route('couple.plan'));

        $this->assertTrue($payment->fresh()->isPaid());
        $this->assertSame(WeddingPlan::Essentiel, $wedding->fresh()->plan);
    }

    public function test_fedapay_un_retour_non_approuve_n_active_rien(): void
    {
        config(['ouiday.payments.provider' => 'fedapay', 'ouiday.payments.fedapay.secret_key' => 'sk_sandbox_test']);
        Http::fake(['sandbox-api.fedapay.com/v1/transactions/99' => Http::response(['v1/transaction' => ['id' => 99, 'status' => 'declined']])]);
        $payment = Payment::factory()->create(['provider' => 'fedapay', 'provider_reference' => '99']);

        $this->get("/paiement/{$payment->id}/retour?status=approved")->assertRedirect();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertFalse($payment->wedding->fresh()->isPaid());
    }

    /* ---------------- Admin ---------------- */

    public function test_l_admin_active_une_formule_payee_en_especes(): void
    {
        $admin = User::factory()->admin()->create();
        $wedding = Wedding::factory()->trial()->create();

        $this->actingAs($admin)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige', 'amount' => 70000])->assertRedirect();

        $this->assertSame(WeddingPlan::Prestige, $wedding->fresh()->plan);
        $this->assertSame(70000, Payment::sole()->amount);
        $this->assertSame('manuel', Payment::sole()->provider);

        $this->actingAs($wedding->user)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige'])->assertForbidden();
    }
}
