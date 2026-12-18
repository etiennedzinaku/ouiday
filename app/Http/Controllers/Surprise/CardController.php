<?php

namespace App\Http\Controllers\Surprise;

use App\Http\Controllers\Controller;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Support\Surprise\CardPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * La carte du destinataire, sur son lien cadeau (/s/{gift_token}). Fermée
 * jusqu'à l'heure d'ouverture ; ensuite, ses gestes (ouverture, bougies...)
 * sont notés pour la page de suivi de l'expéditeur.
 */
class CardController extends Controller
{
    /** Événements que la carte peut signaler. */
    private const EVENTS = ['opened', 'candles'];

    public function show(SurpriseCard $card): View
    {
        abort_unless($card->isActive(), 404);

        return view('surprise.card', [
            'card' => $card,
            'payload' => CardPayload::for($card, false, fn (SurpriseCardMedia $media) => route('surprise.card.media', [$card->gift_token, $media]), [
                'event' => route('surprise.card.event', $card->gift_token),
                'create' => route('surprise.landing'),
            ]),
        ]);
    }

    public function media(SurpriseCard $card, SurpriseCardMedia $media): BinaryFileResponse
    {
        abort_unless($card->isActive() && ! $card->isLocked(), 404);
        abort_unless(Storage::disk(SurpriseCardMedia::DISK)->exists($media->path), 404);

        return response()->file(Storage::disk(SurpriseCardMedia::DISK)->path($media->path), [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** Ouverture, bougies soufflées : seule la première fois compte. */
    public function event(Request $request, SurpriseCard $card): Response
    {
        abort_unless($card->isActive() && ! $card->isLocked(), 404);

        $valid = $request->validate([
            'event' => ['required', 'in:'.implode(',', self::EVENTS)],
            'method' => ['nullable', 'in:blow,tap'],
        ]);

        match ($valid['event']) {
            'opened' => $card->opened_at ??= now(),
            'candles' => $card->candles_blown_at === null && $card->forceFill([
                'candles_blown_at' => now(),
                'candles_method' => $valid['method'] ?? 'tap',
            ]),
        };

        $card->save();

        return response()->noContent();
    }
}
