<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'local avec espaces' => ['90 12 34 56', '+22890123456'],
            'local avec tirets' => ['90-12-34-56', '+22890123456'],
            'avec indicatif +228' => ['+228 90 12 34 56', '+22890123456'],
            'avec indicatif 00228' => ['0022890123456', '+22890123456'],
            'avec indicatif sans +' => ['22890123456', '+22890123456'],
            'numéro étranger' => ['+33 6 12 34 56 78', '+33612345678'],
            'vide' => ['', null],
            'sans chiffres' => ['abc', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalise_les_numeros(string $raw, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($raw));
    }

    public function test_affichage_lisible(): void
    {
        $this->assertSame('+228 90 12 34 56', PhoneNumber::format('90123456'));
        $this->assertSame('+33612345678', PhoneNumber::format('+33 6 12 34 56 78'));
    }

    public function test_format_whatsapp_sans_plus(): void
    {
        $this->assertSame('22890123456', PhoneNumber::forWhatsApp('90 12 34 56'));
    }
}
