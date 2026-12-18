<?php

namespace App\Support\Surprise\Steps;

use App\Models\SurpriseCard;
use Closure;
use Illuminate\Support\Str;

/**
 * Message tapé, ou écrit au doigt puis rejoué trait par trait sur la carte.
 *
 * Un tracé est une liste de traits ; un trait est une liste de points
 * [x, y, t] : x et y de 0 à 1000 (proportion de la zone de dessin), t en
 * millisecondes depuis le début du trait.
 */
class MessageStep extends BaseStep
{
    public const MAX_TEXT = 600;

    public const MAX_POINTS = 8000;

    public function key(): string
    {
        return 'message';
    }

    public function label(): string
    {
        return 'Message';
    }

    public function question(): string
    {
        return 'Un mot pour :name ?';
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:typed,drawn'],
            'text' => ['exclude_unless:mode,typed', 'required', 'string', 'max:'.self::MAX_TEXT],
            'ratio' => ['exclude_unless:mode,drawn', 'required', 'numeric', 'between:0.3,3'],
            'strokes' => ['exclude_unless:mode,drawn', 'required', 'array', 'min:1', $this->validStrokes(...)],
        ];
    }

    public function messages(): array
    {
        return [
            'mode.*' => 'Choisis : taper ton message ou l\'écrire au doigt.',
            'text.required' => 'Écris ton message, ou passe cette étape.',
            'text.max' => 'Ton message ne doit pas dépasser '.self::MAX_TEXT.' caractères.',
            'strokes.required' => 'Écris ton message au doigt, ou passe cette étape.',
            'strokes.min' => 'Écris ton message au doigt, ou passe cette étape.',
            'ratio.*' => 'Le dessin est illisible, recommence-le.',
        ];
    }

    public function summary(SurpriseCard $card): ?string
    {
        $data = $this->data($card);

        return match ($data['mode'] ?? null) {
            'typed' => '« '.Str::limit($data['text'], 40).' »',
            'drawn' => 'Écrit à la main',
            default => null,
        };
    }

    /** Vérifie la forme du tracé sans une règle par point (des milliers de points). */
    private function validStrokes(string $attribute, mixed $strokes, Closure $fail): void
    {
        $points = 0;

        foreach ($strokes as $stroke) {
            if (! is_array($stroke) || $stroke === []) {
                $fail('Le dessin est illisible, recommence-le.');

                return;
            }

            foreach ($stroke as $point) {
                $isPoint = is_array($point) && count($point) === 3
                    && is_int($point[0]) && $point[0] >= 0 && $point[0] <= 1000
                    && is_int($point[1]) && $point[1] >= 0 && $point[1] <= 1000
                    && is_int($point[2]) && $point[2] >= 0;

                if (! $isPoint || ++$points > self::MAX_POINTS) {
                    $fail($isPoint ? 'Ton dessin est trop long, fais plus court.' : 'Le dessin est illisible, recommence-le.');

                    return;
                }
            }
        }
    }
}
