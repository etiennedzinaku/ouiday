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

    public function test_l_admin_n_a_pas_acces_a_l_espace_couple(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/mon-mariage')->assertForbidden();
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
    }
}
