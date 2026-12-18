<?php

namespace App\Http\Controllers\Surprise;

use App\Http\Controllers\Controller;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Support\Surprise\CardPayload;
use Illuminate\View\View;

/**
 * Aperçu complet de la carte pour l'expéditeur, avec le filigrane
 * « OuiDay » : rien n'est noté, la carte n'est pas verrouillée.
 */
class PreviewController extends Controller
{
    public function __invoke(SurpriseCard $card): View
    {
        return view('surprise.card', [
            'card' => $card,
            'payload' => CardPayload::for($card, true, fn (SurpriseCardMedia $media) => route('surprise.builder.media.show', [$card->owner_token, $media]), [
                'back' => route('surprise.builder.edit', $card->owner_token),
                'create' => route('surprise.landing'),
            ]),
        ]);
    }
}
