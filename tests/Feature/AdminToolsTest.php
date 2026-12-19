<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Outils de l'équipe : numéros ajoutés depuis la liste, kit du jour J en
 * haut de la fiche, et pas de mise hors ligne d'un simple clic.
 */
class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['checkin_pin' => '246810']);
    }

    public function test_le_filtre_sans_numero_montre_les_invites_a_completer(): void
    {
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Avec numéro', 'phone' => '+22890000001']);
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Sans numéro', 'phone' => null]);

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites?filtre=sans_numero')
            ->assertOk()
            ->assertSee('Sans numéro')
            ->assertDontSee('Avec numéro');
    }

    public function test_l_equipe_ajoute_un_numero_depuis_la_liste(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['phone' => null]);

        $this->actingAsTeamOf($this->wedding)->putJson("/mon-mariage/invites/{$guest->id}/telephone", ['phone' => '90 12 34 56'])
            ->assertOk()
            ->assertJson(['phone' => '+228 90 12 34 56']);

        $this->assertSame('+22890123456', $guest->fresh()->phone);
    }

    public function test_un_numero_deja_pris_ou_invalide_est_refuse(): void
    {
        Guest::factory()->for($this->wedding)->create(['phone' => '+22890123456']);
        $guest = Guest::factory()->for($this->wedding)->create(['phone' => null]);

        $this->actingAsTeamOf($this->wedding)->putJson("/mon-mariage/invites/{$guest->id}/telephone", ['phone' => '90123456'])
            ->assertJsonValidationErrors(['phone' => 'Ce numéro est déjà celui d\'un autre invité.']);
        $this->actingAsTeamOf($this->wedding)->putJson("/mon-mariage/invites/{$guest->id}/telephone", ['phone' => 'abc'])
            ->assertJsonValidationErrors('phone');

        $this->assertNull($guest->fresh()->phone);
    }

    public function test_le_couple_ajoute_un_numero_manquant_mais_ne_remplace_pas_un_numero(): void
    {
        $missing = Guest::factory()->for($this->wedding)->create(['phone' => null]);
        $known = Guest::factory()->for($this->wedding)->create(['phone' => '+22890000077']);

        $this->actingAs($this->wedding->user)->putJson("/mon-mariage/invites/{$missing->id}/telephone", ['phone' => '90123456'])->assertOk();
        $this->assertSame('+22890123456', $missing->fresh()->phone);

        $this->actingAs($this->wedding->user)->putJson("/mon-mariage/invites/{$known->id}/telephone", ['phone' => '90654321'])->assertForbidden();
        $this->assertSame('+22890000077', $known->fresh()->phone);
    }

    public function test_la_fiche_commence_par_le_kit_du_jour_j(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get("/mariages/{$this->wedding->id}")
            ->assertOk()
            ->assertSeeInOrder(['Accueil du jour J', '246810', 'Accès des mariés', 'Envoyer l\'accès aux mariés', 'Informations'], false);
    }

    public function test_l_accueil_admin_ne_met_plus_hors_ligne_d_un_clic(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertOk()
            ->assertSee('Fiche du mariage')
            ->assertDontSee(route('admin.weddings.toggle', $this->wedding), false);
    }
}
