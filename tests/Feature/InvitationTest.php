<?php

namespace Tests\Feature;

use App\Enums\InvitationLayout;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_style_stories_une_page_par_section_avec_enveloppe(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->create(['layout' => InvitationLayout::Stories, 'love_story' => null]));

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('data-layout="stories"', false)
            ->assertSee('data-stories', false)
            ->assertSee('data-slide="hero"', false)
            ->assertSee('data-slide="rsvp"', false)
            ->assertDontSee('data-slide="story"', false)   // section vide : pas de page
            ->assertSee('data-envelope', false)
            ->assertSee('Serez-vous des nôtres', false);
    }

    public function test_style_livret_couverture_a_volets_sans_enveloppe(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->create(['layout' => InvitationLayout::Livret]));

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('class="book-cover"', false)
            ->assertSee('data-leaf="hero"', false)
            ->assertSee('Pour Famille Mensah')
            ->assertDontSee('class="envelope-screen"', false);
    }

    public function test_apres_la_reponse_le_livret_s_ouvre_sur_la_page_de_reponse(): void
    {
        $guest = $this->guest(wedding: Wedding::factory()->create(['layout' => InvitationLayout::Livret]));

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 1]);

        $this->get("/i/{$guest->token}")->assertOk(); // la session flash n'est lue qu'une fois
        $this->withSession(['rsvp_saved' => true])->get("/i/{$guest->token}")
            ->assertSee('data-start="rsvp"', false)
            ->assertDontSee('class="book-cover"', false);
    }

    public function test_l_apercu_fabrique_par_whatsapp_ne_compte_pas_comme_une_ouverture(): void
    {
        $guest = $this->guest();

        foreach (['WhatsApp/2.24.12.78 A', 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)', 'TelegramBot (like TwitterBot)'] as $agent) {
            $this->withHeader('User-Agent', $agent)->get("/i/{$guest->token}")->assertOk();
        }
        $this->assertNull($guest->fresh()->invitation_opened_at);

        // Le navigateur du téléphone, lui, compte.
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 13; TECNO KI5q) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Mobile Safari/537.36')
            ->get("/i/{$guest->token}");
        $this->assertNotNull($guest->fresh()->invitation_opened_at);
    }

    public function test_l_apercu_du_lien_a_une_image_aux_prenoms_des_maries(): void
    {
        $guest = $this->guest();
        $wedding = $guest->wedding;

        $this->get("/i/{$guest->token}")
            ->assertSee('/storage/weddings/'.$wedding->id.'/og-', false)
            ->assertSee('og:image:alt', false);

        $files = Storage::disk('public')->files("weddings/{$wedding->id}");
        $this->assertCount(1, $files);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($files[0]));
        $this->assertSame([1200, 630], [$width, $height]);
    }

    public function test_l_image_d_apercu_est_renouvelee_quand_les_prenoms_changent(): void
    {
        $guest = $this->guest();
        $wedding = $guest->wedding;

        $this->get("/i/{$guest->token}");
        $before = Storage::disk('public')->files("weddings/{$wedding->id}");

        $wedding->update(['bride_name' => 'Elena']);
        $this->get("/i/{$guest->token}");
        $after = Storage::disk('public')->files("weddings/{$wedding->id}");

        // Nouveau nom de fichier (WhatsApp recharge l'image), l'ancienne est supprimée.
        $this->assertCount(1, $after);
        $this->assertNotSame($before, $after);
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

    public function test_le_lien_pour_suivre_en_ligne_n_apparait_que_sur_l_evenement_retransmis(): void
    {
        $wedding = Wedding::factory()->create();
        $ceremony = Event::factory()->for($wedding)->create(['title' => 'Cérémonie', 'starts_at' => now()->addMonth(), 'stream_url' => 'https://zoom.us/j/123456789']);
        $townHall = Event::factory()->for($wedding)->create(['title' => 'Mairie', 'starts_at' => now()->addMonth()->addDay(), 'stream_url' => null]);

        $guest = $this->guest(wedding: $wedding);
        $guest->events()->attach([$ceremony->id, $townHall->id]);

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('href="https://zoom.us/j/123456789"', false)
            ->assertSeeTextInOrder(['Cérémonie', 'Suivre en direct', 'Mairie']);

        $townHall->delete();
        $ceremony->update(['stream_url' => null]);

        $this->get("/i/{$guest->token}")->assertDontSee('Suivre en direct');
    }

    public function test_un_direct_annonce_sans_lien_fait_patienter_jusqu_au_jour_j(): void
    {
        $wedding = Wedding::factory()->create();
        $ceremony = Event::factory()->for($wedding)->create(['title' => 'Cérémonie', 'stream_url' => null, 'stream_planned' => true]);
        $guest = $this->guest(wedding: $wedding);
        $guest->events()->attach($ceremony);

        $this->get("/i/{$guest->token}")
            ->assertSee('Suivre en direct')
            ->assertSee('data-stream-soon', false)
            ->assertSee('sera disponible ici le jour J');

        $ceremony->update(['stream_url' => 'https://zoom.us/j/123456789']);

        $this->get("/i/{$guest->token}")
            ->assertSee('href="https://zoom.us/j/123456789"', false)
            ->assertDontSee('sera disponible ici le jour J');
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
        ]);

        $this->get('/i/'.$this->guest(wedding: $wedding)->token)
            ->assertSee('AMOUZOU et LAWSON')
            ->assertSee('Réception réservée aux adultes')
            ->assertSee('wa.me/22897889900', false)
            ->assertSee('Woezɔ');
    }

    public function test_les_sections_vides_sont_masquees(): void
    {
        $this->get('/i/'.$this->guest()->token)
            ->assertDontSee('class="families"', false)
            ->assertDontSee('Infos pratiques')
            ->assertDontSee('class="guestbook"', false)
            ->assertDontSee('class="blessing"', false)
            ->assertDontSee('class="hijri"', false);
    }

    public function test_verset_et_date_hegirienne_pour_un_mariage_musulman(): void
    {
        $wedding = Wedding::factory()->create([
            'theme' => 'baraka',
            'wedding_date' => '2027-03-20',
            'blessing_text' => 'Il a mis entre vous de l\'affection et de la bonté.',
            'blessing_source' => 'Sourate Ar-Rûm · 30:21',
            'show_hijri_date' => true,
        ]);

        $this->get('/i/'.$this->guest(wedding: $wedding)->token)
            ->assertSee('de l&#039;affection et de la bonté', false)
            ->assertSee('Sourate Ar-Rûm · 30:21')
            ->assertSee('12 chawwal 1448 AH');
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
