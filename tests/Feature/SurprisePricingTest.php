<?php

namespace Tests\Feature;

use App\Models\SurprisePromoCode;
use App\Support\Surprise\AmbassadorCode;
use App\Support\Surprise\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Cartes surprises : prix selon l'offre de lancement et le code promo,
 * commission des ambassadeurs, codes ambassadeurs sans caractère ambigu.
 */
class SurprisePricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pendant_le_lancement_un_code_fait_passer_la_carte_de_500_a_250(): void
    {
        $code = SurprisePromoCode::factory()->create();
        $lastLaunchMinute = Carbon::parse('2027-01-31 23:59:00');

        $this->assertSame(500, Pricing::priceFor(null, $lastLaunchMinute));
        $this->assertSame(250, Pricing::priceFor($code, $lastLaunchMinute));
        $this->assertSame(500, Pricing::listPrice());
    }

    public function test_apres_le_lancement_un_code_fait_passer_la_carte_a_400(): void
    {
        $code = SurprisePromoCode::factory()->create();
        $afterLaunch = Carbon::parse('2027-02-01 00:00:00');

        $this->assertSame(500, Pricing::priceFor(null, $afterLaunch));
        $this->assertSame(400, Pricing::priceFor($code, $afterLaunch));
    }

    public function test_un_code_desactive_ne_donne_aucune_reduction(): void
    {
        $code = SurprisePromoCode::factory()->create(['is_active' => false]);

        $this->assertSame(500, Pricing::priceFor($code, Carbon::parse('2027-01-10')));
        $this->assertNull(SurprisePromoCode::findForInput($code->code));
    }

    public function test_le_code_maison_lancement_donne_la_reduction_sans_commission(): void
    {
        $launch = SurprisePromoCode::findForInput('lancement');

        $this->assertNotNull($launch);
        $this->assertSame(250, Pricing::priceFor($launch, Carbon::parse('2027-01-10')));
        $this->assertSame(0, Pricing::commissionFor($launch));
    }

    public function test_un_code_ambassadeur_rapporte_100_f_de_commission(): void
    {
        $this->assertSame(100, Pricing::commissionFor(SurprisePromoCode::factory()->create()));
        $this->assertSame(0, Pricing::commissionFor(null));
    }

    public function test_le_code_ambassadeur_est_le_prenom_en_majuscules_suivi_de_deux_chiffres_sans_0_ni_1(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->assertMatchesRegularExpression('/^KOFI[2-9]{2}$/', AmbassadorCode::generate('Kofi'));
        }

        $this->assertSame('AKOSSIWA', AmbassadorCode::prefixFor('Akossiwà Mensah'));
        $this->assertSame('ELODIE', AmbassadorCode::prefixFor('Élodie'));
        $this->assertSame('AMI', AmbassadorCode::prefixFor('李'));
    }

    public function test_un_code_ambassadeur_n_est_jamais_attribue_deux_fois(): void
    {
        // Les 64 codes KOFI à deux chiffres sont pris : le suivant passe à trois chiffres.
        foreach (str_split('23456789') as $tens) {
            foreach (str_split('23456789') as $units) {
                SurprisePromoCode::factory()->house("KOFI{$tens}{$units}")->create();
            }
        }

        $this->assertMatchesRegularExpression('/^KOFI[2-9]{3}$/', AmbassadorCode::generate('Kofi'));
    }

    public function test_un_0_ou_un_1_tape_par_erreur_retrouve_quand_meme_le_code(): void
    {
        $code = SurprisePromoCode::factory()->house('KOFI47')->create();

        $this->assertTrue($code->is(SurprisePromoCode::findForInput(' k0f147 ')));
        $this->assertTrue($code->is(SurprisePromoCode::findForInput('KOFI-47')));
    }
}
