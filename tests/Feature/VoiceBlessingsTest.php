<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\VoiceBlessing;
use App\Models\Wedding;
use App\Notifications\BlessingReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceBlessingsTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    private Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['voice_blessings_enabled' => true]);
        $this->guest = Guest::factory()->for($this->wedding)->create(['display_name' => 'Tante Afi']);
    }

    /** Enregistrement tel que le produit le micro du navigateur (en-tête WebM). */
    private function recording(): UploadedFile
    {
        $webm = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08"
            ."\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02".str_repeat("\0", 200);

        return UploadedFile::fake()->createWithContent('benediction.webm', $webm);
    }

    /** Fichier audio importé (WAV), et non enregistré avec le micro de l'invitation. */
    private function importedFile(): UploadedFile
    {
        $samples = str_repeat("\0\0", 4000);
        $wav = 'RIFF'.pack('V', 36 + strlen($samples)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16)
            .'data'.pack('V', strlen($samples)).$samples;

        return UploadedFile::fake()->createWithContent('vocal.wav', $wav);
    }

    public function test_la_section_n_apparait_que_si_le_couple_l_a_activee(): void
    {
        $this->get("/i/{$this->guest->token}")->assertOk()->assertSee('Votre bénédiction en vocal');

        $this->wedding->update(['voice_blessings_enabled' => false]);

        $this->get("/i/{$this->guest->token}")->assertOk()->assertDontSee('Votre bénédiction en vocal');
        $this->post("/i/{$this->guest->token}/benediction", ['audio' => $this->recording(), 'duration' => 20])->assertNotFound();
    }

    public function test_l_invitation_ne_propose_pas_d_importer_un_fichier(): void
    {
        $this->get("/i/{$this->guest->token}")
            ->assertOk()
            ->assertSee('data-voice-mic', false)
            ->assertDontSee('name="audio"', false);
    }

    public function test_l_invite_envoie_sa_benediction_et_les_maries_sont_prevenus(): void
    {
        Storage::fake('local');
        Notification::fake();

        $this->post("/i/{$this->guest->token}/benediction", ['audio' => $this->recording(), 'duration' => 42])
            ->assertRedirect("/i/{$this->guest->token}#benediction")
            ->assertSessionHas('blessing_saved');

        $blessing = $this->guest->voiceBlessing;
        $this->assertSame(42, $blessing->duration);
        $this->assertSame('audio/webm', $blessing->mime_type);
        Storage::disk('local')->assertExists($blessing->path);
        Notification::assertSentTo($this->wedding->user, BlessingReceived::class);

        // L'invité la réécoute depuis son invitation.
        $this->get("/i/{$this->guest->token}/benediction")->assertOk()->assertHeader('Content-Type', 'audio/webm');
    }

    public function test_une_nouvelle_benediction_remplace_la_precedente(): void
    {
        Storage::fake('local');
        Notification::fake();

        $this->post("/i/{$this->guest->token}/benediction", ['audio' => $this->recording(), 'duration' => 30]);
        $first = $this->guest->voiceBlessing;

        $this->postJson("/i/{$this->guest->token}/benediction", ['audio' => $this->recording(), 'duration' => 25])
            ->assertOk()
            ->assertJsonPath('redirect', route('invitation.show', $this->guest->token).'#benediction');

        $this->assertSame(1, VoiceBlessing::count());
        Storage::disk('local')->assertMissing($first->path);
        // Les mariés ne sont prévenus qu'une fois.
        Notification::assertSentToTimes($this->wedding->user, BlessingReceived::class, 1);
    }

    public function test_un_fichier_audio_importe_est_refuse(): void
    {
        Storage::fake('local');

        $this->from("/i/{$this->guest->token}")
            ->post("/i/{$this->guest->token}/benediction", ['audio' => $this->importedFile(), 'duration' => 20])
            ->assertSessionHasErrors(['audio' => 'Enregistrez votre message avec le bouton micro de l\'invitation.']);

        $this->assertSame(0, VoiceBlessing::count());
    }

    public function test_un_message_de_plus_d_une_minute_ou_sans_duree_est_refuse(): void
    {
        Storage::fake('local');

        $this->from("/i/{$this->guest->token}")
            ->post("/i/{$this->guest->token}/benediction", ['audio' => $this->recording(), 'duration' => 75])
            ->assertSessionHasErrors(['duration' => 'Votre message ne doit pas dépasser une minute.']);

        $this->from("/i/{$this->guest->token}")
            ->post("/i/{$this->guest->token}/benediction", ['audio' => $this->recording()])
            ->assertSessionHasErrors(['duration' => 'Enregistrez votre message avec le bouton micro de l\'invitation.']);

        $this->assertSame(0, VoiceBlessing::count());
    }

    public function test_les_maries_ecoutent_marquent_et_suppriment_leurs_benedictions(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('benedictions/1/voix.webm', 'son');
        $blessing = VoiceBlessing::factory()->for($this->wedding)->create(['guest_id' => $this->guest->id, 'path' => 'benedictions/1/voix.webm']);

        $this->actingAsTeamOf($this->wedding)->get('/mon-mariage/benedictions')->assertOk()->assertSee('Tante Afi');
        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/benedictions/{$blessing->id}/audio")->assertOk();

        $this->actingAsTeamOf($this->wedding)->patch("/mon-mariage/benedictions/{$blessing->id}")->assertRedirect();
        $this->assertTrue($blessing->fresh()->is_favorite);

        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/benedictions/{$blessing->id}")->assertRedirect();
        $this->assertModelMissing($blessing);
        Storage::disk('local')->assertMissing('benedictions/1/voix.webm');
    }

    public function test_un_couple_n_ecoute_pas_les_benedictions_d_un_autre_mariage(): void
    {
        $foreign = VoiceBlessing::factory()->create();

        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/benedictions/{$foreign->id}/audio")->assertNotFound();
        $this->actingAsTeamOf($this->wedding)->delete("/mon-mariage/benedictions/{$foreign->id}")->assertNotFound();
        $this->assertModelExists($foreign);
    }

    public function test_le_couple_active_ou_desactive_l_option(): void
    {
        $this->actingAsTeamOf($this->wedding)->put('/mon-mariage/benedictions/activation', ['enabled' => 0])->assertRedirect();
        $this->assertFalse($this->wedding->fresh()->voice_blessings_enabled);

        $this->actingAsTeamOf($this->wedding)->put('/mon-mariage/benedictions/activation', ['enabled' => 1])->assertRedirect();
        $this->assertTrue($this->wedding->fresh()->voice_blessings_enabled);
    }
}
