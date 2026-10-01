<?php

namespace App\Support;

/**
 * Normalisation des numéros de téléphone au format international.
 *
 * Les couples saisissent les numéros de mille façons (« 90 12 34 56 »,
 * « 0022890123456 », « +228 90-12-34-56 »...). On les stocke tous au
 * format « +22890123456 » pour pouvoir générer des liens wa.me fiables.
 */
class PhoneNumber
{
    /** Indicatif du Togo, appliqué aux numéros locaux à 8 chiffres. */
    public const DEFAULT_COUNTRY_CODE = '228';

    /**
     * Retourne le numéro au format « +XXXXXXXX », ou null s'il est vide
     * ou inexploitable.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $hasPlus = str_starts_with(trim($raw), '+');
        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '') {
            return null;
        }

        // Préfixe international « 00 » (ex : 0022890123456).
        if (! $hasPlus && str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }

        // Numéro togolais local à 8 chiffres (ex : 90 12 34 56).
        if (! $hasPlus && strlen($digits) === 8) {
            return '+'.self::DEFAULT_COUNTRY_CODE.$digits;
        }

        // Numéro déjà complet, avec ou sans « + » (ex : 22890123456, +33612345678).
        return '+'.$digits;
    }

    /**
     * Affichage lisible : « +228 90 12 34 56 » pour le Togo, sinon tel quel.
     */
    public static function format(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized && preg_match('/^\+228(\d{2})(\d{2})(\d{2})(\d{2})$/', $normalized, $m)) {
            return "+228 {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
        }

        return $normalized;
    }

    /**
     * Version sans « + » attendue par les liens wa.me.
     */
    public static function forWhatsApp(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        return $normalized === null ? null : ltrim($normalized, '+');
    }
}
