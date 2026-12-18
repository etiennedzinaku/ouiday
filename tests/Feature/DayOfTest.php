<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\SeatingTable;
use App\Models\Wedding;
use App\Models\WeddingPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DayOfTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['checkin_pin' => '246810']);
    }

    private function confirmedGuest(array $attributes = [], int $companions = 1): Guest
    {
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 2] + $attributes);
        $guest->respond(RsvpStatus::Confirme, $companions);

        return $guest->fresh();
    }

    private function unlock(): void
    {
        $this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '246810'])->assertRedirect();
    }

    /* ---------------- Accueil hors ligne ---------------- */

    public function test_la_liste_hors_ligne_exige_le_code_pin(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Famille Mensah']);

        $this->getJson("/accueil/{$this->wedding->checkin_key}/donnees")->assertForbidden();

        $this->unlock();
        $this->getJson("/accueil/{$this->wedding->checkin_key}/donnees")
            ->assertOk()
            ->assertJsonPath('guests.0.name', 'Famille Mensah')
            ->assertJsonPath('guests.0.code', $guest->checkin_code)
            ->assertJsonPath('stats.expected_people', 2);
    }

    public function test_les_entrees_notees_hors_ligne_sont_synchronisees(): void
    {
        $ok = $this->confirmedGuest(['display_name' => 'Afi']);
        $already = $this->confirmedGuest(['display_name' => 'Kodjo']);
        // Toutes ses places sont déjà utilisées.
        $already->checkIn($already->seats(), now()->subMinutes(30));
        $pending = Guest::factory()->for($this->wedding)->create(['display_name' => 'Esi']);
        $this->unlock();

        $at = now()->subMinutes(10);
        $this->postJson("/accueil/{$this->wedding->checkin_key}/synchro", ['entries' => [
            ['id' => 'a', 'code' => $ok->checkin_code, 'people' => 2, 'at' => $at->toIso8601String()],
            ['id' => 'b', 'code' => $already->checkin_code, 'people' => 2, 'at' => now()->toIso8601String()],
            ['id' => 'c', 'code' => $pending->checkin_code, 'at' => now()->toIso8601String()],
        ]])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'ok')
            ->assertJsonPath('results.1.status', 'deja')
            ->assertJsonPath('results.2.status', 'refuse');

        // L'heure réelle de l'entrée est gardée.
        $this->assertSame($at->format('H:i'), $ok->fresh()->checked_in_at->format('H:i'));
        $this->assertNull($pending->fresh()->checked_in_at);
    }

    public function test_l_acces_reste_memorise_apres_la_fin_de_session(): void
    {
        $this->unlock();
        $cookie = collect($this->post("/accueil/{$this->wedding->checkin_key}", ['pin' => '246810'])->headers->getCookies())
            ->first(fn ($c) => str_starts_with($c->getName(), 'ouiday_accueil_'));
        $this->assertNotNull($cookie);

        // Nouvelle session (téléphone resté en veille) : le cookie suffit.
        $this->flushSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get("/accueil/{$this->wedding->checkin_key}")
            ->assertOk()->assertSee('Démarrer le scan');

        // Changer le PIN déconnecte les téléphones.
        $this->wedding->update(['checkin_pin' => '135790']);
        $this->flushSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get("/accueil/{$this->wedding->checkin_key}")
            ->assertOk()->assertDontSee('Démarrer le scan');
    }

    public function test_le_service_worker_est_servi_pour_la_page_accueil(): void
    {
        $this->get("/accueil/{$this->wedding->checkin_key}/sw.js")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->assertHeader('Service-Worker-Allowed', "/accueil/{$this->wedding->checkin_key}");
    }

    public function test_le_scan_annonce_les_accompagnants_et_les_moments(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 2]);
        $guest->respond(RsvpStatus::Confirme, 1, companionNames: ['Kodjo']);
        $this->unlock();

        $this->postJson("/accueil/{$this->wedding->checkin_key}/scan", ['code' => $guest->fresh()->checkin_code])
            ->assertJsonPath('status', 'choisir')
            ->assertJsonPath('guest.companions', ['Kodjo']);
    }

    /* ---------------- Plan de tables ---------------- */

    public function test_plan_de_tables_creer_placer_renommer_supprimer(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Afi']);

        $table = $this->actingAsTeamOf($this->wedding)->postJson('/mon-mariage/tables', ['name' => 'Baobab', 'capacity' => 8, 'shape' => 'round'])
            ->assertCreated()->json('table');

        $this->actingAsTeamOf($this->wedding)->patchJson("/mon-mariage/tables/invites/{$guest->id}", ['table_id' => $table['id']])->assertOk();
        $this->assertSame('Baobab', $guest->fresh()->table_name);

        $this->actingAsTeamOf($this->wedding)->putJson("/mon-mariage/tables/{$table['id']}", ['name' => 'Iroko', 'capacity' => 8, 'shape' => 'round', 'location_hint' => 'À gauche de l\'estrade'])->assertOk();
        $this->assertSame('Iroko', $guest->fresh()->table_name);

        // L'invité voit sa table et le repère sur son invitation.
        $this->get("/i/{$guest->token}")->assertSee('Iroko')->assertSee('À gauche de l\'estrade');

        $this->actingAsTeamOf($this->wedding)->patchJson("/mon-mariage/tables/{$table['id']}/position", ['pos_x' => 120, 'pos_y' => 640])->assertOk();
        $this->assertSame(640, SeatingTable::find($table['id'])->pos_y);

        $this->actingAsTeamOf($this->wedding)->deleteJson("/mon-mariage/tables/{$table['id']}")->assertOk();
        $this->assertNull($guest->fresh()->table_name);
    }

    public function test_les_tables_deja_saisies_apparaissent_sur_le_plan(): void
    {
        Guest::factory()->for($this->wedding)->create(['table_name' => 'Table 3']);

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/tables')->assertOk()->assertSee('Table 3');
        $this->assertTrue($this->wedding->seatingTables()->where('name', 'Table 3')->exists());
    }

    public function test_impossible_de_toucher_aux_tables_d_un_autre_mariage(): void
    {
        $foreign = SeatingTable::factory()->create();

        $this->actingAsTeamOf($this->wedding)->deleteJson("/mon-mariage/tables/{$foreign->id}")->assertNotFound();
        $this->actingAsTeamOf($this->wedding)->postJson('/mon-mariage/tables', ['name' => '', 'capacity' => 8, 'shape' => 'round'])->assertUnprocessable();
        $this->assertModelExists($foreign);
    }

    /* ---------------- Album photo ---------------- */

    public function test_les_invites_deposent_leurs_photos_avec_le_qr_des_tables(): void
    {
        Storage::fake('public');

        $this->post("/album/{$this->wedding->album_key}", [
            'uploader_name' => 'Tante Ama',
            'photos' => [UploadedFile::fake()->image('fete.jpg', 3000, 2000), UploadedFile::fake()->image('danse.png', 800, 600)],
        ])->assertRedirect();

        $photos = $this->wedding->photos()->get();
        $this->assertCount(2, $photos);
        $this->assertSame(1600, $photos->firstWhere('width', 1600)?->width);
        Storage::disk('public')->assertExists($photos->first()->path);

        $this->get("/album/{$this->wedding->album_key}")->assertOk()->assertSee('Tante Ama');
    }

    public function test_un_invite_depose_ses_photos_depuis_son_invitation(): void
    {
        Storage::fake('public');
        $guest = $this->confirmedGuest(['display_name' => 'Famille Mensah']);

        $this->post("/i/{$guest->token}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]])->assertRedirect();

        $this->assertSame($guest->id, WeddingPhoto::sole()->guest_id);
    }

    public function test_album_desactive_et_fichiers_refuses(): void
    {
        Storage::fake('public');
        $this->post("/album/{$this->wedding->album_key}", ['photos' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('photos.0');

        $this->wedding->update(['album_enabled' => false]);
        $this->get("/album/{$this->wedding->album_key}")->assertNotFound();
        $this->assertSame(0, WeddingPhoto::count());
    }

    public function test_les_maries_masquent_ou_suppriment_une_photo(): void
    {
        Storage::fake('public');
        $hidden = WeddingPhoto::factory()->for($this->wedding)->create(['uploader_name' => 'Photo gênante']);
        $kept = WeddingPhoto::factory()->for($this->wedding)->create(['uploader_name' => 'Belle photo']);
        $foreign = WeddingPhoto::factory()->create();

        $this->actingAsTeamOf($this->wedding)->patch("/mon-mariage/album/{$hidden->id}")->assertRedirect();
        $this->get("/album/{$this->wedding->album_key}")->assertSee('Belle photo')->assertDontSee('Photo gênante');

        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/album/{$kept->id}")->assertRedirect();
        $this->assertModelMissing($kept);

        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/album/{$foreign->id}")->assertNotFound();
    }

    /* ---------------- Jour J en direct ---------------- */

    public function test_le_jour_j_en_direct(): void
    {
        $guest = $this->confirmedGuest(['display_name' => 'Afi', 'table_name' => 'Baobab'], 1);
        $guest->checkIn();
        $this->confirmedGuest(['table_name' => 'Baobab'], 0);

        $this->actingAsTeamOf($this->wedding)->getJson('/mon-mariage/jour-j/donnees')
            ->assertOk()
            ->assertJsonPath('stats.people_in', 2)
            ->assertJsonPath('arrivals.0.name', 'Afi')
            ->assertJsonPath('tables.0.name', 'Baobab')
            ->assertJsonPath('tables.0.expected', 3)
            ->assertJsonPath('tables.0.arrived', 2)
            ->assertJsonPath('missing', 1);
    }
}
