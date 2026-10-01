<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaque_invite_recoit_un_jeton_unique_de_32_caracteres(): void
    {
        $guests = Guest::factory()->count(20)->create();

        $tokens = $guests->pluck('token');
        $this->assertTrue($tokens->every(fn ($t) => strlen($t) === 32 && ctype_alnum($t)));
        $this->assertCount(20, $tokens->unique());
    }

    public function test_le_jeton_n_est_pas_modifiable_par_un_formulaire(): void
    {
        $guest = Guest::factory()->create();
        $original = $guest->token;

        $guest->fill(['token' => 'pirate', 'rsvp_status' => 'confirme'])->save();

        $this->assertSame($original, $guest->fresh()->token);
        $this->assertSame(RsvpStatus::EnAttente, $guest->fresh()->rsvp_status);
    }

    public function test_le_slug_est_genere_et_unique(): void
    {
        $a = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella', 'slug' => null]);
        $b = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella', 'slug' => null]);

        $this->assertSame('kossi-et-ella', $a->slug);
        $this->assertSame('kossi-et-ella-2', $b->slug);
        $this->assertSame('K & E', $a->initials);
    }

    public function test_la_reponse_borne_les_accompagnants(): void
    {
        $guest = Guest::factory()->create(['max_companions' => 2]);

        $guest->respond(RsvpStatus::Confirme, 10, '  Félicitations !  ');
        $this->assertSame(2, $guest->fresh()->companions_count);
        $this->assertSame('Félicitations !', $guest->fresh()->message_to_couple);
        $this->assertNotNull($guest->fresh()->responded_at);

        $guest->respond(RsvpStatus::Decline, 2);
        $this->assertSame(0, $guest->fresh()->companions_count);
    }

    public function test_la_premiere_ouverture_seule_est_enregistree(): void
    {
        $guest = Guest::factory()->create();

        $this->travelTo(now()->subDay());
        $guest->markAsOpened();
        $first = $guest->fresh()->invitation_opened_at;
        $this->travelBack();

        $guest->markAsOpened();
        $this->assertEquals($first, $guest->fresh()->invitation_opened_at);
    }

    public function test_un_invite_ne_voit_que_ses_evenements_dans_l_ordre(): void
    {
        $wedding = Wedding::factory()->create();
        $reception = Event::factory()->for($wedding)->create(['starts_at' => '2026-12-19 19:00']);
        $eglise = Event::factory()->for($wedding)->create(['starts_at' => '2026-12-19 10:00']);
        Event::factory()->for($wedding)->create(['starts_at' => '2026-12-17 15:00']); // dot, non convié

        $guest = Guest::factory()->for($wedding)->create();
        $guest->events()->attach([$reception->id, $eglise->id]);

        $this->assertSame([$eglise->id, $reception->id], $guest->events->pluck('id')->all());
    }

    public function test_les_statistiques(): void
    {
        $wedding = Wedding::factory()->create();
        Guest::factory()->for($wedding)->confirmed(2)->create(['max_companions' => 2]);
        Guest::factory()->for($wedding)->confirmed(0)->create();
        Guest::factory()->for($wedding)->declined()->create();
        Guest::factory()->for($wedding)->opened()->create();
        Guest::factory()->for($wedding)->create();

        $this->assertSame([
            'total' => 5,
            'confirmed' => 2,
            'declined' => 1,
            'pending' => 2,
            'expected_people' => 4, // 1 + 2 accompagnants, puis 1
            'opened' => 4,
            'sent' => 0,
        ], $wedding->stats());
    }

    public function test_date_limite_de_reponse(): void
    {
        $this->assertTrue(Wedding::factory()->create()->isRsvpOpen());
        $this->assertFalse(Wedding::factory()->rsvpClosed()->create()->isRsvpOpen());
    }

    public function test_le_seeder_de_demo(): void
    {
        $this->seed();

        $wedding = Wedding::where('slug', 'kossi-et-ella')->firstOrFail();
        $this->assertCount(4, $wedding->events);
        $this->assertSame(20, $wedding->guests()->count());
        $this->assertNotNull(Guest::where('token', config('ouiday.demo_tokens.royal_kente'))->first());
    }
}
