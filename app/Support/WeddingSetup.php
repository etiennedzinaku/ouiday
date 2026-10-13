<?php

namespace App\Support;

use App\Enums\WeddingTheme;
use App\Models\Wedding;
use Illuminate\Validation\Rule;

/**
 * Création d'un mariage, commune à l'admin, aux organisateurs et à
 * l'inscription en ligne des couples.
 */
class WeddingSetup
{
    /**
     * Règles de validation des informations de départ.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'groom_name' => ['required', 'string', 'max:100'],
            'bride_name' => ['required', 'string', 'max:100'],
            'groom_family' => ['nullable', 'string', 'max:100'],
            'bride_family' => ['nullable', 'string', 'max:100'],
            'wedding_date' => ['required', 'date', 'after_or_equal:today'],
            'theme' => ['required', Rule::enum(WeddingTheme::class)],
        ];
    }

    /** @return array<string, string> */
    public static function attributeNames(): array
    {
        return [
            'groom_name' => 'prénom du marié',
            'bride_name' => 'prénom de la mariée',
            'groom_family' => 'famille du marié',
            'bride_family' => 'famille de la mariée',
            'wedding_date' => 'date du mariage',
            'theme' => 'thème',
        ];
    }

    /**
     * Crée le mariage : réponses attendues jusqu'à deux semaines avant, par défaut.
     *
     * @param  array<string, mixed>  $data  Données validées (voir rules()).
     * @param  array<string, mixed>  $owners  user_id / organizer_id.
     */
    public static function create(array $data, array $owners = []): Wedding
    {
        $wedding = new Wedding(collect($data)->only(array_keys(self::rules()))->all() + [
            'rsvp_deadline' => now()->parse($data['wedding_date'])->subWeeks(2)->endOfDay(),
            'is_active' => true,
        ]);
        $wedding->forceFill(collect($owners)->only(['user_id', 'organizer_id'])->all());
        $wedding->save();

        return $wedding;
    }
}
