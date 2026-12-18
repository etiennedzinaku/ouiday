<?php

namespace App\Support\Surprise;

use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use Closure;

/**
 * Données envoyées à la page de la carte. Avant l'heure d'ouverture, le
 * destinataire ne reçoit que de quoi afficher le compte à rebours : ni
 * photos, ni message, ni quiz dans le code de la page.
 */
class CardPayload
{
    /**
     * @param  Closure(SurpriseCardMedia): string  $mediaUrl
     * @param  array<string, string>  $urls  adresses utiles à la carte (événements, « Crée la tienne »)
     * @return array<string, mixed>
     */
    public static function for(SurpriseCard $card, bool $preview, Closure $mediaUrl, array $urls = []): array
    {
        $local = $card->localOpeningTime();
        $locked = ! $preview && $card->isLocked();

        $payload = [
            'preview' => $preview,
            'locked' => $locked,
            'occasion' => $card->occasion->value,
            'theme' => $card->theme,
            'recipient' => $card->recipient_name ?? '',
            'sender' => $card->sender_name,
            'age' => $card->occasion === Occasion::Birthday ? $card->age : null,
            'seed' => $card->seed,
            'opensAt' => $card->opens_at?->toIso8601String(),
            'opening' => $local ? [
                'day' => $local->format('d/m'),
                'time' => $local->format('H:i') === '00:00' ? 'minuit' : $local->format('G\hi'),
                'year' => $card->occasion === Occasion::NewYear ? $local->year : null,
            ] : null,
            'urls' => $urls,
            'steps' => [],
        ];

        if ($locked) {
            $payload['steps'] = [['key' => 'lock', 'data' => []]];

            return $payload;
        }

        $card->loadMissing('media');
        $contentSteps = SurpriseModules::steps($card->occasion);
        $theme = SurpriseModules::theme($card->theme);
        $skipped = $card->skipped_steps ?? [];

        foreach ($theme?->steps($card->occasion) ?? [] as $key) {
            $step = $contentSteps->get($key);

            if ($step === null) {
                $payload['steps'][] = ['key' => $key, 'data' => []];
            } elseif ($step->isFilled($card) && ! in_array($key, $skipped, true)) {
                $payload['steps'][] = ['key' => $key, 'data' => $step->publicPayload($card, $mediaUrl)];
            }
        }

        return $payload;
    }
}
