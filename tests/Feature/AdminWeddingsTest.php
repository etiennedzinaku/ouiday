<?php

namespace Tests\Feature;

use App\Enums\InvitationLayout;
use App\Enums\UserRole;
use App\Enums\WeddingTheme;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWeddingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_les_invitations_de_demonstration_sont_rangees_a_part(): void
    {
        $real = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ama']);
        $demo = Wedding::factory()->create(['groom_name' => 'Yao', 'bride_name' => 'Akossiwa']);
        Guest::factory()->for($demo)->create(['token' => config('ouiday.demo_tokens.elegance_or')]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee($real->couple_names)
            ->assertDontSee($demo->couple_names)
            ->assertSee('Démonstrations de la page d\'accueil (1)', false)
            ->assertViewHas('totals', fn (array $totals) => $totals['active'] === 1 && $totals['guests'] === 0);

        $this->actingAs($this->admin)->get('/admin?demos=1')
            ->assertOk()
            ->assertSee($demo->couple_names)
            ->assertDontSee($real->couple_names);
    }

    public function test_creer_un_mariage(): void
    {
        $this->actingAs($this->admin)->post('/admin/mariages', [
            'groom_name' => 'Yao', 'bride_name' => 'Akossiwa',
            'groom_family' => 'Agbeko', 'bride_family' => 'Mensah',
            'wedding_date' => now()->addMonths(4)->format('Y-m-d'),
            'theme' => 'elegance_or',
        ])->assertRedirect();

        $wedding = Wedding::firstOrFail();
        $this->assertSame('yao-et-akossiwa', $wedding->slug);
        $this->assertSame(WeddingTheme::EleganceOr, $wedding->theme);
        $this->assertNotNull($wedding->rsvp_deadline);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $wedding->checkin_pin);
        $this->assertSame(24, strlen($wedding->checkin_key));
    }

    public function test_l_organisateur_modifie_la_fiche_mais_pas_celle_d_un_autre(): void
    {
        $organizer = User::factory()->organizer()->create();
        $wedding = Wedding::factory()->organizedBy($organizer)->create(['theme' => WeddingTheme::RoyalKente]);
        $other = Wedding::factory()->create();

        $this->actingAs($organizer)->get("/mariages/{$wedding->id}")->assertOk();
        $this->actingAs($organizer)->put("/mariages/{$wedding->id}/apparence", ['theme' => 'jardin_floral', 'layout' => 'defile'])->assertRedirect();
        $this->assertSame(WeddingTheme::JardinFloral, $wedding->fresh()->theme);

        $this->actingAs($organizer)->get("/mariages/{$other->id}")->assertForbidden();
        $this->actingAs($organizer)->put("/mariages/{$other->id}/apparence", ['theme' => 'jardin_floral', 'layout' => 'defile'])->assertForbidden();
    }

    public function test_seul_l_admin_met_une_invitation_hors_ligne(): void
    {
        $wedding = Wedding::factory()->create(['is_active' => true]);

        $this->actingAs($wedding->user)->patch("/admin/mariages/{$wedding->id}/activation")->assertForbidden();
        $this->actingAsTeamOf($wedding)->put("/mariages/{$wedding->id}/acces", ['checkin_pin' => '135790'])->assertRedirect();

        $wedding->refresh();
        $this->assertTrue($wedding->is_active);
        $this->assertSame('135790', $wedding->checkin_pin);
    }

    public function test_fiche_et_sections(): void
    {
        $wedding = Wedding::factory()->create(['theme' => WeddingTheme::RoyalKente]);

        $this->actingAs($this->admin)->get("/mariages/{$wedding->id}")->assertOk()->assertSee('Style, thème et couleurs');

        // Apparence : style, thème + couleurs personnalisées (valeur cochée uniquement).
        $this->actingAs($this->admin)->put("/mariages/{$wedding->id}/apparence", [
            'layout' => 'livret', 'theme' => 'jardin_floral', 'use_accent' => '1', 'accent' => '7a1f3d', 'background' => '#123456',
        ])->assertRedirect();
        $wedding->refresh();
        $this->assertSame(WeddingTheme::JardinFloral, $wedding->theme);
        $this->assertSame(InvitationLayout::Livret, $wedding->layout);
        $this->assertSame(['accent' => '#7A1F3D'], $wedding->custom_colors);

        // Contenus : numéro du protocole normalisé, options cochées.
        $this->actingAs($this->admin)->put("/mariages/{$wedding->id}/contenus", [
            'welcome_message' => 'Bienvenue !',
            'protocol_phone' => '97 88 99 00',
            'guestbook_enabled' => '1',
            'blessing_text' => 'La corde à trois fils ne se rompt pas facilement.',
            'blessing_source' => 'Ecclésiaste 4:12',
            'show_hijri_date' => '1',
        ])->assertRedirect();
        $wedding->refresh();
        $this->assertSame('Ecclésiaste 4:12', $wedding->blessing_source);
        $this->assertTrue($wedding->show_hijri_date);
        $this->assertSame('+22897889900', $wedding->protocol_phone);
        $this->assertTrue($wedding->guestbook_enabled);

        // Accès : PIN et désactivation.
        $this->actingAs($this->admin)->put("/mariages/{$wedding->id}/acces", ['checkin_pin' => '135790'])->assertRedirect();
        $wedding->refresh();
        $this->assertSame('135790', $wedding->checkin_pin);
        $this->assertFalse($wedding->is_active);

        $this->actingAs($this->admin)->put("/mariages/{$wedding->id}/acces", ['checkin_pin' => '12'])->assertSessionHasErrors('checkin_pin');
    }

    public function test_activation_rapide(): void
    {
        $wedding = Wedding::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)->patch("/admin/mariages/{$wedding->id}/activation")->assertRedirect();
        $this->assertFalse($wedding->fresh()->is_active);
    }

    public function test_programme(): void
    {
        $wedding = Wedding::factory()->create();
        $guest = Guest::factory()->for($wedding)->create();

        $this->actingAs($this->admin)->post("/mariages/{$wedding->id}/evenements", [
            'type' => 'dot', 'title' => 'Cérémonie de la dot', 'starts_at' => '2027-01-14T15:00',
            'venue_name' => 'Maison familiale', 'invite_everyone' => '1',
        ])->assertRedirect();

        $event = $wedding->events()->firstOrFail();
        $this->assertSame('15:00', $event->starts_at->format('H:i'));
        $this->assertTrue($guest->events->contains($event)); // convié automatiquement

        $this->actingAs($this->admin)->put("/mariages/{$wedding->id}/evenements/{$event->id}", [
            'type' => 'dot', 'title' => 'Dot', 'starts_at' => '2027-01-14T16:00', 'venue_name' => 'Maison', 'google_maps_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('google_maps_url');

        // Un événement d'un autre mariage n'est pas modifiable via cette fiche.
        $foreign = Event::factory()->create();
        $this->actingAs($this->admin)->delete("/mariages/{$wedding->id}/evenements/{$foreign->id}")->assertNotFound();

        $this->actingAs($this->admin)->delete("/mariages/{$wedding->id}/evenements/{$event->id}")->assertRedirect();
        $this->assertSame(0, $wedding->events()->count());
    }

    public function test_l_equipe_ajoute_le_lien_pour_suivre_en_ligne(): void
    {
        $wedding = Wedding::factory()->create();
        $event = Event::factory()->for($wedding)->create();
        $fields = ['type' => 'religieux', 'title' => 'Cérémonie', 'starts_at' => '2026-12-26T10:00', 'venue_name' => 'Salle du Royaume'];

        $this->actingAsTeamOf($wedding)->put("/mariages/{$wedding->id}/evenements/{$event->id}", $fields + [
            'stream_url' => 'http://zoom.us/j/123456789',
        ])->assertSessionHasErrors(['stream_url' => 'Le lien pour suivre en ligne doit commencer par https://']);

        $this->actingAsTeamOf($wedding)->put("/mariages/{$wedding->id}/evenements/{$event->id}", $fields + [
            'stream_url' => 'https://zoom.us/j/123456789',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('https://zoom.us/j/123456789', $event->fresh()->stream_url);
    }

    public function test_l_equipe_annonce_un_direct_avant_d_avoir_le_lien(): void
    {
        $wedding = Wedding::factory()->create();
        $event = Event::factory()->for($wedding)->create();
        $fields = ['type' => 'religieux', 'title' => 'Cérémonie', 'starts_at' => '2026-12-26T10:00', 'venue_name' => 'Salle du Royaume'];

        $this->actingAsTeamOf($wedding)->put("/mariages/{$wedding->id}/evenements/{$event->id}", $fields + ['stream_planned' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($event->fresh()->stream_planned);

        // Case décochée : le navigateur n'envoie rien, l'annonce est retirée.
        $this->actingAsTeamOf($wedding)->put("/mariages/{$wedding->id}/evenements/{$event->id}", $fields)->assertSessionHasNoErrors();
        $this->assertFalse($event->fresh()->stream_planned);
    }

    public function test_compte_couple_et_mot_de_passe_affiche_une_fois(): void
    {
        $wedding = Wedding::factory()->create(['user_id' => null]);

        $response = $this->actingAs($this->admin)->post("/mariages/{$wedding->id}/compte-couple", [
            'name' => 'Yao & Akossiwa', 'email' => 'yao@example.com', 'phone' => '90 11 22 33',
        ])->assertRedirect();

        $credentials = $response->getSession()->get('credentials');
        $this->assertSame(10, strlen($credentials['password']));

        $user = User::where('email', 'yao@example.com')->firstOrFail();
        $this->assertSame(UserRole::Couple, $user->role);
        $this->assertTrue(Hash::check($credentials['password'], $user->password));
        $this->assertSame($user->id, $wedding->fresh()->user_id);

        // Le couple peut se connecter et accède à son mariage.
        $this->post('/logout');
        $this->post('/login', ['email' => 'yao@example.com', 'password' => $credentials['password']])->assertRedirect('/dashboard');

        // Nouveau mot de passe.
        $reset = $this->actingAs($this->admin)->post("/mariages/{$wedding->id}/compte-couple/mot-de-passe");
        $newPassword = $reset->getSession()->get('credentials')['password'];
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertFalse(Hash::check($credentials['password'], $user->fresh()->password));
    }

    public function test_photo_de_couverture_recadree_et_musique(): void
    {
        Storage::fake('public');
        $wedding = Wedding::factory()->create();

        $this->actingAs($this->admin)->post("/mariages/{$wedding->id}/medias", [
            'cover_photo' => UploadedFile::fake()->image('photo.jpg', 2000, 3000),
            'music_file' => UploadedFile::fake()->create('chanson.mp3', 500, 'audio/mpeg'),
        ])->assertRedirect();

        $wedding->refresh();
        Storage::disk('public')->assertExists($wedding->cover_photo);
        Storage::disk('public')->assertExists($wedding->music_file);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($wedding->cover_photo));
        $this->assertSame([1200, 630], [$w, $h]);

        // L'invitation l'utilise pour l'aperçu WhatsApp.
        $guest = Guest::factory()->for($wedding)->create();
        $this->get("/i/{$guest->token}")->assertSee('og:image', false);
    }

    public function test_apercu_avec_couleurs_en_direct(): void
    {
        $wedding = Wedding::factory()->create(['theme' => WeddingTheme::RoyalKente]);

        $this->actingAs($this->admin)->get("/mariages/{$wedding->id}/apercu?theme=elegance_or&accent=7A1F3D")
            ->assertOk()
            ->assertSee('APERÇU', false)
            ->assertSee("font-family: 'Pinyon Script'", false)
            ->assertSee('--accent:#7A1F3D', false);

        // Rien n'est enregistré.
        $this->assertSame(WeddingTheme::RoyalKente, $wedding->fresh()->theme);
    }
}
