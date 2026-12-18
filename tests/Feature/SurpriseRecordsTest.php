<?php

namespace Tests\Feature;

use App\Enums\Surprise\LedgerType;
use App\Enums\Surprise\PaymentStatus;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Models\SurpriseLedgerEntry;
use App\Models\SurprisePayment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

/**
 * Cartes surprises : heure d'ouverture dans le fuseau du destinataire,
 * historique financier intouchable, ID de transaction à usage unique,
 * fichiers supprimés 6 mois après l'ouverture.
 */
class SurpriseRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_ouverture_se_regle_a_l_heure_locale_du_destinataire(): void
    {
        $card = SurpriseCard::factory()->make(['timezone' => 'America/Toronto']);

        $card->opensAtLocal('2027-07-14 00:00');
        $card->save();

        // Minuit à Toronto (heure d'été) = 4 h à Lomé.
        $this->assertSame('2027-07-14 04:00:00', $card->fresh()->opens_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-07-14 00:00', $card->fresh()->localOpeningTime()->format('Y-m-d H:i'));
    }

    public function test_le_nouvel_an_s_ouvre_a_minuit_chez_le_destinataire(): void
    {
        $paris = SurpriseCard::factory()->make(['timezone' => 'Europe/Paris'])->opensAtNewYear(2027);
        $lome = SurpriseCard::factory()->make()->opensAtNewYear(2027);

        $this->assertSame('2026-12-31 23:00:00', $paris->opens_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-01 00:00:00', $lome->opens_at->format('Y-m-d H:i:s'));
    }

    public function test_un_fuseau_inconnu_revient_au_togo(): void
    {
        $this->assertSame('Europe/Brussels', SurpriseCard::normalizeTimezone('Europe/Brussels'));
        $this->assertSame('Africa/Lome', SurpriseCard::normalizeTimezone('Asia/Tokyo'));
        $this->assertSame('Africa/Lome', SurpriseCard::normalizeTimezone(null));
    }

    public function test_la_carte_reste_verrouillee_jusqu_a_l_heure_d_ouverture(): void
    {
        Carbon::setTestNow('2027-03-13 23:59:00');
        $card = SurpriseCard::factory()->create()->opensAtLocal('2027-03-14 00:00');

        $this->assertTrue($card->isLocked());

        Carbon::setTestNow('2027-03-14 00:00:00');
        $this->assertFalse($card->isLocked());
    }

    public function test_deux_cartes_au_meme_prenom_et_a_la_meme_date_n_ont_pas_la_meme_graine(): void
    {
        $first = SurpriseCard::factory()->create(['recipient_name' => 'Afi', 'opens_at' => '2027-03-14 00:00:00']);
        $second = SurpriseCard::factory()->create(['recipient_name' => 'Afi', 'opens_at' => '2027-03-14 00:00:00']);

        $this->assertNotSame($first->seed, $second->seed);

        $seed = $first->seed;
        $first->update(['recipient_name' => 'Afiwa']);
        $this->assertNotSame($seed, $first->seed);
    }

    public function test_une_ligne_de_l_historique_ne_se_modifie_ni_ne_se_supprime(): void
    {
        $entry = SurpriseLedgerEntry::factory()->create(['amount' => 500]);

        try {
            $entry->update(['amount' => 250]);
            $this->fail('La modification aurait dû être refusée.');
        } catch (LogicException) {
        }

        try {
            $entry->delete();
            $this->fail('La suppression aurait dû être refusée.');
        } catch (LogicException) {
        }

        $this->assertSame(500, $entry->fresh()->amount);
    }

    public function test_une_erreur_de_l_historique_se_corrige_par_une_nouvelle_ligne(): void
    {
        $entry = SurpriseLedgerEntry::factory()->create(['amount' => 500, 'card_id' => 7]);

        $correction = $entry->correct(-250, 'Montant saisi en double');

        $this->assertSame(LedgerType::Correction, $correction->type);
        $this->assertTrue($entry->is($correction->corrected));
        $this->assertSame(7, $correction->card_id);
        $this->assertSame(250, (int) SurpriseLedgerEntry::sum('amount'));
    }

    public function test_un_id_de_transaction_ne_peut_servir_qu_une_fois(): void
    {
        SurprisePayment::factory()->create(['transaction_id' => 'CI2301.12AB']);

        $this->expectException(UniqueConstraintViolationException::class);
        SurprisePayment::factory()->create(['transaction_id' => 'ci 2301 12ab']);
    }

    public function test_un_id_refuse_peut_etre_saisi_a_nouveau(): void
    {
        $rejected = SurprisePayment::factory()->create(['transaction_id' => 'CI2301.12AB']);
        $rejected->status = PaymentStatus::Rejected;
        $rejected->save();

        $retry = SurprisePayment::factory()->create(['transaction_id' => 'CI2301.12AB']);

        $this->assertNull($rejected->fresh()->transaction_ref);
        $this->assertSame('CI230112AB', $retry->transaction_ref);
    }

    public function test_photos_et_vocaux_sont_supprimes_six_mois_apres_l_ouverture(): void
    {
        Storage::fake(SurpriseCardMedia::DISK);
        $old = SurpriseCardMedia::factory()->for(SurpriseCard::factory()->opened(now()->subMonths(6)->subDay()), 'card')->create();
        $recent = SurpriseCardMedia::factory()->for(SurpriseCard::factory()->opened(now()->subMonths(5)), 'card')->create();
        $neverOpened = SurpriseCardMedia::factory()->for(SurpriseCard::factory()->create(['opens_at' => now()->subYear()]), 'card')->create();
        foreach ([$old, $recent, $neverOpened] as $media) {
            Storage::disk(SurpriseCardMedia::DISK)->put($media->path, 'x');
        }

        $this->artisan('model:prune', ['--model' => [SurpriseCardMedia::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        Storage::disk(SurpriseCardMedia::DISK)->assertMissing($old->path);
        $this->assertModelExists($old->card);
        $this->assertModelExists($recent);
        $this->assertModelExists($neverOpened);
    }
}
