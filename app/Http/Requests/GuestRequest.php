<?php

namespace App\Http\Requests;

use App\Support\CurrentWedding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ajout / modification d'un invité par le couple.
 */
class GuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CurrentWedding::for($this) !== null;
    }

    protected function prepareForValidation(): void
    {
        // Nom affiché par défaut : le nom complet.
        if (blank($this->input('display_name')) && filled($this->input('full_name'))) {
            $this->merge(['display_name' => $this->input('full_name')]);
        }
    }

    public function rules(): array
    {
        $weddingId = CurrentWedding::for($this)->id;

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'display_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
            'max_companions' => ['required', 'integer', 'min:0', 'max:20'],
            'table_name' => ['nullable', 'string', 'max:60'],
            'locale' => ['nullable', Rule::in(['fr', 'en'])],
            'events' => ['array'],
            // Uniquement des événements de CE mariage.
            'events.*' => ['integer', Rule::exists('events', 'id')->where('wedding_id', $weddingId)],
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'nom complet',
            'display_name' => 'nom affiché',
            'phone' => 'téléphone',
            'max_companions' => 'nombre d\'accompagnants',
            'table_name' => 'table',
            'events' => 'événements',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Le numéro de téléphone n\'est pas valide (ex : 90 12 34 56 ou +228 90 12 34 56).',
        ];
    }
}
