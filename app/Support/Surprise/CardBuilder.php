<?php

namespace App\Support\Surprise;

use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Support\Surprise\Steps\SurpriseStep;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une carte en mode conversation : une question par écran.
 *
 * Questions de base (prénom, âge, fuseau, ouverture, prénom de
 * l'expéditeur) puis modules facultatifs, chacun enregistré dès qu'on
 * passe à l'écran suivant : le brouillon est toujours à jour.
 */
class CardBuilder
{
    /** Questions de base, hors modules. */
    public const CORE_STEPS = ['recipient', 'age', 'timezone', 'opening', 'sender'];

    /**
     * Écrans de la conversation, dans l'ordre.
     *
     * @return list<array{key: string, module: bool, optional: bool, question: string}>
     */
    public static function screens(SurpriseCard $card): array
    {
        $isBirthday = $card->occasion === Occasion::Birthday;

        $core = fn (string $key, string $question) => ['key' => $key, 'module' => false, 'optional' => false, 'question' => $question];

        return array_values(array_filter([
            $core('recipient', 'Pour qui est cette carte ?'),
            $isBirthday ? $core('age', 'Quel âge va avoir :name ?') : null,
            $core('timezone', 'Où vit :name ?'),
            $isBirthday ? $core('opening', 'Quand :name pourra l\'ouvrir ?') : null,
            ...SurpriseModules::steps($card->occasion)->map(fn (SurpriseStep $step) => [
                'key' => $step->key(),
                'module' => true,
                'optional' => $step->isOptional(),
                'question' => $step->question(),
            ])->values()->all(),
            $core('sender', 'Et toi, comment tu t\'appelles ?'),
            $core('recap', 'Ta carte pour :name'),
        ]));
    }

    /**
     * Enregistre la réponse à un écran.
     *
     * @throws ValidationException
     */
    public static function save(SurpriseCard $card, string $key, array $data, bool $skip = false): void
    {
        if (in_array($key, self::CORE_STEPS, true)) {
            static::saveCore($card, $key, $data);

            return;
        }

        $step = SurpriseModules::steps($card->occasion)->get($key);

        if ($step === null) {
            throw ValidationException::withMessages(['step' => 'Cette étape n\'existe pas.']);
        }

        $skipped = collect($card->skipped_steps ?? [])->reject(fn (string $skippedKey) => $skippedKey === $key);

        if ($skip && $step->isOptional()) {
            $card->skipped_steps = $skipped->push($key)->values()->all();
        } else {
            if ($step->rules() !== []) {
                $content = $card->content ?? [];
                $content[$key] = Validator::make($data, $step->rules(), $step->messages())->validate();
                $card->content = $content;
            }
            $card->skipped_steps = $skipped->values()->all();
        }

        $card->save();
    }

    /** @throws ValidationException */
    private static function saveCore(SurpriseCard $card, string $key, array $data): void
    {
        $isBirthday = $card->occasion === Occasion::Birthday;

        match ($key) {
            'recipient' => $card->recipient_name = Validator::make($data, ['name' => ['required', 'string', 'max:40']], [
                'name.required' => 'Écris son prénom.',
            ])->validate()['name'],

            'sender' => $card->sender_name = Validator::make($data, ['name' => ['required', 'string', 'max:40']], [
                'name.required' => 'Écris ton prénom.',
            ])->validate()['name'],

            'age' => $card->age = $isBirthday ? (int) Validator::make($data, ['age' => ['required', 'integer', 'between:1,120']], [
                'age.*' => 'Indique un âge entre 1 et 120 ans.',
            ])->validate()['age'] : null,

            'timezone' => static::changeTimezone($card, Validator::make($data, [
                'timezone' => ['required', 'in:'.implode(',', array_keys(config('surprise.timezones')))],
            ], ['timezone.*' => 'Choisis où vit ton ami(e).'])->validate()['timezone']),

            'opening' => static::changeOpening($card, $data),
        };

        $card->save();
    }

    /** Change le fuseau en gardant l'heure locale choisie (minuit reste minuit chez le destinataire). */
    private static function changeTimezone(SurpriseCard $card, string $timezone): void
    {
        $localOpening = $card->localOpeningTime()?->format('Y-m-d H:i:s');
        $card->timezone = $timezone;

        if ($card->occasion === Occasion::NewYear) {
            $card->opensAtNewYear(static::nextNewYear($timezone));
        } elseif ($localOpening) {
            $card->opensAtLocal($localOpening);
        }
    }

    /** @throws ValidationException */
    private static function changeOpening(SurpriseCard $card, array $data): void
    {
        if ($card->occasion !== Occasion::Birthday) {
            return;
        }

        $valid = Validator::make($data, [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], [
            'date.*' => 'Choisis le jour d\'ouverture.',
            'time.*' => 'Choisis l\'heure d\'ouverture.',
        ])->validate();

        $opening = CarbonImmutable::parse("{$valid['date']} {$valid['time']}", $card->timezone);

        if ($opening->isPast() || $opening->gt(now()->addYear())) {
            throw ValidationException::withMessages(['date' => 'Choisis un moment à venir, dans l\'année qui vient.']);
        }

        $card->opensAtLocal($opening->format('Y-m-d H:i:s'));
    }

    /** Prochain 1er janvier chez le destinataire. */
    public static function nextNewYear(string $timezone): int
    {
        return now($timezone)->year + 1;
    }

    /**
     * État de la carte pour l'écran de création.
     *
     * @return array<string, mixed>
     */
    public static function state(SurpriseCard $card): array
    {
        $local = $card->localOpeningTime();

        return [
            'recipient' => ['name' => $card->recipient_name ?? ''],
            'sender' => ['name' => $card->sender_name ?? ''],
            'age' => ['age' => $card->age],
            'timezone' => ['timezone' => $card->timezone],
            'opening' => ['date' => $local?->format('Y-m-d') ?? '', 'time' => $local?->format('H:i') ?? '00:00'],
            'content' => (object) ($card->content ?? []),
            'skipped' => $card->skipped_steps ?? [],
            'media' => $card->media->map(fn (SurpriseCardMedia $media) => static::mediaState($card, $media))->values()->all(),
            'summaries' => SurpriseModules::steps($card->occasion)->map(fn (SurpriseStep $step) => $step->summary($card))->all(),
            'openingLabel' => $local ? ucfirst($local->locale('fr')->translatedFormat('l j F Y \à H\hi')) : null,
        ];
    }

    /** @return array{id: int, kind: string, url: string, duration: ?int} */
    public static function mediaState(SurpriseCard $card, SurpriseCardMedia $media): array
    {
        return [
            'id' => $media->id,
            'kind' => $media->kind->value,
            'url' => route('surprise.builder.media.show', [$card->owner_token, $media]),
            'duration' => $media->duration,
        ];
    }
}
