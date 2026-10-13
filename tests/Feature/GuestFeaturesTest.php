<?php

namespace Tests\Feature;

use App\Enums\NotifyMode;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use App\Notifications\DailyDigest;
use App\Notifications\GiftDeclared;
use App\Notifications\GuestResponded;
use App\Notifications\SharedLinkSuspected;
use App\Support\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GuestFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    private Event $dot;

    private Event $reception;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create([
            'groom_name' => 'Kossi', 'bride_name' => 'Ella',
            'mobile_money' => [['operator' => 'Flooz', 'number' => '+22899000000', 'name' => 'Ella']],
        ]);
        $this->dot = Event::factory()->for($this->wedding)->create(['title' => 'La dot', 'starts_at' => now()->addMonths(2)]);
        $this->reception = Event::factory()->for($this->wedding)->create(['title' => 'Réception', 'starts_at' => now()->addMonths(2)->addHours(8)]);
    }

    private function guest(array $attributes = []): Guest
    {
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Afi', 'max_companions' => 2] + $attributes);
        $guest->events()->sync([$this->dot->id, $this->reception->id]);

        return $guest;
    }

    /* ---------------- Réponse par événement ---------------- */

    public function test_l_invite_choisit_les_moments_auxquels_il_vient(): void
    {
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", [
            'rsvp_status' => 'confirme', 'companions_count' => 1, 'companion_names' => ['Kodjo', 'ignoré'],
            'events_shown' => 1, 'events' => [$this->reception->id],
        ])->assertRedirect();

        $guest->refresh()->load('events');
        $this->assertSame(RsvpStatus::Confirme, $guest->rsvp_status);
        $this->assertSame(['Kodjo'], $guest->companion_names);
        $this->assertSame(['Réception'], $guest->attendingEvents()->pluck('title')->all());

        $stats = $this->wedding->eventStats();
        $this->assertSame(2, $stats[$this->reception->id]['expected_people']);
        $this->assertSame(0, $stats[$this->dot->id]['expected_people']);
        $this->assertSame(1, $stats[$this->dot->id]['declined']);
    }

    public function test_ne_cocher_aucun_moment_revient_a_decliner(): void
    {
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 2, 'events_shown' => 1]);

        $guest->refresh();
        $this->assertSame(RsvpStatus::Decline, $guest->rsvp_status);
        $this->assertSame(0, $guest->companions_count);
    }

    public function test_un_evenement_d_un_autre_mariage_est_ignore(): void
    {
        $guest = $this->guest();
        $foreign = Event::factory()->create();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'events_shown' => 1, 'events' => [$foreign->id, $this->dot->id]]);

        $this->assertSame(['La dot'], $guest->fresh()->load('events')->attendingEvents()->pluck('title')->all());
    }

    /* ---------------- Notifications aux mariés ---------------- */

    public function test_les_maries_sont_prevenus_de_chaque_reponse(): void
    {
        Notification::fake();
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme', 'companions_count' => 2]);

        Notification::assertSentTo($this->wedding->user, GuestResponded::class, function (GuestResponded $notification, array $channels) {
            return in_array('mail', $channels, true)
                && $notification->toArray($this->wedding->user)['title'] === '🎉 Afi vient de confirmer avec 2 accompagnants';
        });
    }

    public function test_recapitulatif_du_soir_au_lieu_d_un_e_mail_par_reponse(): void
    {
        Notification::fake();
        $this->wedding->update(['notify_mode' => NotifyMode::Daily]);
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'decline']);

        Notification::assertSentTo($this->wedding->user, GuestResponded::class, fn ($n, array $channels) => $channels === ['database']);

        $this->artisan('ouiday:digest')->assertSuccessful();
        Notification::assertSentTo($this->wedding->user, DailyDigest::class, fn (DailyDigest $n) => $n->responses->contains('id', $guest->id));
    }

    public function test_l_organisateur_est_aussi_prevenu(): void
    {
        Notification::fake();
        $organizer = User::factory()->organizer()->create();
        $this->wedding->forceFill(['organizer_id' => $organizer->id])->save();
        $guest = $this->guest();

        $this->post("/i/{$guest->token}", ['rsvp_status' => 'decline']);

        Notification::assertSentTo([$this->wedding->user, $organizer], GuestResponded::class);
    }

    public function test_les_reponses_s_affichent_dans_la_cloche(): void
    {
        $guest = $this->guest();
        $this->post("/i/{$guest->token}", ['rsvp_status' => 'confirme']);

        $this->actingAs($this->wedding->user)->get('/notifications')->assertOk()->assertSee('Afi vient de confirmer');
        $this->assertSame(0, $this->wedding->user->unreadNotifications()->count());
    }

    /* ---------------- Cagnotte ---------------- */

    public function test_j_ai_participe_previent_les_maries_une_seule_fois(): void
    {
        Notification::fake();
        $guest = $this->guest();

        $this->post("/i/{$guest->token}/cadeau", ['gift_amount' => 10000, 'gift_note' => 'Pour votre foyer'])->assertRedirect();
        $this->post("/i/{$guest->token}/cadeau", ['gift_amount' => 15000]);

        Notification::assertSentToTimes($this->wedding->user, GiftDeclared::class, 1);
        $this->assertSame(15000, $guest->fresh()->gift_amount);

        $this->actingAs($this->wedding->user)->get('/mon-mariage/cagnotte')->assertOk()->assertSee('Afi')->assertSee('15 000');
    }

    /* ---------------- Liens transférés ---------------- */

    public function test_un_lien_ouvert_sur_trois_telephones_alerte_les_maries(): void
    {
        Notification::fake();
        $guest = $this->guest();

        foreach (['tel-a', 'tel-b', 'tel-a', 'tel-c', 'tel-d'] as $device) {
            $this->withCookie('ouiday_d', $device)->get("/i/{$guest->token}")->assertOk();
        }

        $guest->refresh();
        $this->assertSame(4, $guest->devicesCount());
        $this->assertNotNull($guest->shared_alert_at);
        Notification::assertSentToTimes($this->wedding->user, SharedLinkSuspected::class, 1);
    }

    public function test_les_maries_qui_testent_le_lien_ne_comptent_pas(): void
    {
        $guest = $this->guest();

        $this->actingAs($this->wedding->user)->get("/i/{$guest->token}")->assertOk();

        $guest->refresh();
        $this->assertSame(0, $guest->devicesCount());
        $this->assertNull($guest->invitation_opened_at);
    }

    public function test_nouveau_lien_l_ancien_lien_et_l_ancien_billet_ne_marchent_plus(): void
    {
        $guest = $this->guest();
        $guest->respond(RsvpStatus::Confirme);
        [$oldToken, $oldCode] = [$guest->token, $guest->fresh()->checkin_code];

        $this->actingAs($this->wedding->user)->post("/mon-mariage/invites/{$guest->id}/nouveau-lien")->assertRedirect();

        $guest->refresh();
        $this->assertNotSame($oldToken, $guest->token);
        $this->assertNotSame($oldCode, $guest->checkin_code);
        $this->assertSame(RsvpStatus::Confirme, $guest->rsvp_status);
        $this->get("/i/{$oldToken}")->assertNotFound();
        $this->get("/billet/{$oldCode}")->assertNotFound();
        $this->get("/i/{$guest->token}")->assertOk();
    }

    public function test_nouveau_lien_peut_effacer_la_reponse(): void
    {
        $guest = $this->guest();
        $guest->respond(RsvpStatus::Confirme, 2);

        $this->actingAs($this->wedding->user)->post("/mon-mariage/invites/{$guest->id}/nouveau-lien", ['reset_answer' => 1]);

        $guest->refresh()->load('events');
        $this->assertSame(RsvpStatus::EnAttente, $guest->rsvp_status);
        $this->assertSame(0, $guest->companions_count);
        $this->assertTrue($guest->events->every(fn ($e) => $e->pivot->rsvp_status === null));
    }

    public function test_impossible_de_regenerer_le_lien_d_un_autre_mariage(): void
    {
        $other = Guest::factory()->create();
        $token = $other->token;

        $this->actingAs($this->wedding->user)->post("/mon-mariage/invites/{$other->id}/nouveau-lien")->assertNotFound();
        $this->assertSame($token, $other->fresh()->token);
    }

    /* ---------------- Corbeille ---------------- */

    public function test_corbeille_restaurer_puis_supprimer_definitivement(): void
    {
        $guest = $this->guest();
        $this->actingAs($this->wedding->user)->delete("/mon-mariage/invites/{$guest->id}");

        $this->actingAs($this->wedding->user)->get('/mon-mariage/invites/corbeille')->assertOk()->assertSee('Afi');
        $this->actingAs($this->wedding->user)->post("/mon-mariage/invites/corbeille/{$guest->id}")->assertRedirect();
        $this->assertNotSoftDeleted($guest);

        $guest->delete();
        $this->actingAs($this->wedding->user)->delete("/mon-mariage/invites/corbeille/{$guest->id}")->assertRedirect();
        $this->assertModelMissing($guest);
    }

    public function test_la_corbeille_d_un_autre_mariage_est_inaccessible(): void
    {
        $other = Guest::factory()->create();
        $other->delete();

        $this->actingAs($this->wedding->user)->post("/mon-mariage/invites/corbeille/{$other->id}")->assertNotFound();
        $this->assertSoftDeleted($other);
    }

    public function test_la_corbeille_se_vide_apres_30_jours(): void
    {
        $old = $this->guest();
        $old->delete();
        $recent = $this->guest(['display_name' => 'Récent']);
        $recent->delete();
        $old->forceFill(['deleted_at' => now()->subDays(31)])->save();

        $this->artisan('model:prune', ['--model' => [Guest::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertSoftDeleted($recent);
    }

    /* ---------------- Relances WhatsApp ---------------- */

    public function test_la_relance_utilise_son_propre_message_et_note_la_date(): void
    {
        $guest = $this->guest(['invitation_sent_at' => now()->subWeek()]);

        $this->actingAs($this->wedding->user)->get('/mon-mariage/invites/envoi?groupe=en_attente')
            ->assertOk()->assertSee('Petit rappel', false);

        $this->actingAs($this->wedding->user)->postJson("/mon-mariage/invites/{$guest->id}/envoyee?type=relance")->assertOk();
        $this->assertNotNull($guest->fresh()->reminder_sent_at);

        $this->actingAs($this->wedding->user)->put('/mon-mariage/invites/message-whatsapp', ['type' => 'relance', 'whatsapp_template' => 'Coucou {nom}, tu viens ? {lien}'])->assertRedirect();
        $this->assertSame('Coucou {nom}, tu viens ? {lien}', $this->wedding->fresh()->whatsapp_reminder_template);
    }

    /* ---------------- Langue ---------------- */

    public function test_l_invitation_en_anglais(): void
    {
        $guest = $this->guest(['locale' => 'en']);

        $this->get("/i/{$guest->token}")->assertOk()->assertSee('Will you join us?')->assertSee('lang="en"', false);
        // L'invité peut repasser en français lui-même.
        $this->get("/i/{$guest->token}?lang=fr")->assertSee('Serez-vous des nôtres', false);
    }

    public function test_le_message_whatsapp_par_defaut_suit_la_langue_de_l_invite(): void
    {
        $guest = $this->guest(['locale' => 'en']);

        $this->assertStringContainsString('are delighted to invite you', WhatsAppMessage::render($guest));
    }

    /* ---------------- Après le mariage ---------------- */

    public function test_apres_le_mariage_l_invitation_remercie_les_invites(): void
    {
        $guest = $this->guest();
        $this->wedding->update(['thank_you_message' => 'Merci pour cette journée magique']);
        $this->travelTo(now()->addMonths(3));

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('Merci pour cette journée magique')
            ->assertDontSee('Serez-vous des nôtres', false);
    }
}
