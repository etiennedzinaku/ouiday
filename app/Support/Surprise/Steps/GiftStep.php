<?php

namespace App\Support\Surprise\Steps;

use App\Models\SurpriseCard;

/** Cadeau : une boîte à secouer qui libère un ticket « Bon pour : ... ». */
class GiftStep extends BaseStep
{
    public function key(): string
    {
        return 'gift';
    }

    public function label(): string
    {
        return 'Cadeau';
    }

    public function question(): string
    {
        return 'Un cadeau à offrir ?';
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Écris ce que tu offres, ou passe cette étape.',
            'title.max' => 'Fais plus court : 80 caractères au plus.',
        ];
    }

    public function summary(SurpriseCard $card): ?string
    {
        $title = $this->data($card)['title'] ?? null;

        return $title ? 'Bon pour : '.$title : null;
    }
}
