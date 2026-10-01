<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_couple_ne_gere_que_ses_propres_invites(): void
    {
        $mine = Wedding::factory()->create();
        $other = Wedding::factory()->create();
        $myGuest = Guest::factory()->for($mine)->create();
        $otherGuest = Guest::factory()->for($other)->create();

        $couple = $mine->user;

        $this->assertTrue($couple->can('manageGuests', $mine));
        $this->assertFalse($couple->can('manageGuests', $other));
        $this->assertTrue($couple->can('update', $myGuest));
        $this->assertFalse($couple->can('update', $otherGuest));
        $this->assertFalse($couple->can('delete', $otherGuest));
    }

    public function test_le_couple_ne_modifie_pas_les_reglages_du_mariage(): void
    {
        $wedding = Wedding::factory()->create();

        $this->assertTrue($wedding->user->can('view', $wedding));
        $this->assertFalse($wedding->user->can('update', $wedding));
        $this->assertFalse($wedding->user->can('create', Wedding::class));
    }

    public function test_l_admin_peut_tout_faire(): void
    {
        $admin = User::factory()->admin()->create();
        $wedding = Wedding::factory()->create();
        $guest = Guest::factory()->for($wedding)->create();

        $this->assertTrue($admin->can('update', $wedding));
        $this->assertTrue($admin->can('create', Wedding::class));
        $this->assertTrue($admin->can('delete', $guest));
    }
}
