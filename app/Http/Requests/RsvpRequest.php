<?php

namespace App\Http\Requests;

use App\Enums\RsvpStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Réponse d'un invité au formulaire « Serez-vous des nôtres ? ».
 * L'invité est identifié par le jeton de l'URL, pas par un compte.
 */
class RsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $guest = $this->route('guest');

        return [
            'rsvp_status' => ['required', Rule::in([RsvpStatus::Confirme->value, RsvpStatus::Decline->value])],
            'companions_count' => ['nullable', 'integer', 'min:0', 'max:'.$guest->max_companions],
            'message_to_couple' => ['nullable', 'string', 'max:500'],
            'message_is_public' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'rsvp_status.required' => 'Merci d\'indiquer si vous serez présent(e).',
            'companions_count.max' => 'Votre invitation est valable pour :max accompagnant(s) au maximum.',
            'message_to_couple.max' => 'Votre message ne doit pas dépasser 500 caractères.',
        ];
    }
}
