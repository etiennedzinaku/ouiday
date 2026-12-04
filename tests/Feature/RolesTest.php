<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_admin_est_redirige_vers_son_espace(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_le_couple_est_redirige_vers_son_espace(): void
    {
        $couple = User::factory()->create();
        Wedding::factory()->for($couple)->create();

        $this->actingAs($couple)->get('/dashboard')->assertRedirect(route('couple.dashboard'));
        $this->actingAs($couple)->get('/mon-mariage')->assertOk();
    }

    public function test_le_couple_n_a_pas_acces_a_l_admin(): void
    {
        $couple = User::factory()->create();

        $this->actingAs($couple)->get('/admin')->assertForbidden();
    }

    public function test_l_admin_choisit_d_abord_le_mariage_a_gerer(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/mon-mariage')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/mon-mariage/invites')->assertRedirect(route('admin.dashboard'));
    }

    public function test_l_admin_gere_les_invites_de_n_importe_quel_mariage(): void
    {
        $admin = User::factory()->admin()->create();
        $wedding = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella']);

        $this->actingAs($admin)->post("/admin/mariages/{$wedding->id}/gerer")->assertRedirect(route('couple.guests.index'));

        $this->actingAs($admin)->post('/mon-mariage/invites', ['full_name' => 'Ama Mensah', 'max_companions' => 1])->assertRedirect();

        $this->assertSame(['Ama Mensah'], $wedding->guests()->pluck('full_name')->all());
    }

    public function test_un_couple_ne_peut_pas_gerer_un_autre_mariage_par_l_admin(): void
    {
        $wedding = Wedding::factory()->create();
        $other = Wedding::factory()->create();

        $this->actingAs($wedding->user)->post("/admin/mariages/{$other->id}/gerer")->assertForbidden();
    }

    public function test_un_visiteur_doit_se_connecter(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/mon-mariage')->assertRedirect('/login');
    }

    public function test_couple_sans_mariage_voit_un_message_d_attente(): void
    {
        $couple = User::factory()->create();

        $this->actingAs($couple)->get('/mon-mariage')
            ->assertOk()
            ->assertSee('en cours de préparation');
    }

    public function test_l_inscription_publique_est_desactivee(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/inscription')->assertNotFound();
        $this->post('/inscription', ['email' => 'kossi@example.com'])->assertNotFound();
    }
}
