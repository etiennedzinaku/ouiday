<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function guest(array $attributes = [], ?Wedding $wedding = null): Guest
    {
        return Guest::factory()
            ->for($wedding ?? Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella']))
            ->create(['display_name' => 'Famille Mensah', 'max_companions' => 2] + $attributes);
    }

    public function test_l_invite_voit_son_invitation_personnalisee(): void
    {
        $guest = $this->guest();

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('Pour Famille Mensah')
            ->assertSee('Kossi')
            ->assertSee('noindex, nofollow', false)
            ->assertSee('og:title', false)
            ->assertSee('Serez-vous des nôtres', false);
    }

    public function test_la_premiere_ouverture_est_enregistree(): void
    {
        $guest = $this->guest();
        $this->assertNull($guest->invitation_opened_at);

        $this->get("/i/{$guest->token}");

        $this->assertNotNull($guest->fresh()->invitation_opened_at);
    }

    public function test_un_jeton_inconnu_ou_mal_forme_donne_404(): void
    {
        $this->get('/i/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/i/trop-court')->assertNotFound();
    }

    public function test_un_mariage_desactive_n_est_plus_accessible(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->inactive()->create());

        $this->get("/i/{$guest->token}")->assertNotFound();
    }

    public function test_seuls_les_evenements_de_l_invite_sont_affiches(): void
    {
        $wedding = Wedding::factory()->create();
        $reception = Event::factory()->for($wedding)->create(['title' => 'Grande réception']);
        Event::factory()->for($wedding)->create(['title' => 'Cérémonie privée de la dot']);

        $guest = $this->guest(wedding: $wedding);
        $guest->events()->attach($reception);

        $this->get("/i/{$guest->token}")
            ->assertSee('Grande réception')
            ->assertDontSee('Cérémonie privée de la dot');
    }

    public function test_l_invite_confirme_sa_presence(): void
    {
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", [
            'rsvp_status' => 'confirme',
            'companions_count' => 2,
            'message_to_couple' => 'Félicitations !',
        ])->assertRedirect(route('invitation.show', $guest->token).'#reponse');

        $guest->refresh();
        $this->assertSame(RsvpStatus::Confirme, $guest->rsvp_status);
        $this->assertSame(2, $guest->companions_count);
        $this->assertSame('Félicitations !', $guest->message_to_couple);

        $this->get("/i/{$guest->token}")->assertSee('Votre présence est confirmée avec 2 accompagnants');
    }

    public function test_trop_d_accompagnants_est_refuse(): void
    {
        $guest = $this->guest(['max_companions' => 1]);

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 5])
            ->assertSessionHasErrors('companions_count');

        $this->assertSame(RsvpStatus::EnAttente, $guest->fresh()->rsvp_status);
    }

    public function test_l_invite_peut_modifier_sa_reponse(): void
    {
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 2]);
        $this->post("/i/{$guest->token}", ['rsvp_status' => 'decline', 'companions_count' => 2]);

        $guest->refresh();
        $this->assertSame(RsvpStatus::Decline, $guest->rsvp_status);
        $this->assertSame(0, $guest->companions_count);
    }

    public function test_reponse_impossible_apres_la_date_limite(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->rsvpClosed()->create());

        $this->get("/i/{$guest->token}")
            ->assertSee('Les réponses sont closes')
            ->assertDontSee('Envoyer ma réponse');

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme'])
            ->assertSessionHasErrors('rsvp_status');

        $this->assertSame(RsvpStatus::EnAttente, $guest->fresh()->rsvp_status);
    }

    public function test_les_envois_sont_limites(): void
    {
        $guest = $this->guest();

        for ($i = 0; $i < 5; $i++) {
            $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme'])->assertRedirect();
        }

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme'])->assertTooManyRequests();
    }

    public function test_les_familles_et_les_sections_facultatives(): void
    {
        $wedding = Wedding::factory()->create([
            'groom_family' => 'Amouzou',
            'bride_family' => 'Lawson',
            'practical_info' => "Parking gardé\nRéception réservée aux adultes",
            'protocol_phone' => '97 88 99 00',
            'mobile_money' => [['operator' => 'Flooz', 'number' => '96 12 34 56']],
        ]);

        $this->get('/i/'.$this->guest(wedding: $wedding)->token)
            ->assertSee('AMOUZOU et LAWSON')
            ->assertSee('Réception réservée aux adultes')
            ->assertSee('wa.me/22897889900', false)
            ->assertSee('+228 96 12 34 56')
            ->assertSee('Woezɔ');
    }

    public function test_les_sections_vides_sont_masquees(): void
    {
        $this->get('/i/'.$this->guest()->token)
            ->assertDontSee('class="families"', false)
            ->assertDontSee('Infos pratiques')
            ->assertDontSee('Contribuer à notre foyer')
            ->assertDontSee('class="guestbook"', false);
    }

    public function test_le_livre_d_or_n_affiche_que_les_mots_publics(): void
    {
        $wedding = Wedding::factory()->create(['guestbook_enabled' => true]);
        $public = $this->guest(['display_name' => 'Afi'], $wedding);
        $public->respond(RsvpStatus::Confirme, 0, 'Mot public', true);
        $private = Guest::factory()->for($wedding)->create(['display_name' => 'Komla']);
        $private->respond(RsvpStatus::Confirme, 0, 'Mot privé', false);

        $this->get("/i/{$public->token}")
            ->assertSee('class="guestbook"', false)
            ->assertSee('Mot public')
            ->assertDontSee('Mot privé');
    }

    public function test_le_numero_de_table_apparait_une_fois_confirme(): void
    {
        $guest = $this->guest(['table_name' => 'Table 3 · Karité']);

        $this->get("/i/{$guest->token}")->assertDontSee('Table 3');

        $guest->respond(RsvpStatus::Confirme);
        $this->get("/i/{$guest->token}")->assertSee('Table 3 · Karité');
    }

    public function test_fichier_agenda_pour_un_evenement_de_l_invite(): void
    {
        $wedding = Wedding::factory()->create();
        $mine = Event::factory()->for($wedding)->create(['title' => 'Réception', 'starts_at' => '2026-12-19 19:30']);
        $other = Event::factory()->for($wedding)->create();
        $guest = $this->guest(wedding: $wedding);
        $guest->events()->attach($mine);

        $this->get("/i/{$guest->token}/agenda/{$mine->id}.ics")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertSee('DTSTART:20261219T193000Z', false)
            ->assertSee('TRIGGER:-P1D', false);

        // Un événement auquel l'invité n'est pas convié reste inaccessible.
        $this->get("/i/{$guest->token}/agenda/{$other->id}.ics")->assertNotFound();
    }

    public function test_la_musique_n_est_jamais_en_lecture_automatique(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->create(['music_file' => 'music/test.mp3']));

        $this->get("/i/{$guest->token}")
            ->assertSee('data-music', false)
            ->assertDontSee('autoplay', false);
    }
}
