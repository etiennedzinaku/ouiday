<?php

namespace Tests\Feature;

use App\Enums\Surprise\MediaKind;
use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Models\SurprisePromoCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Création d'une carte surprise en conversation : brouillon créé au choix
 * du thème, chaque réponse enregistrée, modules facultatifs, photos et
 * vocal sur le disque privé.
 */
class SurpriseBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function draft(array $attributes = []): SurpriseCard
    {
        return SurpriseCard::factory()->create(['recipient_name' => null, 'age' => null, 'opens_at' => null, ...$attributes]);
    }

    private function answer(SurpriseCard $card, string $step, array $data = [], bool $skip = false)
    {
        return $this->patchJson(route('surprise.builder.update', $card->owner_token), ['step' => $step, 'data' => $data, 'skip' => $skip]);
    }

    public function test_choisir_l_occasion_et_le_theme_cree_un_brouillon_et_ouvre_la_conversation(): void
    {
        $response = $this->post(route('surprise.store'), ['occasion' => 'birthday', 'theme' => 'ciel-de-lome']);

        $card = SurpriseCard::sole();
        $response->assertRedirect(route('surprise.builder.edit', $card->owner_token));
        $this->assertSame(Occasion::Birthday, $card->occasion);
        $this->assertNull($card->promo_code_id);

        $this->get(route('surprise.builder.edit', $card->owner_token))
            ->assertOk()
            ->assertSee('noindex', false)
            ->assertSee('Pour qui est cette carte ?');
    }

    public function test_un_theme_inconnu_est_refuse(): void
    {
        $this->post(route('surprise.store'), ['occasion' => 'birthday', 'theme' => 'inconnu'])->assertSessionHasErrors('theme');
        $this->assertSame(0, SurpriseCard::count());
    }

    public function test_le_code_promo_garde_depuis_le_lien_est_applique_au_brouillon(): void
    {
        $code = SurprisePromoCode::factory()->house('KOFI47')->create();

        $this->withCookie('ouiday_surprise_code', 'KOFI47')
            ->post(route('surprise.store'), ['occasion' => 'birthday', 'theme' => 'ciel-de-lome']);

        $this->assertSame($code->id, SurpriseCard::sole()->promo_code_id);
    }

    public function test_une_carte_de_nouvel_an_s_ouvre_au_prochain_minuit_du_destinataire(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');
        $this->post(route('surprise.store'), ['occasion' => 'new_year', 'theme' => 'ciel-de-lome']);
        $card = SurpriseCard::sole();

        $this->assertSame('2027-01-01 00:00:00', $card->opens_at->format('Y-m-d H:i:s'));

        $this->answer($card, 'timezone', ['timezone' => 'America/Toronto'])->assertOk();
        $this->assertSame('2027-01-01 05:00:00', $card->fresh()->opens_at->format('Y-m-d H:i:s'));
    }

    public function test_chaque_reponse_de_base_est_enregistree_sur_le_brouillon(): void
    {
        Carbon::setTestNow('2027-03-01 10:00:00');
        $card = $this->draft();

        $this->answer($card, 'recipient', ['name' => 'Afi'])->assertOk()->assertJsonPath('state.recipient.name', 'Afi');
        $this->answer($card, 'age', ['age' => 25])->assertOk();
        $this->answer($card, 'timezone', ['timezone' => 'Europe/Paris'])->assertOk();
        $this->answer($card, 'opening', ['date' => '2027-03-14', 'time' => '00:00'])->assertOk();
        $this->answer($card, 'sender', ['name' => 'Kofi'])->assertOk();

        $card->refresh();
        $this->assertSame('Afi', $card->recipient_name);
        $this->assertSame(25, $card->age);
        $this->assertSame('Kofi', $card->sender_name);
        // Minuit à Paris (heure d'hiver) = 23 h la veille à Lomé.
        $this->assertSame('2027-03-13 23:00:00', $card->opens_at->format('Y-m-d H:i:s'));
    }

    public function test_changer_de_pays_garde_l_heure_locale_choisie(): void
    {
        Carbon::setTestNow('2027-03-01 10:00:00');
        $card = $this->draft();
        $this->answer($card, 'opening', ['date' => '2027-07-14', 'time' => '00:00']);

        $this->answer($card, 'timezone', ['timezone' => 'America/Toronto'])->assertOk();

        $this->assertSame('2027-07-14 00:00', $card->fresh()->localOpeningTime()->format('Y-m-d H:i'));
    }

    public function test_les_reponses_invalides_sont_refusees_avec_un_message_clair(): void
    {
        Carbon::setTestNow('2027-03-01 10:00:00');
        $card = $this->draft();

        $this->answer($card, 'recipient', ['name' => ''])->assertJsonValidationErrors(['name' => 'Écris son prénom.']);
        $this->answer($card, 'age', ['age' => 0])->assertJsonValidationErrors('age');
        $this->answer($card, 'timezone', ['timezone' => 'Asia/Tokyo'])->assertJsonValidationErrors('timezone');
        $this->answer($card, 'opening', ['date' => '2027-02-28', 'time' => '00:00'])->assertJsonValidationErrors(['date' => 'Choisis un moment à venir, dans l\'année qui vient.']);
        $this->answer($card, 'opening', ['date' => '2028-06-01', 'time' => '00:00'])->assertJsonValidationErrors('date');
        $this->answer($card, 'inconnu')->assertJsonValidationErrors('step');
    }

    public function test_un_message_tape_ou_ecrit_au_doigt_est_enregistre(): void
    {
        $card = $this->draft();

        $this->answer($card, 'message', ['mode' => 'typed', 'text' => 'Joyeux anniversaire !'])->assertOk();
        $this->assertSame(['mode' => 'typed', 'text' => 'Joyeux anniversaire !'], $card->fresh()->content['message']);

        $strokes = [[[10, 20, 0], [30, 40, 16]], [[500, 500, 0]]];
        $this->answer($card, 'message', ['mode' => 'drawn', 'ratio' => 1.4, 'strokes' => $strokes])->assertOk();
        $this->assertSame($strokes, $card->fresh()->content['message']['strokes']);
    }

    public function test_un_trace_mal_forme_est_refuse(): void
    {
        $card = $this->draft();

        $this->answer($card, 'message', ['mode' => 'drawn', 'ratio' => 1, 'strokes' => [[[10, 2000, 0]]]])
            ->assertJsonValidationErrors(['strokes' => 'Le dessin est illisible, recommence-le.']);
        $this->answer($card, 'message', ['mode' => 'typed', 'text' => ''])
            ->assertJsonValidationErrors(['text' => 'Écris ton message, ou passe cette étape.']);
    }

    public function test_le_quiz_demande_trois_questions_avec_trois_reponses_differentes(): void
    {
        $card = $this->draft();
        $question = fn (string $text) => ['question' => $text, 'answers' => ['Lomé', 'Kara', 'Accra']];

        $this->answer($card, 'quiz', ['questions' => [$question('Où ?'), $question('Quand ?')]])->assertJsonValidationErrors('questions');
        $this->answer($card, 'quiz', ['questions' => [$question('Où ?'), $question('Quand ?'), ['question' => 'Qui ?', 'answers' => ['Afi', 'afi', 'Kofi']]]])
            ->assertJsonValidationErrors(['questions.2.answers' => 'Les trois réponses d\'une question doivent être différentes.']);

        $this->answer($card, 'quiz', ['questions' => [$question('Où ?'), $question('Quand ?'), $question('Qui ?')]])->assertOk()
            ->assertJsonPath('state.summaries.quiz', '3 questions');
    }

    public function test_passer_une_etape_la_note_et_la_remplir_ensuite_l_enleve(): void
    {
        $card = $this->draft();

        $this->answer($card, 'gift', skip: true)->assertOk()->assertJsonPath('state.skipped', ['gift']);

        $this->answer($card, 'gift', ['title' => 'une soirée ciné samedi 20h'])->assertOk()
            ->assertJsonPath('state.skipped', [])
            ->assertJsonPath('state.summaries.gift', 'Bon pour : une soirée ciné samedi 20h');
    }

    public function test_les_photos_sont_gardees_sur_le_disque_prive_six_au_plus(): void
    {
        Storage::fake(SurpriseCardMedia::DISK);
        $card = $this->draft();
        $upload = fn () => $this->postJson(route('surprise.builder.media.store', $card->owner_token), [
            'kind' => 'photo',
            'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
        ]);

        $first = $upload()->assertOk()->json('media');
        $media = SurpriseCardMedia::findOrFail($first['id']);
        Storage::disk(SurpriseCardMedia::DISK)->assertExists($media->path);
        $this->get($first['url'])->assertOk();

        foreach (range(2, 6) as $ignored) {
            $upload()->assertOk();
        }
        $upload()->assertJsonValidationErrors('file');
        $this->assertSame(6, $card->media()->count());
    }

    public function test_un_nouveau_vocal_remplace_le_precedent(): void
    {
        Storage::fake(SurpriseCardMedia::DISK);
        $card = $this->draft();
        $record = fn () => $this->postJson(route('surprise.builder.media.store', $card->owner_token), [
            'kind' => 'voice',
            'file' => UploadedFile::fake()->create('vocal.webm', 40, 'audio/webm'),
            'duration' => 12,
        ]);

        $old = SurpriseCardMedia::findOrFail($record()->assertOk()->json('media.id'));
        $record()->assertOk();

        $this->assertModelMissing($old);
        Storage::disk(SurpriseCardMedia::DISK)->assertMissing($old->path);
        $this->assertSame(1, $card->media()->where('kind', MediaKind::Voice)->count());
    }

    public function test_une_photo_d_une_autre_carte_est_introuvable(): void
    {
        $card = $this->draft();
        $other = SurpriseCardMedia::factory()->create();

        $this->get(route('surprise.builder.media.show', [$card->owner_token, $other]))->assertNotFound();
        $this->deleteJson(route('surprise.builder.media.show', [$card->owner_token, $other]))->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_une_carte_deja_ouverte_ne_se_modifie_plus(): void
    {
        $card = SurpriseCard::factory()->opened()->create();

        $this->get(route('surprise.builder.edit', $card->owner_token))->assertForbidden();
        $this->answer($card, 'recipient', ['name' => 'Autre'])->assertForbidden();
    }

    public function test_un_lien_de_brouillon_inconnu_n_existe_pas(): void
    {
        $this->get('/surprise/creer/'.str_repeat('a', 32))->assertNotFound();
    }
}
