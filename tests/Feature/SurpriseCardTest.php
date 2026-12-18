<?php

namespace Tests\Feature;

use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * La carte du destinataire : fermée jusqu'à l'heure (rien du contenu dans
 * la page), puis complète ; ses gestes sont notés. L'aperçu de
 * l'expéditeur montre tout, avec le filigrane, sans rien noter.
 */
class SurpriseCardTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('/<script type="application\/json" id="card-data">(.*?)<\/script>/s', $html, $match);

        return json_decode($match[1], true);
    }

    private function cardWithMessage(array $attributes = []): SurpriseCard
    {
        return SurpriseCard::factory()->active()->create([
            'recipient_name' => 'Afi',
            'sender_name' => 'Kofi',
            'opens_at' => '2027-03-14 00:00:00',
            'content' => ['message' => ['mode' => 'typed', 'text' => 'Mon message secret']],
            ...$attributes,
        ]);
    }

    public function test_avant_l_heure_la_carte_ne_contient_que_le_compte_a_rebours(): void
    {
        Carbon::setTestNow('2027-03-13 22:00:00');
        $card = $this->cardWithMessage();

        $this->get("/s/{$card->gift_token}")->assertOk()->assertDontSee('Mon message secret');
        $payload = $this->payload("/s/{$card->gift_token}");

        $this->assertTrue($payload['locked']);
        $this->assertSame([['key' => 'lock', 'data' => []]], $payload['steps']);
        $this->assertSame(['day' => '14/03', 'time' => 'minuit', 'year' => null], $payload['opening']);
    }

    public function test_a_l_heure_la_carte_enchaine_les_modules_du_theme(): void
    {
        Carbon::setTestNow('2027-03-14 00:00:00');
        $card = $this->cardWithMessage(['skipped_steps' => ['gift'], 'content' => [
            'message' => ['mode' => 'typed', 'text' => 'Mon message secret'],
            'gift' => ['title' => 'un resto'],
        ]]);

        $payload = $this->payload("/s/{$card->gift_token}");

        $this->assertFalse($payload['locked']);
        $this->assertSame(['lock', 'sky-name', 'candles', 'message', 'reply', 'outro'], array_column($payload['steps'], 'key'));
        $this->assertSame('Mon message secret', $payload['steps'][3]['data']['text']);
    }

    public function test_une_carte_de_nouvel_an_a_ses_feux_d_artifice_et_pas_de_bougies(): void
    {
        Carbon::setTestNow('2027-01-01 00:00:01');
        $card = SurpriseCard::factory()->active()->create(['occasion' => Occasion::NewYear, 'age' => null, 'opens_at' => '2027-01-01 00:00:00']);

        $payload = $this->payload("/s/{$card->gift_token}");

        $this->assertSame(['lock', 'sky-name', 'new-year', 'reply', 'outro'], array_column($payload['steps'], 'key'));
        $this->assertSame(2027, $payload['opening']['year']);
    }

    public function test_un_lien_cadeau_ne_marche_pas_avant_la_validation_du_paiement(): void
    {
        $card = SurpriseCard::factory()->create(['gift_token' => str_repeat('b', 32)]);

        $this->get('/s/'.str_repeat('b', 32))->assertNotFound();
        $this->get('/s/'.str_repeat('c', 32))->assertNotFound();
        $this->assertNull($card->fresh()->opened_at);
    }

    public function test_l_ouverture_et_les_bougies_sont_notees_une_seule_fois(): void
    {
        Carbon::setTestNow('2027-03-14 08:00:00');
        $card = $this->cardWithMessage();
        $event = fn (array $data) => $this->postJson("/s/{$card->gift_token}/evenements", $data);

        $event(['event' => 'opened'])->assertNoContent();
        $event(['event' => 'candles', 'method' => 'blow'])->assertNoContent();

        Carbon::setTestNow('2027-03-14 09:00:00');
        $event(['event' => 'opened'])->assertNoContent();
        $event(['event' => 'candles', 'method' => 'tap'])->assertNoContent();
        $event(['event' => 'nimporte'])->assertJsonValidationErrors('event');

        $card->refresh();
        $this->assertSame('2027-03-14 08:00:00', $card->opened_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-03-14 08:00:00', $card->candles_blown_at->format('Y-m-d H:i:s'));
        $this->assertSame('blow', $card->candles_method);
    }

    public function test_rien_n_est_note_ni_montre_avant_l_heure(): void
    {
        Carbon::setTestNow('2027-03-13 22:00:00');
        Storage::fake(SurpriseCardMedia::DISK);
        $card = $this->cardWithMessage();
        $photo = SurpriseCardMedia::factory()->for($card, 'card')->create();
        Storage::disk(SurpriseCardMedia::DISK)->put($photo->path, 'x');

        $this->postJson("/s/{$card->gift_token}/evenements", ['event' => 'opened'])->assertNotFound();
        $this->get("/s/{$card->gift_token}/medias/{$photo->id}")->assertNotFound();
        $this->assertNull($card->fresh()->opened_at);

        Carbon::setTestNow('2027-03-14 00:00:00');
        $this->get("/s/{$card->gift_token}/medias/{$photo->id}")->assertOk();
    }

    public function test_l_apercu_montre_toute_la_carte_avec_le_filigrane_sans_lien_d_evenements(): void
    {
        Carbon::setTestNow('2027-03-01 10:00:00');
        $card = SurpriseCard::factory()->create(['recipient_name' => 'Afi', 'opens_at' => '2027-03-14 00:00:00', 'content' => ['message' => ['mode' => 'typed', 'text' => 'Mon message secret']]]);

        $payload = $this->payload(route('surprise.builder.preview', $card->owner_token));

        $this->assertTrue($payload['preview']);
        $this->assertFalse($payload['locked']);
        $this->assertContains('message', array_column($payload['steps'], 'key'));
        $this->assertArrayNotHasKey('event', $payload['urls']);
        $this->assertNull($card->fresh()->opened_at);
    }
}
