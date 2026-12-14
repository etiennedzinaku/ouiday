<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Host;
use App\Models\User;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chacun des mariés envoie les invitations à ses propres invités : ils se
 * répartissent la liste, puis chacun travaille dans son onglet.
 */
class GuestSidesTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['groom_name' => 'Magloire', 'bride_name' => 'Daniela']);
    }

    private function guest(string $name, ?string $side = null): Guest
    {
        return Guest::factory()->for($this->wedding)->create(['display_name' => $name, 'full_name' => $name, 'side' => $side]);
    }

    public function test_le_couple_range_un_invite_d_un_cote_puis_le_remet_a_repartir(): void
    {
        $guest = $this->guest('Tante Yawa');
        $couple = $this->wedding->user;

        $this->actingAs($couple)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['side' => 'mariee'])
            ->assertOk()
            ->assertJson(['side' => 'mariee', 'counts' => ['marie' => 0, 'mariee' => 1, 'a_repartir' => 0]]);

        $this->actingAs($couple)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['side' => null])->assertOk();
        $this->assertNull($guest->fresh()->side);

        $this->actingAs($couple)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['side' => 'cousin'])->assertUnprocessable();
    }

    public function test_un_invite_d_un_autre_mariage_ne_peut_pas_etre_range(): void
    {
        $stranger = Guest::factory()->create();

        $this->actingAs($this->wedding->user)->putJson("/mon-mariage/invites/{$stranger->id}/cote", ['side' => 'marie'])->assertNotFound();
        $this->assertNull($stranger->fresh()->side);
    }

    public function test_chaque_onglet_montre_les_invites_de_l_un_des_maries(): void
    {
        $this->guest('Frère Edem', 'marie');
        $this->guest('Tante Yawa', 'mariee');
        $this->guest('Komla');
        $couple = $this->wedding->user;

        $this->actingAs($couple)->get('/mon-mariage/invites?cote=marie')
            ->assertOk()->assertSee('Frère Edem')->assertDontSee('Tante Yawa')->assertDontSee('Komla');

        $this->actingAs($couple)->get('/mon-mariage/invites')
            ->assertOk()->assertSee('Invités de Magloire')->assertSee('Invités de Daniela');
    }

    public function test_seul_l_admin_voit_les_invites_a_repartir(): void
    {
        $this->guest('Frère Edem', 'marie');
        $this->guest('Komla');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->withSession([CurrentWedding::SESSION_KEY => $this->wedding->id])->get('/mon-mariage/invites?cote=a_repartir')
            ->assertOk()->assertSee('À répartir')->assertSee('Komla')->assertDontSee('Frère Edem');

        // Le couple et l'organisateur n'ont ni l'onglet, ni l'accès par l'adresse : ils retombent sur toute la liste.
        $this->actingAs($this->wedding->user)->get('/mon-mariage/invites?cote=a_repartir')
            ->assertOk()->assertDontSee('À répartir')->assertSee('Frère Edem');
        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites')->assertDontSee('À répartir');
    }

    public function test_un_invite_commun_apparait_chez_les_deux_maries(): void
    {
        $guest = $this->guest('Hana Konyo');
        $couple = $this->wedding->user;

        $this->actingAs($couple)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['side' => 'commun'])
            ->assertOk()
            ->assertJson(['counts' => ['tous' => 1, 'marie' => 1, 'mariee' => 1, 'a_repartir' => 0]]);

        $this->actingAs($couple)->get('/mon-mariage/invites?cote=marie')->assertSee('Hana Konyo');
        $this->actingAs($couple)->get('/mon-mariage/invites/envoi?groupe=non_envoye&cote=mariee')->assertSee('Hana Konyo');
    }

    public function test_l_invite_d_essai_est_cache_au_couple_mais_son_lien_marche(): void
    {
        $this->guest('Tante Yawa');
        $test = Guest::factory()->for($this->wedding)->create(['display_name' => 'Essai équipe', 'is_test' => true, 'rsvp_status' => 'confirme', 'message_to_couple' => 'Bravo !', 'message_is_public' => true]);
        $couple = $this->wedding->user;

        $this->actingAs($couple)->get('/mon-mariage/invites')->assertSee('Tante Yawa')->assertDontSee('Essai équipe')->assertSee('Toute la liste <span class="opacity-60">1', false);
        $this->actingAs($couple)->get('/mon-mariage/invites/envoi?groupe=tous')->assertDontSee('Essai équipe');
        $this->actingAs($couple)->get('/mon-mariage/messages')->assertDontSee('Bravo !');
        $this->assertSame(0, $this->wedding->stats()['confirmed']);

        // L'équipe le voit, marqué comme tel, et l'invitation reste accessible.
        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites')->assertSee('Essai équipe')->assertSee('Invité d\'essai', false);
        $this->get("/i/{$test->token}")->assertOk();
    }

    public function test_l_equipe_ajoute_une_autre_personne_qui_a_son_onglet_et_ses_invites(): void
    {
        $guest = $this->guest('Cousine Elom');
        $this->guest('Frère Edem', 'marie');

        $this->actingAsTeamOf($this->wedding)->post('/mon-mariage/invites/personnes', ['name' => 'Afi, sœur du marié'])->assertRedirect();
        $host = $this->wedding->hosts()->sole();

        $this->actingAs($this->wedding->user)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['host' => $host->id])
            ->assertOk()
            ->assertJson(['host' => $host->id, 'counts' => ['a_repartir' => 0, $host->id => 1]]);

        $this->actingAs($this->wedding->user)->get("/mon-mariage/invites?cote={$host->id}")
            ->assertOk()->assertSee('Invités de Afi, sœur du marié')->assertSee('Cousine Elom')->assertDontSee('Frère Edem');
        $this->actingAs($this->wedding->user)->get("/mon-mariage/invites/envoi?groupe=non_envoye&cote={$host->id}")
            ->assertSee('Cousine Elom')->assertDontSee('Frère Edem');
    }

    public function test_le_couple_ne_peut_ni_ajouter_une_personne_ni_ranger_chez_celle_d_un_autre_mariage(): void
    {
        $guest = $this->guest('Cousine Elom');
        $otherHost = Host::factory()->create();

        $this->actingAs($this->wedding->user)->post('/mon-mariage/invites/personnes', ['name' => 'Afi'])->assertForbidden();
        $this->actingAs($this->wedding->user)->putJson("/mon-mariage/invites/{$guest->id}/cote", ['host' => $otherHost->id])->assertUnprocessable();
        $this->assertNull($guest->fresh()->host_id);
    }

    public function test_retirer_une_personne_garde_ses_invites_dans_la_liste(): void
    {
        $host = Host::factory()->for($this->wedding)->create();
        $guest = $this->guest('Cousine Elom');
        $guest->forceFill(['host_id' => $host->id])->save();

        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/invites/personnes/{$host->id}")->assertRedirect();

        $this->assertModelMissing($host);
        $this->assertNull($guest->fresh()->host_id);
        $this->assertNotSoftDeleted($guest);
    }

    public function test_l_envoi_en_serie_ne_prend_que_les_invites_de_l_onglet(): void
    {
        $this->guest('Frère Edem', 'marie');
        $this->guest('Tante Yawa', 'mariee');

        $this->actingAs($this->wedding->user)->get('/mon-mariage/invites/envoi?groupe=non_envoye&cote=mariee')
            ->assertOk()->assertSee('Tante Yawa')->assertDontSee('Frère Edem');
    }
}
