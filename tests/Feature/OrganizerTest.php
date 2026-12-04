<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerTest extends TestCase
{
    use RefreshDatabase;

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
