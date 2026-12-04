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

    public function test_un_couple_envoie_a_ses_invites_sans_les_modifier(): void
    {
        $mine = Wedding::factory()->create();
        $other = Wedding::factory()->create();
        $myGuest = Guest::factory()->for($mine)->create();
        $otherGuest = Guest::factory()->for($other)->create();

        $couple = $mine->user;

        $this->assertTrue($couple->can('sendInvitations', $mine));
        $this->assertFalse($couple->can('sendInvitations', $other));
        $this->assertTrue($couple->can('view', $myGuest));
        $this->assertFalse($couple->can('view', $otherGuest));
        $this->assertFalse($couple->can('manageGuests', $mine));
        $this->assertFalse($couple->can('update', $myGuest));
        $this->assertFalse($couple->can('delete', $myGuest));
    }

    public function test_le_couple_consulte_son_mariage_sans_le_modifier(): void
    {
        $wedding = Wedding::factory()->create();
        $other = Wedding::factory()->create();

        $this->assertTrue($wedding->user->can('view', $wedding));
        $this->assertFalse($wedding->user->can('view', $other));
        $this->assertFalse($wedding->user->can('update', $wedding));
        $this->assertFalse($wedding->user->can('administer', $wedding));
        $this->assertFalse($wedding->user->can('manageCoupleAccount', $wedding));
        $this->assertFalse($wedding->user->can('create', Wedding::class));
    }

    public function test_l_organisateur_gere_uniquement_ses_mariages(): void
    {
        $organizer = User::factory()->organizer()->create();
        $mine = Wedding::factory()->organizedBy($organizer)->create();
        $other = Wedding::factory()->create();

        $this->assertTrue($organizer->can('update', $mine));
        $this->assertTrue($organizer->can('manageGuests', $mine));
        $this->assertTrue($organizer->can('manageCoupleAccount', $mine));
        $this->assertTrue($organizer->can('create', Wedding::class));
        $this->assertFalse($organizer->can('update', $other));
        $this->assertFalse($organizer->can('manageGuests', $other));
        $this->assertFalse($organizer->can('administer', $mine));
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
