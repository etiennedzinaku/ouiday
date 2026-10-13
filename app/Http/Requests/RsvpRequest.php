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
            'companion_names' => ['nullable', 'array', 'max:'.max(1, $guest->max_companions)],
            'companion_names.*' => ['nullable', 'string', 'max:80'],
            // Événements auxquels l'invité viendra (absent = tous).
            'events' => ['nullable', 'array'],
            'events.*' => ['integer'],
            'message_to_couple' => ['nullable', 'string', 'max:500'],
            'message_is_public' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'rsvp_status.required' => __('Merci d\'indiquer si vous serez présent(e).'),
            'companions_count.max' => __('Votre invitation est valable pour :max accompagnant(s) au maximum.'),
            'companion_names.*.max' => __('Un prénom ne doit pas dépasser 80 caractères.'),
            'message_to_couple.max' => __('Votre message ne doit pas dépasser 500 caractères.'),
        ];
    }
}
