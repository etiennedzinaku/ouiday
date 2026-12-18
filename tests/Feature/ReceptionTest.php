<?php

namespace Tests\Feature;

use App\Enums\InvitationLayout;
use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Réception envoyée à part : une grande famille arrive en plusieurs fois à
 * l'accueil, et le couple passe de son mariage à sa réception avec le
 * même compte.
 */
class ReceptionTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['checkin_pin' => '246810']);
    }

    private function family(int $seats, int $confirmedCompanions): Guest
    {
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Foyer TESSI', 'max_companions' => $seats - 1]);
        $guest->respond(RsvpStatus::Confirme, $confirmedCompanions);

        return $guest->fresh();
    }

    private function scan(Guest $guest, array $extra = [])
    {
        return $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $guest->checkin_code, ...$extra]);
    }

    private function unlock(): void
    {
        $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '246810'])->assertRedirect();
    }

    public function test_une_grande_famille_entre_en_plusieurs_fois(): void
    {
        $family = $this->family(15, 14);
        $this->unlock();

        $this->scan($family, ['people' => 3, 'names' => 'Kofi, Ama, Edem'])
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('admitted', 3)
            ->assertJsonPath('guest.arrived', 3)
            ->assertJsonPath('guest.remaining', 12)
            ->assertJsonPath('guest.arrivals.0.names', 'Kofi, Ama, Edem')
            ->assertJsonPath('stats.people_in', 3);

        // Deuxième passage : l'accueil voit qui est déjà là et choisit combien entrent.
        $this->scan($family)
            ->assertJsonPath('status', 'choisir')
            ->assertJsonPath('guest.arrived', 3)
            ->assertJsonPath('guest.arrivals.0.people', 3);

        $this->scan($family, ['people' => 5])->assertJsonPath('guest.arrived', 8);

        // On ne dépasse jamais le nombre de places.
        $this->scan($family, ['people' => 20])->assertJsonPath('admitted', 7)->assertJsonPath('guest.remaining', 0);
        $this->scan($family)->assertJsonPath('status', 'deja');

        $this->assertSame(15, $family->fresh()->checked_in_people);
        $this->assertSame(3, $family->arrivals()->count());
    }

    public function test_une_personne_seule_entre_sans_question(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 0]);
        $guest->respond(RsvpStatus::Confirme, 0);
        $this->unlock();

        $this->scan($guest->fresh())->assertJsonPath('status', 'ok')->assertJsonPath('admitted', 1);
        $this->scan($guest->fresh())->assertJsonPath('status', 'deja');
    }

    public function test_les_passages_notes_hors_ligne_s_additionnent(): void
    {
        $family = $this->family(6, 5);
        $this->unlock();

        $this->postJson("/accueil/{$this->wedding->checkin_key}/synchro", ['entries' => [
            ['id' => 'a', 'code' => $family->checkin_code, 'people' => 2, 'names' => 'Yao', 'at' => now()->subMinutes(20)->toIso8601String()],
            ['id' => 'b', 'code' => $family->checkin_code, 'people' => 3, 'at' => now()->subMinutes(5)->toIso8601String()],
            ['id' => 'c', 'code' => $family->checkin_code, 'people' => 4, 'at' => now()->toIso8601String()],
        ]])
            ->assertJsonPath('results.0.status', 'ok')
            ->assertJsonPath('results.1.status', 'ok')
            ->assertJsonPath('results.2.admitted', 1)
            ->assertJsonPath('stats.people_in', 6);

        // Le premier passage garde son heure.
        $this->assertSame(now()->subMinutes(20)->format('H:i'), $family->fresh()->checked_in_at->format('H:i'));
    }

    public function test_le_couple_passe_de_son_mariage_a_sa_reception(): void
    {
        $couple = $this->wedding->user;
        $reception = Wedding::factory()->create(['user_id' => $couple->id, 'label' => 'Réception']);
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Invité du mariage']);
        Guest::factory()->for($reception)->create(['display_name' => 'Invité de la réception']);

        $this->actingAs($couple)->get('/mon-mariage/invites')
            ->assertOk()
            ->assertSee('Vous gérez')
            ->assertSee('Réception')
            ->assertSee('Invité du mariage')
            ->assertDontSee('Invité de la réception');

        $this->actingAs($couple)->post("/mon-mariage/evenement/{$reception->id}")->assertRedirect('/mon-mariage/invites');

        $this->actingAs($couple)->get('/mon-mariage/invites')
            ->assertSee('Invité de la réception')
            ->assertDontSee('Invité du mariage');
    }

    public function test_un_couple_ne_peut_pas_ouvrir_l_evenement_d_un_autre(): void
    {
        $other = Wedding::factory()->create();

        $this->actingAs($this->wedding->user)->post("/mon-mariage/evenement/{$other->id}")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post("/mon-mariage/evenement/{$other->id}")->assertForbidden();
    }

    public function test_la_reception_reprend_le_style_et_le_compte_du_mariage_avec_sa_propre_liste(): void
    {
        $this->wedding->hosts()->create(['name' => 'Nancy']);
        Guest::factory()->for($this->wedding)->create();

        $this->artisan('ouiday:reception', ['wedding' => $this->wedding->id])->assertSuccessful();

        $reception = Wedding::latest('id')->first();
        $this->assertSame($this->wedding->user_id, $reception->user_id);
        $this->assertSame($this->wedding->theme, $reception->theme);
        $this->assertSame('Réception', $reception->label);
        $this->assertSame('Mariage', $this->wedding->fresh()->label);
        $this->assertSame(['Nancy'], $reception->hosts()->pluck('name')->all());
        $this->assertSame(0, $reception->guests()->count());
        $this->assertSame('Lieu à préciser', $reception->events()->sole()->venue_name);
        $this->assertSame(InvitationLayout::Carte, $reception->layout);
        // Accueil, album et lien du jeu séparés.
        $this->assertNotSame($this->wedding->checkin_key, $reception->checkin_key);
        $this->assertNotSame($this->wedding->slug, $reception->slug);
    }

    public function test_la_carte_montre_le_billet_tout_de_suite_sans_rien_demander(): void
    {
        Notification::fake();
        $this->wedding->update(['layout' => InvitationLayout::Carte]);
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Famille AHONDO', 'max_companions' => 3]);

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('Famille AHONDO')
            ->assertSee('Votre billet')
            ->assertSee('4 personnes')
            ->assertSee('<svg', false)
            ->assertDontSee('data-envelope-screen', false);

        // Attendu d'office avec toutes ses places, sans notifier les mariés.
        $guest->refresh();
        $this->assertSame(RsvpStatus::Confirme, $guest->rsvp_status);
        $this->assertSame(4, $guest->expected_people);
        Notification::assertNothingSent();
    }

    public function test_l_invite_peut_prevenir_qu_il_ne_viendra_pas_puis_changer_d_avis(): void
    {
        $this->wedding->update(['layout' => InvitationLayout::Carte]);
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 1]);
        $this->get("/i/{$guest->token}");

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'decline'])->assertRedirect();
        $this->get("/i/{$guest->token}")->assertSee('Finalement, je viendrai')->assertDontSee('Votre billet');
        $this->assertSame(RsvpStatus::Decline, $guest->fresh()->rsvp_status);

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 1]);
        $this->assertSame(2, $guest->fresh()->expected_people);
    }

    public function test_l_admin_cree_une_reception_depuis_la_fiche(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get("/mariages/{$this->wedding->id}")->assertSee('Créer une réception');
        $response = $this->actingAs($admin)->post("/admin/mariages/{$this->wedding->id}/reception", ['label' => 'Soirée']);

        $reception = Wedding::latest('id')->first();
        $response->assertRedirect(route('weddings.edit', $reception));
        $this->assertSame('Soirée', $reception->label);
        $this->assertSame($this->wedding->user_id, $reception->user_id);

        $this->actingAs($this->wedding->user)->post("/admin/mariages/{$this->wedding->id}/reception")->assertForbidden();
    }

    public function test_l_apercu_d_une_reception_montre_la_carte_et_son_nom(): void
    {
        $admin = User::factory()->admin()->create();
        $reception = Wedding::factory()->create(['user_id' => $this->wedding->user_id, 'label' => 'Réception', 'layout' => InvitationLayout::Carte]);

        $this->actingAs($admin)->get("/mariages/{$reception->id}/apercu")
            ->assertOk()->assertSee('Votre billet')->assertSee('Famille Mensah')->assertDontSee('data-envelope-screen', false)
            ->assertSee('data-preview-note', false);
        $this->actingAs($admin)->get("/mariages/{$reception->id}")
            ->assertSee('Réception')->assertDontSee('Créer une réception');
        $this->actingAs($admin)->get('/admin')->assertSeeInOrder([$reception->couple_names, 'Réception']);
    }

    public function test_on_choisit_les_invites_de_la_reception_dans_la_liste_du_mariage(): void
    {
        $nancy = $this->wedding->hosts()->create(['name' => 'Nancy']);
        $tessi = Guest::factory()->for($this->wedding)->create(['full_name' => 'Foyer TESSI', 'display_name' => 'Foyer TESSI', 'phone' => '+22890000001', 'max_companions' => 3]);
        $ama = Guest::factory()->for($this->wedding)->create(['full_name' => 'Ama', 'display_name' => 'Ama', 'phone' => '+22890000002', 'max_companions' => 0]);
        $ama->forceFill(['host_id' => $nancy->id])->save();
        $this->artisan('ouiday:reception', ['wedding' => $this->wedding->id]);
        $reception = Wedding::latest('id')->first();
        $this->assertTrue($reception->parent->is($this->wedding));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/mariages/{$reception->id}/gerer");

        $this->actingAs($admin)->get('/mon-mariage/invites')->assertSee('Ajouter depuis la liste du mariage');
        $this->actingAs($admin)->get('/mon-mariage/invites/depuis-le-mariage')->assertOk()->assertSee('Foyer TESSI');

        $this->actingAs($admin)->post('/mon-mariage/invites/depuis-le-mariage', [
            'guests' => [$tessi->id, $ama->id],
            'seats' => [$tessi->id => 15],
        ])->assertRedirect('/mon-mariage/invites');

        $copy = $reception->guests()->where('full_name', 'Foyer TESSI')->sole();
        $this->assertSame('+22890000001', $copy->phone);
        $this->assertSame(15, $copy->seats());
        $this->assertSame($reception->events()->pluck('id')->all(), $copy->events()->pluck('events.id')->all());
        $this->assertNotSame($tessi->token, $copy->token);
        // Nancy garde ses invités dans la réception.
        $this->assertSame('Nancy', $reception->guests()->where('full_name', 'Ama')->sole()->host->name);

        // Recommencer ne crée pas de doublon.
        $this->actingAs($admin)->post('/mon-mariage/invites/depuis-le-mariage', ['guests' => [$tessi->id]]);
        $this->assertSame(2, $reception->guests()->count());
    }

    public function test_sans_mariage_d_origine_pas_de_liste_a_reprendre(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/mariages/{$this->wedding->id}/gerer");

        $this->actingAs($admin)->get('/mon-mariage/invites')->assertDontSee('Ajouter depuis la liste du mariage');
        $this->actingAs($admin)->get('/mon-mariage/invites/depuis-le-mariage')->assertNotFound();
    }

    public function test_un_couple_avec_un_seul_mariage_n_a_pas_de_selecteur(): void
    {
        $this->actingAs($this->wedding->user)->get('/mon-mariage/invites')->assertOk()->assertDontSee('Vous gérez');
    }
}
