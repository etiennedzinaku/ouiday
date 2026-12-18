<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckinTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['checkin_pin' => '246810']);
    }

    private function confirmedGuest(array $attributes = [], int $companions = 2): Guest
    {
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 3] + $attributes);
        $guest->respond(RsvpStatus::Confirme, $companions);

        return $guest->fresh();
    }

    private function unlock(): void
    {
        $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '246810'])->assertRedirect();
    }

    /* ---------------- Billet de l'invité ---------------- */

    public function test_chaque_invite_a_un_code_d_entree_distinct_du_jeton(): void
    {
        $guest = Guest::factory()->create();

        $this->assertSame(12, strlen($guest->checkin_code));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{12}$/', $guest->checkin_code);
        $this->assertStringNotContainsString($guest->checkin_code, $guest->token);
        $this->assertStringEndsWith('/billet/'.$guest->checkin_code, $guest->ticket_url);
    }

    public function test_le_billet_n_apparait_qu_une_fois_la_presence_confirmee(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create();

        $this->get("/i/{$guest->token}")->assertDontSee('Votre billet d\'entrée');
        $this->get("/i/{$guest->token}/invitation.pdf")->assertRedirect();

        $guest->respond(RsvpStatus::Confirme, 0);

        $this->get("/i/{$guest->token}")
            ->assertSee('Votre billet d\'entrée')
            ->assertSee($guest->checkin_code_formatted)
            ->assertSee('<svg', false);
    }

    public function test_le_pdf_est_genere_pour_un_invite_confirme(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Famille Mensah', 'table_name' => 'Table 1']);

        $response = $this->get("/i/{$guest->token}/invitation.pdf")->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('famille-mensah.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_la_page_billet_ne_donne_pas_acces_a_l_invitation(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Tante Yawa']);

        $this->get("/billet/{$guest->checkin_code}")
            ->assertOk()
            ->assertSee('Billet d\'entrée valide')
            ->assertSee('Tante Yawa')
            ->assertDontSee($guest->token)
            ->assertDontSee('Serez-vous des nôtres', false);

        $this->get('/billet/AAAAAAAAAAAA')->assertNotFound();
    }

    /* ---------------- Accueil : code PIN ---------------- */

    public function test_l_accueil_demande_le_code_pin(): void
    {
        $this->get("/accueil/{$this->wedding->checkin_key}")->assertOk()->assertSee('Code PIN');

        $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '000000'])->assertSessionHasErrors('pin');
        $this->get("/accueil/{$this->wedding->checkin_key}")->assertDontSee('Démarrer le scan');

        $this->unlock();
        $this->get("/accueil/{$this->wedding->checkin_key}")->assertSee('Démarrer le scan');
    }

    public function test_une_cle_inconnue_donne_404(): void
    {
        $this->get('/accueil/'.str_repeat('x', 24))->assertNotFound();
    }

    public function test_les_essais_de_pin_sont_limites(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '000000']);
        }

        $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '246810'])->assertTooManyRequests();
    }

    public function test_le_scan_exige_le_deverrouillage(): void
    {
        $guest = $this->confirmedGuest();

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $guest->checkin_code])->assertForbidden();
        $this->assertNull($guest->fresh()->checked_in_at);
    }

    /* ---------------- Accueil : scan ---------------- */

    public function test_scan_valide_puis_deja_entre(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Famille Mensah', 'table_name' => 'Table 2'], 2);
        $this->unlock();

        // L'URL complète (ce que lit la caméra) comme le code seul sont acceptés.
        // Invitation de plusieurs places : l'accueil choisit d'abord combien entrent.
        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $guest->ticket_url])
            ->assertOk()
            ->assertJsonPath('status', 'choisir')
            ->assertJsonPath('guest.name', 'Famille Mensah')
            ->assertJsonPath('guest.expected', 3)
            ->assertJsonPath('guest.max_people', 4);
        $this->assertNull($guest->fresh()->checked_in_at);

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $guest->ticket_url, 'people' => 4])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('admitted', 4)
            ->assertJsonPath('guest.people', 4)
            ->assertJsonPath('guest.table', 'Table 2')
            ->assertJsonPath('stats.people_in', 4);

        $this->assertNotNull($guest->fresh()->checked_in_at);

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => strtolower($guest->checkin_code_formatted)])
            ->assertJsonPath('status', 'deja');
    }

    public function test_la_table_n_est_jamais_affichee_table_table(): void
    {
        $numbered = $this->confirmedGuest(['display_name' => 'Famille Mensah', 'table_name' => 'Table 1 · Baobab']);
        $named = $this->confirmedGuest(['display_name' => 'Afi', 'table_name' => 'Iroko']);

        $this->get("/billet/{$numbered->checkin_code}")->assertSee('Table 1 · Baobab')->assertDontSee('Table Table');
        $this->get("/billet/{$named->checkin_code}")->assertSee('Table Iroko');

        $this->unlock();
        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $numbered->checkin_code])
            ->assertJsonPath('guest.table', 'Table 1 · Baobab');
        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $named->checkin_code])
            ->assertJsonPath('guest.table', 'Table Iroko');
    }

    public function test_un_invite_non_confirme_est_refuse(): void
    {
        $pending = Guest::factory()->for($this->wedding)->create();
        $declined = Guest::factory()->for($this->wedding)->declined()->create();
        $this->unlock();

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $pending->checkin_code])->assertJsonPath('status', 'refuse');
        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $declined->checkin_code])->assertJsonPath('status', 'refuse');
    }

    public function test_un_qr_d_un_autre_mariage_est_inconnu(): void
    {
        $other = Guest::factory()->confirmed()->create();
        $this->unlock();

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $other->checkin_code])
            ->assertJsonPath('status', 'inconnu');
        $this->assertNull($other->fresh()->checked_in_at);
    }

    public function test_recherche_par_nom_et_entree_manuelle(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Tonton Koffi', 'full_name' => 'Koffi Atsu'], 1);
        $this->unlock();

        $this->getJson("/accueil/{$this->wedding->checkin_key}/recherche?q=koffi")
            ->assertJsonPath('guests.0.name', 'Tonton Koffi');

        $this->postJson("/accueil/{$this->wedding->checkin_key}/invites/{$guest->id}")
            ->assertJsonPath('status', 'choisir');

        $this->postJson("/accueil/{$this->wedding->checkin_key}/invites/{$guest->id}", ['people' => 2])
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('guest.people', 2);
    }

    public function test_le_couple_voit_le_lien_et_le_pin(): void
    {
        $this->actingAs($this->wedding->user)
            ->get('/mon-mariage')
            ->assertSee('246810')
            ->assertSee($this->wedding->checkin_url);
    }
}
