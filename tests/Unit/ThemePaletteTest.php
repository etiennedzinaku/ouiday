<?php

namespace Tests\Unit;

use App\Enums\WeddingTheme;
use App\Support\ThemePalette;
use PHPUnit\Framework\TestCase;

class ThemePaletteTest extends TestCase
{
    public function test_sans_couleurs_aucune_surcharge(): void
    {
        $this->assertSame(['css' => '', 'browser' => null], ThemePalette::build(WeddingTheme::RoyalKente, null));
        $this->assertSame('', ThemePalette::build(WeddingTheme::RoyalKente, ['accent' => ''])['css']);
    }

    public function test_les_valeurs_invalides_sont_ignorees(): void
    {
        // Aucune valeur non hexadécimale ne doit finir dans le CSS de la page.
        $palette = ThemePalette::build(WeddingTheme::EleganceOr, [
            'accent' => 'red;}</style><script>alert(1)</script>',
            'background' => '#12',
        ]);

        $this->assertSame('', $palette['css']);
    }

    public function test_couleur_principale_et_nuances(): void
    {
        $palette = ThemePalette::build(WeddingTheme::RoyalKente, ['accent' => '7a1f3d']);

        $this->assertStringContainsString('--accent:#7A1F3D', $palette['css']);
        $this->assertStringContainsString('--accent-rgb:122, 31, 61', $palette['css']);
        $this->assertStringContainsString('--accent-light:', $palette['css']);
        $this->assertStringContainsString('--gold-foil:linear-gradient', $palette['css']);
        // Royal Kente est sur fond sombre : titres dans la nuance claire.
        $this->assertMatchesRegularExpression('/--title:#[0-9A-F]{6}/', $palette['css']);
        $this->assertNull($palette['browser']);
    }

    public function test_fond_sombre_texte_clair(): void
    {
        $palette = ThemePalette::build(WeddingTheme::EleganceOr, ['background' => '#1B0F14']);

        $this->assertStringContainsString('--bg:#1B0F14', $palette['css']);
        $this->assertStringContainsString('--on-bg:#F6EBD4', $palette['css']);
        $this->assertNotNull($palette['browser']);
    }

    public function test_fond_clair_texte_fonce(): void
    {
        $palette = ThemePalette::build(WeddingTheme::RoyalKente, ['background' => '#FDF6EC']);

        $this->assertStringContainsString('--on-bg:#2B2620', $palette['css']);
        $this->assertStringContainsString('--title:var(--accent-dark)', $palette['css']);
    }

    public function test_outils_de_couleur(): void
    {
        $this->assertSame('#808080', ThemePalette::mix('#000000', '#FFFFFF', .5));
        $this->assertTrue(ThemePalette::isDark('#0B2E24'));
        $this->assertFalse(ThemePalette::isDark('#FBF8F2'));
        $this->assertSame('#ABCDEF', ThemePalette::hex(' #abcdef '));
        $this->assertNull(ThemePalette::hex('#abc'));
    }
}
