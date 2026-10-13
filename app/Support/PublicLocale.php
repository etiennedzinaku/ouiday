<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

/**
 * Langue des pages publiques (invitation, billet, album, page d'accueil) :
 * français ou anglais, pour la diaspora et les invités anglophones.
 *
 * Ordre de priorité : choix explicite (?lang=en, mémorisé dans un cookie),
 * puis langue choisie par les mariés pour l'invité ou le mariage.
 */
class PublicLocale
{
    public const COOKIE = 'ouiday_lang';

    public const SUPPORTED = ['fr', 'en'];

    public static function apply(Request $request, string $default = 'fr'): string
    {
        $locale = $request->query('lang');

        if (in_array($locale, self::SUPPORTED, true)) {
            Cookie::queue(Cookie::forever(self::COOKIE, $locale));
        } else {
            $locale = $request->cookie(self::COOKIE);
            $locale = in_array($locale, self::SUPPORTED, true) ? $locale : $default;
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $locale;
    }
}
