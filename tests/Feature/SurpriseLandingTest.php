<?php

namespace Tests\Feature;

use App\Models\SurprisePromoCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Cartes surprises : la page d'accueil mène aux deux offres, la page
 * /surprise présente l'offre et applique le code promo du lien.
 */
class SurpriseLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_propose_les_deux_offres_en_haut(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Invitation de mariage', 'Carte surprise', 'on s\'occupe de'], false)
            ->assertSee(route('surprise.landing'));
    }

    public function test_la_page_surprise_affiche_l_offre_de_lancement(): void
    {
        Carbon::setTestNow('2027-01-10 12:00:00');

        $this->get('/surprise')
            ->assertOk()
            ->assertSee('Offre de lancement')
            ->assertSee('250 F')
            ->assertSee('Créer ma carte');
    }

    public function test_le_code_du_lien_est_applique_et_garde_pour_la_creation(): void
    {
        Carbon::setTestNow('2027-01-10 12:00:00');
        SurprisePromoCode::factory()->house('KOFI47')->create();

        $this->get('/surprise?code=kofi47')
            ->assertOk()
            ->assertSee('Code <strong class="font-semibold text-gold-200">KOFI47</strong> appliqué', false)
            ->assertCookie('ouiday_surprise_code', 'KOFI47');
    }

    public function test_un_code_inconnu_est_signale_et_n_est_pas_garde(): void
    {
        $this->get('/surprise?code=NIMPORTE')
            ->assertOk()
            ->assertSee('Le code « NIMPORTE » n\'existe pas.', false)
            ->assertCookieMissing('ouiday_surprise_code');
    }

    public function test_apres_le_lancement_la_page_annonce_500_f(): void
    {
        Carbon::setTestNow('2027-02-01 08:00:00');

        $this->get('/surprise')
            ->assertOk()
            ->assertDontSee('Offre de lancement')
            ->assertSee('500 F la carte')
            ->assertSee('400 F avec le code d\'un ami', false);
    }
}
