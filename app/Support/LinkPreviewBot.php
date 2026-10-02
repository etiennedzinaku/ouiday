<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Robots qui visitent un lien pour en fabriquer l'aperçu (WhatsApp,
 * Facebook, Telegram...) ou pour l'indexer.
 *
 * Quand le couple envoie une invitation sur WhatsApp, l'application charge
 * la page pour construire l'aperçu : ce passage ne doit pas compter comme
 * une ouverture par l'invité. Les navigateurs intégrés aux applications
 * (Facebook, Snapchat, Viber...) ne sont pas des robots : ils restent comptés.
 */
class LinkPreviewBot
{
    private const PATTERN = '/whatsapp|facebookexternalhit|facebot|meta-externalagent|telegrambot|twitterbot|slackbot|linkedinbot|discordbot|skypeuripreview|pinterestbot|redditbot|applebot|googlebot|google-inspectiontool|bingbot|yandex|baiduspider|duckduckbot|embedly|iframely|vkshare|bot\b|crawler|spider|preview/i';

    public static function is(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match(self::PATTERN, $agent) === 1;
    }
}
