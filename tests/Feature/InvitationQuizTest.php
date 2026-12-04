<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Quiz « Connaissez-vous les mariés ? » en bas de l'invitation : les invités
 * répondent sans voir les bonnes réponses, seul le couple voit les résultats.
 */
class InvitationQuizTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    private QuizQuestion $meeting;

    private QuizQuestion $firstStep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create([
            'groom_name' => 'Magloire', 'bride_name' => 'Daniella',
            'wedding_date' => now()->addMonth(), 'quiz_enabled' => true, 'quiz_mode' => 'invitation',
        ]);
        $this->meeting = QuizQuestion::factory()->for($this->wedding)->create([
            'position' => 1, 'question' => 'Où se sont-ils rencontrés ?', 'choices' => ['À la salle', 'Au marché', 'À l\'école'], 'correct_choice' => 0,
        ]);
        $this->firstStep = QuizQuestion::factory()->for($this->wedding)->create([
            'position' => 2, 'question' => 'Qui a fait le premier pas ?', 'choices' => ['Magloire', 'Daniella'], 'correct_choice' => 1,
        ]);
    }

    private function guest(string $name = 'Tante Yawa'): Guest
    {
        return Guest::factory()->for($this->wedding)->create(['display_name' => $name]);
    }

    private function play(Guest $guest, int $meeting, int $firstStep): TestResponse
    {
        return $this->post("/i/{$guest->token}/quiz", ['answers' => [$this->meeting->id => $meeting, $this->firstStep->id => $firstStep]]);
    }

    public function test_le_quiz_est_en_bas_de_l_invitation_avant_le_mariage(): void
    {
        $guest = $this->guest();

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee('id="connaissez-vous"', false)
            ->assertSeeInOrder(['Où se sont-ils rencontrés ?', 'Qui a fait le premier pas ?', 'Avec tout notre amour'])
            // Le jeu du grand écran n'est pas proposé en même temps.
            ->assertDontSee('id="jeu"', false);
    }

    public function test_un_encart_donne_envie_de_jouer_jusqu_a_ce_que_l_invite_ait_joue(): void
    {
        $guest = $this->guest();

        $this->get("/i/{$guest->token}")->assertSee('class="quiz-teaser"', false);

        $this->play($guest, 0, 1);
        $this->get("/i/{$guest->token}")->assertDontSee('class="quiz-teaser"', false);
    }

    public function test_pas_de_quiz_sur_l_invitation_en_mode_jour_j_ou_apres_le_mariage(): void
    {
        $guest = $this->guest();

        $this->wedding->update(['quiz_mode' => 'jour_j']);
        $this->get("/i/{$guest->token}")->assertDontSee('id="connaissez-vous"', false);
        $this->play($guest, 0, 1)->assertNotFound();

        $this->wedding->update(['quiz_mode' => 'invitation']);
        $this->travelTo(now()->addMonths(2));
        $this->get("/i/{$guest->token}")->assertDontSee('id="connaissez-vous"', false);
        $this->play($guest, 0, 1)->assertNotFound();
    }

    public function test_l_invite_repond_une_seule_fois_sans_voir_les_bonnes_reponses(): void
    {
        $guest = $this->guest();

        $this->play($guest, 0, 0)->assertRedirect(route('invitation.show', $guest->token).'#connaissez-vous');

        $this->assertSame(1, QuizAnswer::where('guest_id', $guest->id)->where('is_correct', true)->count());

        $this->get("/i/{$guest->token}")
            ->assertSee('Défi relevé ! 🎉')
            ->assertDontSee('Je relève le défi 🎯')
            ->assertDontSee('1 / 2');

        // Une seconde tentative (après avoir comparé avec un autre invité) ne change rien.
        $this->play($guest, 0, 1)->assertRedirect();
        $this->assertSame(1, QuizAnswer::where('guest_id', $guest->id)->where('is_correct', true)->count());
    }

    public function test_il_faut_repondre_a_toutes_les_questions_avec_un_choix_propose(): void
    {
        $guest = $this->guest();

        $this->post("/i/{$guest->token}/quiz", ['answers' => [$this->meeting->id => 0]])
            ->assertSessionHasErrors("answers.{$this->firstStep->id}");

        $this->play($guest, 3, 1)->assertSessionHasErrors("answers.{$this->meeting->id}");

        $this->assertSame(0, QuizAnswer::where('guest_id', $guest->id)->count());
    }

    public function test_le_couple_voit_qui_le_connait_le_mieux(): void
    {
        $this->play($this->guest('Tante Yawa'), 0, 1);
        $this->play($this->guest('Komla'), 2, 1);

        $this->actingAs($this->wedding->user)->get('/mon-mariage/jeu/resultats')
            ->assertOk()
            ->assertSeeInOrder(['Tante Yawa', '2 / 2', 'Komla', '1 / 2'])
            ->assertSee('2 participant(s)');

        // Le couple consulte les résultats, mais ne modifie pas les questions.
        $this->actingAs($this->wedding->user)->get('/mon-mariage/jeu')->assertForbidden();
    }

    public function test_une_bonne_reponse_corrigee_apres_coup_met_les_scores_a_jour(): void
    {
        $this->play($this->guest('Tante Yawa'), 0, 1);
        $this->play($this->guest('Komla'), 2, 1);

        // L'équipe avait mis une réponse provisoire : la vraie est « À l'école ».
        $this->meeting->update(['correct_choice' => 2]);

        $this->actingAs($this->wedding->user)->get('/mon-mariage/jeu/resultats')
            ->assertSeeInOrder(['Komla', '2 / 2', 'Tante Yawa', '1 / 2']);
    }

    public function test_les_resultats_d_un_autre_mariage_restent_prives(): void
    {
        $this->play($this->guest('Tante Yawa'), 0, 1);
        $other = Wedding::factory()->create();

        $this->actingAs($other->user)->get('/mon-mariage/jeu/resultats')
            ->assertOk()
            ->assertDontSee('Tante Yawa');
    }

    public function test_l_equipe_choisit_quand_se_joue_le_jeu(): void
    {
        $this->actingAsTeamOf($this->wedding)->put('/mon-mariage/jeu/mode', ['mode' => 'jour_j'])->assertRedirect();
        $this->assertSame('jour_j', $this->wedding->fresh()->quiz_mode->value);

        $this->actingAsTeamOf($this->wedding)->put('/mon-mariage/jeu/mode', ['mode' => 'nimporte'])->assertSessionHasErrors('mode');

        $this->actingAs($this->wedding->user)->put('/mon-mariage/jeu/mode', ['mode' => 'invitation'])->assertForbidden();
        $this->assertSame('jour_j', $this->wedding->fresh()->quiz_mode->value);
    }

    public function test_le_livre_d_or_est_active_sur_chaque_nouveau_mariage(): void
    {
        $this->assertTrue(Wedding::factory()->create()->fresh()->guestbook_enabled);
    }
}
