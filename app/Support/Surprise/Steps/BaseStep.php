<?php

namespace App\Support\Surprise\Steps;

use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use Closure;

/**
 * Comportement commun des modules : facultatifs, proposés pour toutes les
 * occasions, données rangées dans content[clé].
 */
abstract class BaseStep implements SurpriseStep
{
    public function occasions(): array
    {
        return Occasion::cases();
    }

    public function isOptional(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function messages(): array
    {
        return [];
    }

    public function builderView(): string
    {
        return 'surprise.builder.steps.'.$this->key();
    }

    public function isFilled(SurpriseCard $card): bool
    {
        return ! empty($card->content[$this->key()] ?? null);
    }

    public function publicPayload(SurpriseCard $card, Closure $mediaUrl): array
    {
        return $this->data($card);
    }

    /** Données de ce module enregistrées sur la carte. */
    protected function data(SurpriseCard $card): array
    {
        return $card->content[$this->key()] ?? [];
    }
}
