<?php

namespace App\Support\Surprise;

use App\Models\SurprisePromoCode;
use Illuminate\Support\Str;

/**
 * Codes ambassadeurs : prénom en majuscules + 2 chiffres (ex : KOFI47).
 *
 * Les chiffres sont pris entre 2 et 9 : aucun code ne contient de 0 ni de
 * 1, donc un O ou un I du prénom ne se confond jamais avec un chiffre. À la
 * saisie, un 0 tapé est lu O et un 1 est lu I.
 */
class AmbassadorCode
{
    /** Lettres du prénom gardées dans le code. */
    public const MAX_NAME_LENGTH = 8;

    /** Chiffres sans ambiguïté. */
    private const DIGITS = '23456789';

    /** Essais au hasard avec 2 chiffres avant de passer à 3. */
    private const ATTEMPTS = 20;

    /** Code libre pour ce prénom. */
    public static function generate(string $firstName): string
    {
        $prefix = static::prefixFor($firstName);

        for ($attempt = 0; ; $attempt++) {
            $code = $prefix.static::randomDigits($attempt < self::ATTEMPTS ? 2 : 3);

            if (! SurprisePromoCode::where('code', $code)->exists()) {
                return $code;
            }
        }
    }

    /** « Kôfi-Mensah » → « KOFIMENS » ; un prénom sans lettres latines donne « AMI ». */
    public static function prefixFor(string $firstName): string
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($firstName)));

        return substr($letters, 0, self::MAX_NAME_LENGTH) ?: 'AMI';
    }

    /** Saisie du client → code tel qu'il est stocké (« kof147 » → « KOFI47 »). */
    public static function normalize(?string $input): string
    {
        $code = preg_replace('/[^A-Z0-9]/', '', strtoupper(Str::ascii((string) $input)));

        // Les chiffres de fin restent des chiffres ; avant eux, 0 et 1 sont des lettres.
        if (preg_match('/^(.*?)([2-9]*)$/', $code, $parts)) {
            $code = strtr($parts[1], ['0' => 'O', '1' => 'I']).$parts[2];
        }

        return $code;
    }

    private static function randomDigits(int $count): string
    {
        $digits = '';

        for ($i = 0; $i < $count; $i++) {
            $digits .= self::DIGITS[random_int(0, strlen(self::DIGITS) - 1)];
        }

        return $digits;
    }
}
