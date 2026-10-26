<?php

namespace Tests\Feature;

use App\Enums\QuizPhase;
use App\Models\Guest;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class QuizGameTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create(['quiz_enabled' => true, 'groom_name' => 'Kossi', 'bride_name' => 'Ella']);
    }

    private function question(array $attributes = []): QuizQuestion
    {
        return QuizQuestion::factory()->for($this->wedding)->create($attributes);
    }

    /** « Suivant » sur l'écran de la salle, depuis l'étape qu'il affiche. */
    private function next(): TestResponse
    {
        $this->wedding->refresh();

        return $this->postJson("/jeu/{$this->wedding->quiz_key}/suivant", [
            'phase' => $this->wedding->quiz_phase->value,
            'question_id' => $this->wedding->quiz_question_id,
        ]);
    }

    private function answer(Guest $guest, QuizQuestion $question, int $choice): TestResponse
    {
        return $this->postJson("/i/{$guest->token}/jeu", ['question_id' => $question->id, 'choice' => $choice]);
    }

    /* ---------------- Questions préparées par le couple ---------------- */

    public function test_le_couple_ajoute_une_question_et_les_cases_vides_sont_ignorees(): void
    {
        $this->actingAs($this->wedding->user)->post('/mon-mariage/jeu/questions', [
            'question' => 'Qui a fait le premier pas ?',
            'choices' => ['Kossi', '', 'Ella', ''],
            'correct_choice' => 2,
        ])->assertRedirect();

        $question = $this->wedding->quizQuestions()->sole();
        $this->assertSame(['Kossi', 'Ella'], $question->choices);
        // La bonne réponse suit sa case : « Ella » est désormais la 2e réponse.
        $this->assertSame(1, $question->correct_choice);
    }

    public function test_une_question_doit_avoir_deux_reponses_dont_la_bonne(): void
    {
        $couple = $this->wedding->user;

        $this->actingAs($couple)->post('/mon-mariage/jeu/questions', ['question' => 'Où ?', 'choices' => ['Lomé', '', '', ''], 'correct_choice' => 0])
            ->assertSessionHasErrors(['choices' => 'Proposez au moins deux réponses.']);

        $this->actingAs($couple)->post('/mon-mariage/jeu/questions', ['question' => 'Où ?', 'choices' => ['Lomé', 'Kara', '', ''], 'correct_choice' => 3])
            ->assertSessionHasErrors(['correct_choice' => 'La bonne réponse doit être une des réponses remplies.']);

        $this->assertSame(0, QuizQuestion::count());
    }

    public function test_un_couple_ne_modifie_pas_les_questions_d_un_autre_mariage(): void
    {
        $foreign = QuizQuestion::factory()->create();

        $this->actingAs($this->wedding->user)
            ->put("/mon-mariage/jeu/questions/{$foreign->id}", ['question' => 'Piraté', 'choices' => ['a', 'b', '', ''], 'correct_choice' => 0])
            ->assertNotFound();
        $this->actingAs($this->wedding->user)->delete("/mon-mariage/jeu/questions/{$foreign->id}")->assertNotFound();

        $this->assertSame('Où se sont-ils rencontrés ?', $foreign->fresh()->question);
    }

    public function test_les_questions_changent_d_ordre(): void
    {
        $first = $this->question(['position' => 1, 'question' => 'Première']);
        $second = $this->question(['position' => 2, 'question' => 'Deuxième']);

        $this->actingAs($this->wedding->user)->patch("/mon-mariage/jeu/questions/{$second->id}/ordre", ['direction' => 'up'])->assertRedirect();

        $this->assertSame(['Deuxième', 'Première'], $this->wedding->quizQuestions()->pluck('question')->all());
    }

    /* ---------------- Activation ---------------- */

    public function test_jeu_desactive_ecran_et_reponses_introuvables(): void
    {
        $guest = Guest::factory()->for($this->wedding)->create();
        $this->wedding->update(['quiz_enabled' => false]);

        $this->get("/jeu/{$this->wedding->quiz_key}")->assertNotFound();
        $this->getJson("/i/{$guest->token}/jeu")->assertNotFound();
    }

    public function test_la_rubrique_n_apparait_sur_l_invitation_que_le_jour_j(): void
    {
        $this->question();
        $guest = Guest::factory()->for($this->wedding)->create();

        $this->travelTo($this->wedding->wedding_date->copy()->subDays(3));
        $this->get("/i/{$guest->token}")->assertOk()->assertDontSee('id="jeu"', false);

        $this->travelTo($this->wedding->wedding_date->copy()->setTime(15, 0));
        $this->get("/i/{$guest->token}")->assertOk()->assertSee('id="jeu"', false);
    }

    /* ---------------- Une partie ---------------- */

    public function test_une_partie_complete_avec_points_et_classement(): void
    {
        $this->freezeSecond();
        $question = $this->question(['correct_choice' => 1]);
        $fast = Guest::factory()->for($this->wedding)->create(['display_name' => 'Afi', 'table_name' => 'Baobab']);
        $slow = Guest::factory()->for($this->wedding)->create(['display_name' => 'Kodjo', 'table_name' => 'Iroko']);
        $wrong = Guest::factory()->for($this->wedding)->create(['display_name' => 'Yao', 'table_name' => 'Iroko']);

        $this->get("/jeu/{$this->wedding->quiz_key}")->assertOk()->assertSee('Le jeu des mariés');

        // Accueil → question : le chrono démarre.
        $this->next()->assertOk()->assertJsonPath('phase', 'question')->assertJsonPath('question.correct', null);

        $this->answer($fast, $question, 1)->assertOk()->assertJsonPath('accepted', true);
        // Une seule réponse par question : la première compte.
        $this->answer($fast, $question, 0)->assertJsonPath('accepted', false)->assertJsonPath('my_choice', 1);
        $this->answer($wrong, $question, 0)->assertJsonPath('accepted', true);
        $this->travel(10)->seconds();
        $this->answer($slow, $question, 1)->assertJsonPath('accepted', true);

        // Plus on répond vite, plus on gagne : 1000 tout de suite, 750 à mi-chrono, 0 si faux.
        $this->assertSame(1000, QuizAnswer::where('guest_id', $fast->id)->value('points'));
        $this->assertSame(750, QuizAnswer::where('guest_id', $slow->id)->value('points'));
        $this->assertSame(0, QuizAnswer::where('guest_id', $wrong->id)->value('points'));

        // Révélation : la bonne réponse et la répartition des votes.
        $this->next()->assertJsonPath('phase', 'reponse')->assertJsonPath('question.correct', 1)->assertJsonPath('distribution', [1, 2, 0, 0]);
        $this->getJson("/i/{$wrong->token}/jeu")->assertJsonPath('my_correct', false);

        // Classement : joueurs, puis tables à la moyenne (Iroko : (750 + 0) / 2).
        $this->next()
            ->assertJsonPath('phase', 'classement')
            ->assertJsonPath('leaderboard.players.0.name', 'Afi')
            ->assertJsonPath('leaderboard.tables.0', ['name' => 'Baobab', 'points' => 1000, 'players' => 1])
            ->assertJsonPath('leaderboard.tables.1.points', 375)
            ->assertJsonPath('has_next', false);
        $this->getJson("/i/{$slow->token}/jeu")->assertJsonPath('my_rank', 2)->assertJsonPath('my_points', 750);

        // Plus de question : la partie se termine.
        $this->next()->assertJsonPath('phase', 'fin');
    }

    public function test_une_reponse_apres_le_chrono_est_refusee(): void
    {
        $this->freezeSecond();
        $question = $this->question();
        $guest = Guest::factory()->for($this->wedding)->create();
        $this->next();

        $this->travel(25)->seconds();

        $this->answer($guest, $question, 1)->assertOk()->assertJsonPath('accepted', false);
        $this->assertSame(0, QuizAnswer::count());
    }

    public function test_une_reponse_hors_question_en_cours_est_refusee(): void
    {
        $question = $this->question();
        $guest = Guest::factory()->for($this->wedding)->create();

        // Partie pas encore lancée.
        $this->answer($guest, $question, 1)->assertJsonPath('accepted', false);
        $this->assertSame(0, QuizAnswer::count());
    }

    public function test_un_double_suivant_ne_saute_pas_d_etape(): void
    {
        $this->question();
        $this->question();
        $stale = ['phase' => 'accueil', 'question_id' => null];

        $this->postJson("/jeu/{$this->wedding->quiz_key}/suivant", $stale)->assertJsonPath('phase', 'question');
        // Deuxième écran resté sur l'accueil : rien ne bouge.
        $this->postJson("/jeu/{$this->wedding->quiz_key}/suivant", $stale)->assertJsonPath('phase', 'question')->assertJsonPath('question.number', 1);
    }

    public function test_la_remise_a_zero_efface_les_reponses(): void
    {
        $question = $this->question();
        $guest = Guest::factory()->for($this->wedding)->create();
        $this->next();
        $this->answer($guest, $question, 1);

        $this->actingAs($this->wedding->user)->post('/mon-mariage/jeu/remise-a-zero')->assertRedirect();

        $this->wedding->refresh();
        $this->assertSame(QuizPhase::Accueil, $this->wedding->quiz_phase);
        $this->assertNull($this->wedding->quiz_question_id);
        $this->assertSame(0, QuizAnswer::count());
    }
}
