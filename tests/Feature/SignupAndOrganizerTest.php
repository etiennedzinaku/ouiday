<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignupAndOrganizerTest extends TestCase
{
    use RefreshDatabase;

    private function signupData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'couple',
            'name' => 'Kossi & Ella',
            'email' => 'kossi@example.com',
            'phone' => '90 12 34 56',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'groom_name' => 'Kossi',
            'bride_name' => 'Ella',
            'wedding_date' => now()->addMonths(4)->format('Y-m-d'),
            'theme' => 'royal_kente',
        ], $overrides);
    }

    /* ---------------- Inscription ---------------- */

    public function test_un_couple_cree_son_compte_et_son_invitation_en_essai(): void
    {
        $this->get('/inscription')->assertOk()->assertSee('Créer mon invitation');

        $response = $this->post('/inscription', $this->signupData());

        $user = User::firstWhere('email', 'kossi@example.com');
        $this->assertSame(UserRole::Couple, $user->role);
        $this->assertSame('+22890123456', $user->phone);
        $this->assertAuthenticatedAs($user);

        $wedding = $user->wedding;
        $this->assertSame('Kossi & Ella', $wedding->couple_names);
        $this->assertFalse($wedding->isPaid());
        $this->assertSame(10, $wedding->maxGuests());
        $response->assertRedirect(route('weddings.edit', $wedding));

        $this->get("/mariages/{$wedding->id}")->assertOk();
    }

    public function test_un_organisateur_cree_son_espace_sans_mariage(): void
    {
        $this->post('/inscription', $this->signupData(['type' => 'organisateur', 'name' => 'Élégance Events', 'groom_name' => '', 'bride_name' => '']))
            ->assertRedirect(route('organizer.dashboard'));

        $user = User::firstWhere('email', 'kossi@example.com');
        $this->assertSame(UserRole::Organisateur, $user->role);
        $this->assertSame(0, Wedding::count());
    }

    public function test_l_inscription_refuse_une_adresse_deja_utilisee(): void
    {
        User::factory()->create(['email' => 'kossi@example.com']);

        $this->post('/inscription', $this->signupData())->assertSessionHasErrors('email');
        $this->assertSame(0, Wedding::count());
    }

    public function test_un_couple_ne_peut_pas_s_inscrire_sans_les_infos_du_mariage(): void
    {
        $this->post('/inscription', $this->signupData(['groom_name' => '', 'wedding_date' => '']))
            ->assertSessionHasErrors(['groom_name', 'wedding_date']);
        $this->assertGuest();
    }

    /* ---------------- Organisateur ---------------- */

    public function test_l_organisateur_ne_voit_que_ses_mariages(): void
    {
        $organizer = User::factory()->organizer()->create();
        Wedding::factory()->organizedBy($organizer)->create(['groom_name' => 'Yao', 'bride_name' => 'Afi']);
        Wedding::factory()->create(['groom_name' => 'Secret', 'bride_name' => 'Couple']);

        $this->actingAs($organizer)->get('/dashboard')->assertRedirect(route('organizer.dashboard'));
        $this->actingAs($organizer)->get('/organisateur')->assertOk()->assertSee('Yao &amp; Afi', false)->assertDontSee('Secret');
    }

    public function test_l_organisateur_cree_un_mariage_et_gere_ses_invites(): void
    {
        $organizer = User::factory()->organizer()->create();

        $this->actingAs($organizer)->post('/organisateur/mariages', [
            'groom_name' => 'Edem', 'bride_name' => 'Dela',
            'wedding_date' => now()->addMonths(3)->format('Y-m-d'), 'theme' => 'jardin_floral',
        ])->assertRedirect();

        $wedding = Wedding::firstWhere('groom_name', 'Edem');
        $this->assertSame($organizer->id, $wedding->organizer_id);
        $this->assertNull($wedding->user_id);

        // Le mariage créé devient le mariage en cours de l'espace de gestion.
        $this->actingAs($organizer)->post('/mon-mariage/invites', ['full_name' => 'Tante Yawa', 'max_companions' => 1])->assertRedirect();
        $this->assertSame(1, $wedding->guests()->count());
    }

    public function test_l_organisateur_ne_peut_pas_choisir_le_mariage_d_un_autre(): void
    {
        $organizer = User::factory()->organizer()->create();
        $other = Wedding::factory()->create();

        $this->actingAs($organizer)->post("/organisateur/mariages/{$other->id}/gerer")->assertForbidden();
        // Sans mariage choisi, l'espace de gestion renvoie vers sa liste.
        $this->actingAs($organizer)->get('/mon-mariage/invites')->assertRedirect(route('organizer.dashboard'));
    }

    public function test_l_organisateur_cree_le_compte_du_couple(): void
    {
        $organizer = User::factory()->organizer()->create();
        $wedding = Wedding::factory()->organizedBy($organizer)->create(['user_id' => null]);

        $this->actingAs($organizer)->post("/mariages/{$wedding->id}/compte-couple", [
            'name' => 'Edem & Dela', 'email' => 'edem@example.com',
        ])->assertRedirect()->assertSessionHas('credentials');

        $this->assertSame('edem@example.com', $wedding->fresh()->user->email);
    }
}
