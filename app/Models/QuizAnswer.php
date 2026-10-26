<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réponse d'un invité à une question du jeu, avec les points gagnés.
 */
#[Fillable(['quiz_question_id', 'guest_id', 'choice', 'is_correct', 'points'])]
class QuizAnswer extends Model
{
    protected function casts(): array
    {
        return [
            'choice' => 'integer',
            'is_correct' => 'boolean',
            'points' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class)->withTrashed();
    }
}
