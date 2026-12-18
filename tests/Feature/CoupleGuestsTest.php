<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CoupleGuestsTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella']);
    }

    /* ---------------- Liste ---------------- */

    public function test_liste_filtres_et_recherche(): void
    {
        Guest::factory()->for($this->wedding)->confirmed()->create(['display_name' => 'Tante Yawa', 'full_name' => 'Yawa Agbodjan']);
        Guest::factory()->for($this->wedding)->declined()->create(['display_name' => 'Esi', 'full_name' => 'Esi Adjovi']);
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Komla', 'full_name' => 'Komla Amouzou']);

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites')
            ->assertOk()->assertSee('Tante Yawa')->assertSee('Esi')->assertSee('Komla');

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites?filtre=confirme')
            ->assertSee('Tante Yawa')->assertDontSee('Komla');

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites?q=yaw')
            ->assertSee('Tante Yawa')->assertDontSee('Esi');
    }

    public function test_on_ne_voit_pas_les_invites_d_un_autre_mariage(): void
    {
        $other = Guest::factory()->create(['display_name' => 'Invité secret']);

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites')->assertDontSee('Invité secret');
        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$other->id}/modifier")->assertNotFound();
        $this->actingAsTeamOf($this->wedding)->put("/mon-mariage/invites/{$other->id}", ['full_name' => 'Piraté', 'max_companions' => 0])->assertNotFound();
        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/invites/{$other->id}")->assertNotFound();
        $this->assertNotNull($other->fresh());
    }

    /* ---------------- Ajout / modification / suppression ---------------- */

    public function test_ajouter_un_invite_avec_ses_evenements(): void
    {
        $event = Event::factory()->for($this->wedding)->create();
        $foreign = Event::factory()->create();

        $this->actingAsTeamOf($this->wedding)->post('/mon-mariage/invites', [
            'full_name' => 'Famille Mensah Kodjo',
            'display_name' => '',
            'phone' => '90 12 34 56',
            'max_companions' => 3,
            'events' => [$event->id],
        ])->assertRedirect('/mon-mariage/invites');

        $guest = $this->wedding->guests()->first();
        $this->assertSame('Famille Mensah Kodjo', $guest->display_name); // repris du nom complet
        $this->assertSame('+22890123456', $guest->phone);
        $this->assertSame([$event->id], $guest->events->pluck('id')->all());

        // Un événement d'un autre mariage est refusé.
        $this->actingAsTeamOf($this->wedding)->post('/mon-mariage/invites', [
            'full_name' => 'Intrus', 'max_companions' => 0, 'events' => [$foreign->id],
        ])->assertSessionHasErrors('events.0');
    }

    public function test_modifier_un_invite_ajuste_les_accompagnants_confirmes(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['max_companions' => 3]);
        $guest->respond(RsvpStatus::Confirme, 3);

        $this->actingAsTeamOf($this->wedding)->put("/mon-mariage/invites/{$guest->id}", [
            'full_name' => $guest->full_name, 'display_name' => 'Famille M.', 'max_companions' => 1, 'table_name' => 'Table 4',
        ])->assertRedirect();

        $guest->refresh();
        $this->assertSame('Famille M.', $guest->display_name);
        $this->assertSame(1, $guest->companions_count);
        $this->assertSame('Table 4', $guest->table_name);
    }

    public function test_supprimer_un_invite_le_met_a_la_corbeille(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create();

        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/invites/{$guest->id}")->assertRedirect();

        $this->assertSoftDeleted($guest);
        $this->get("/i/{$guest->token}")->assertNotFound();
    }

    /* ---------------- WhatsApp ---------------- */

    public function test_envoi_whatsapp_note_la_date_et_redirige(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Tante Yawa', 'phone' => '90 12 34 56']);

        $response = $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$guest->id}/whatsapp");

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/22890123456?text=', $location);
        $text = rawurldecode(substr($location, strpos($location, '=') + 1));
        $this->assertStringContainsString('Bonjour Tante Yawa', $text);
        $this->assertStringContainsString($guest->invitation_url, $text);
        $this->assertNotNull($guest->fresh()->invitation_sent_at);
    }

    public function test_message_whatsapp_personnalise_et_lien_toujours_present(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Afi', 'phone' => null]);

        $this->actingAsTeamOf($this->wedding)->put('/mon-mariage/invites/message-whatsapp', [
            'whatsapp_template' => 'Coucou {nom}, voici notre faire-part !',
        ])->assertRedirect();

        $location = $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$guest->id}/whatsapp")->headers->get('Location');
        $text = rawurldecode(substr($location, strpos($location, '=') + 1));

        $this->assertStringStartsWith('https://wa.me/?text=', $location); // pas de numéro : choix du contact
        $this->assertStringContainsString('Coucou Afi, voici notre faire-part !', $text);
        $this->assertStringContainsString($guest->invitation_url, $text); // lien ajouté automatiquement
    }

    public function test_l_envoi_depuis_la_page_est_note_sans_la_quitter(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create();

        $this->actingAsTeamOf($this->wedding)->postJson("/mon-mariage/invites/{$guest->id}/envoyee")
            ->assertOk()->assertJsonStructure(['sent_at']);

        $this->assertNotNull($guest->fresh()->invitation_sent_at);
    }

    public function test_impossible_de_noter_l_envoi_pour_l_invite_d_un_autre_mariage(): void
    {
        $other = Guest::factory()->create();

        $this->actingAsTeamOf($this->wedding)->postJson("/mon-mariage/invites/{$other->id}/envoyee")->assertNotFound();
        $this->assertNull($other->fresh()->invitation_sent_at);
    }

    public function test_envoi_en_serie_par_groupe(): void
    {
        // Noms complets fixés : un nom tiré au hasard pourrait contenir « Komla ».
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Tante Yawa', 'full_name' => 'Yawa Agbodjan', 'phone' => '90 12 34 56']);
        Guest::factory()->for($this->wedding)->create(['display_name' => 'Komla', 'full_name' => 'Komla Amouzou', 'invitation_sent_at' => now()]);
        Guest::factory()->create(['display_name' => 'Invité secret']);

        // Sans groupe choisi : les compteurs, pas encore de file.
        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites/envoi')
            ->assertOk()->assertSee('Pas encore envoyées')->assertDontSee('Tante Yawa');

        // Pas encore envoyées : seulement Tante Yawa, avec son message prêt.
        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites/envoi?groupe=non_envoye')
            ->assertOk()
            ->assertSee('Tante Yawa')
            ->assertSee('22890123456')
            ->assertDontSee('Komla')
            ->assertDontSee('Invité secret');

        // Tout le monde : les deux invités du couple, jamais ceux d'un autre mariage.
        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites/envoi?groupe=tous')
            ->assertSee('Tante Yawa')->assertSee('Komla')->assertDontSee('Invité secret');
    }

    /* ---------------- Import / export ---------------- */

    public function test_import_csv_avec_doublons_et_erreurs(): void
    {
        $event = Event::factory()->for($this->wedding)->create();
        // Nom fixe : un nom tiré au hasard pourrait être « Afi Lawson », comme dans le fichier.
        Guest::factory()->for($this->wedding)->create(['phone' => '91 00 00 01', 'full_name' => 'Invité existant', 'display_name' => 'Invité existant']);

        $csv = "nom,nom_affiché,téléphone,accompagnants_max,table\n"
            ."Afi Lawson,Afi,90 12 34 56,1,Table 1\n"
            ."Doublon,Doublon,91 00 00 01,0,\n"
            .",Sans nom,90 00 00 02,0,\n"
            ."Komla,,93 45 67 89,beaucoup,\n"
            ."Famille Agbeko,Famille Agbeko,+33 6 12 34 56 78,3,\n";

        $this->actingAsTeamOf($this->wedding)->post('/mon-mariage/invites/importer', [
            'file' => UploadedFile::fake()->createWithContent('invites.csv', $csv),
            'events' => [$event->id],
        ])->assertRedirect('/mon-mariage/invites')->assertSessionHas('import', function (array $report) {
            return $report['created'] === 2 && $report['skipped'] === 1 && $report['error_count'] === 2;
        });

        $afi = $this->wedding->guests()->where('full_name', 'Afi Lawson')->first();
        $this->assertSame('Afi', $afi->display_name);
        $this->assertSame('+22890123456', $afi->phone);
        $this->assertSame('Table 1', $afi->table_name);
        $this->assertSame([$event->id], $afi->events->pluck('id')->all());
        $this->assertSame('+33612345678', $this->wedding->guests()->where('full_name', 'Famille Agbeko')->value('phone'));
    }

    public function test_telechargements_modele_et_export(): void
    {
        Guest::factory()->for($this->wedding)->confirmed(1)->create(['max_companions' => 1]);

        $template = $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites/modele-excel')->assertOk();
        $this->assertStringContainsString('modele-invites-ouiday.xlsx', $template->headers->get('Content-Disposition'));

        $export = $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/invites/export')->assertOk();
        $this->assertStringContainsString('invites-kossi-ella', $export->headers->get('Content-Disposition'));
    }

    /* ---------------- Messages ---------------- */

    public function test_page_des_messages(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Sena']);
        $guest->respond(RsvpStatus::Confirme, 0, 'Trop hâte de danser avec vous !');

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/messages')
            ->assertOk()
            ->assertSee('Trop hâte de danser avec vous !')
            ->assertSee('Sena');
    }
}
