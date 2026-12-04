<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Le couple reçoit un compte pour envoyer ses invitations et suivre les
 * réponses ; tout le reste est préparé par l'équipe.
 */
class CoupleAccessTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    private Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella']);
        $this->guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Tante Yawa', 'phone' => '+22890123456']);
    }

    public function test_le_couple_voit_ses_reponses_envoie_ses_invitations_et_regarde_ses_souvenirs(): void
    {
        $couple = $this->wedding->user;

        $this->actingAs($couple)->get('/mon-mariage')->assertOk()->assertDontSee('Plan de tables');

        $this->actingAs($couple)->get('/mon-mariage/invites')
            ->assertOk()
            ->assertSee('Tante Yawa')
            ->assertSee('Envoyer')
            ->assertDontSee('Importer Excel')
            ->assertDontSee('Modifier')
            ->assertDontSee('Vos messages WhatsApp');

        $this->actingAs($couple)->get('/mon-mariage/invites/envoi')->assertOk();
        $this->actingAs($couple)->get("/mon-mariage/invites/{$this->guest->id}/whatsapp")->assertRedirect();
        $this->actingAs($couple)->post("/mon-mariage/invites/{$this->guest->id}/envoyee")->assertSuccessful();
        $this->actingAs($couple)->get('/mon-mariage/messages')->assertOk();

        // Album et bénédictions : à regarder et écouter, sans rien y changer.
        $this->actingAs($couple)->get('/mon-mariage/album')->assertOk()->assertDontSee('Masquer');
        $this->actingAs($couple)->get('/mon-mariage/benedictions')->assertOk()->assertDontSee('Activer les bénédictions');

        $this->assertNotNull($this->guest->fresh()->invitation_sent_at);
    }

    public function test_le_couple_ne_modifie_ni_ses_invites_ni_son_invitation(): void
    {
        $couple = $this->wedding->user;
        $event = Event::factory()->for($this->wedding)->create();

        $forbidden = [
            ['get', '/mon-mariage/invites/ajouter'],
            ['post', '/mon-mariage/invites', ['full_name' => 'Intrus', 'max_companions' => 0]],
            ['get', '/mon-mariage/invites/importer'],
            ['get', '/mon-mariage/invites/export'],
            ['get', "/mon-mariage/invites/{$this->guest->id}/modifier"],
            ['put', "/mon-mariage/invites/{$this->guest->id}", ['full_name' => 'Renommé', 'max_companions' => 0]],
            ['delete', "/mon-mariage/invites/{$this->guest->id}"],
            ['post', "/mon-mariage/invites/{$this->guest->id}/nouveau-lien"],
            ['put', '/mon-mariage/invites/message-whatsapp', ['whatsapp_template' => 'Coucou {lien}']],
            ['get', '/mon-mariage/tables'],
            ['get', '/mon-mariage/jour-j'],
            ['put', '/mon-mariage/benedictions/activation', ['enabled' => 0]],
            ['get', '/mon-mariage/jeu'],
            ['put', '/mon-mariage/reglages', ['notify_mode' => 'aucun']],
            ['get', "/mariages/{$this->wedding->id}"],
            ['put', "/mariages/{$this->wedding->id}/informations", ['groom_name' => 'Piraté']],
            ['put', "/mariages/{$this->wedding->id}/evenements/{$event->id}", ['title' => 'Piraté']],
            ['get', "/mariages/{$this->wedding->id}/apercu"],
        ];

        foreach ($forbidden as $request) {
            [$method, $uri] = $request;
            $this->actingAs($couple)->{$method}($uri, $request[2] ?? [])->assertForbidden();
        }

        $this->assertSame('Tante Yawa', $this->guest->fresh()->display_name);
        $this->assertSame(1, $this->wedding->guests()->count());
        $this->assertSame('Kossi', $this->wedding->fresh()->groom_name);
    }
}
