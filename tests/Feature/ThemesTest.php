<?php

namespace Tests\Feature;

use App\Enums\WeddingTheme;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ThemesTest extends TestCase
{
    use RefreshDatabase;

    public static function themes(): array
    {
        return [
            'Royal Kente' => [WeddingTheme::RoyalKente, 'Cinzel', '#061B15'],
            'Élégance Or' => [WeddingTheme::EleganceOr, 'Pinyon+Script', '#FBF8F2'],
            'Jardin Floral' => [WeddingTheme::JardinFloral, 'Parisienne', '#FBF3F1'],
            'Moka Champagne' => [WeddingTheme::MokaChampagne, 'Allura', '#F7F2EB'],
        ];
    }

    #[DataProvider('themes')]
    public function test_chaque_theme_a_ses_polices_couleurs_et_ornements(WeddingTheme $theme, string $font, string $browserColor): void
    {
        $guest = Guest::factory()->for(Wedding::factory()->create(['theme' => $theme]))->create();

        $html = $this->get("/i/{$guest->token}")->assertOk()->getContent();

        $this->assertStringContainsString($font, $html);
        $this->assertStringContainsString('content="'.$browserColor.'"', $html);
        // Le thème fournit bien ses propres variables (pas le repli Royal Kente).
        $this->assertTrue(view()->exists("invitation.themes.{$theme->value}.style"));
        $this->assertTrue(view()->exists("invitation.themes.{$theme->value}.corner"));
        $this->assertTrue(view()->exists("invitation.themes.{$theme->value}.divider"));
    }

    public function test_les_couleurs_personnalisees_s_appliquent(): void
    {
        $wedding = Wedding::factory()->create([
            'theme' => WeddingTheme::EleganceOr,
            'custom_colors' => ['accent' => '#7A1F3D', 'background' => '#1B0F14'],
        ]);
        $guest = Guest::factory()->for($wedding)->create();

        $this->get("/i/{$guest->token}")
            ->assertSee('--accent:#7A1F3D', false)
            ->assertSee('--bg:#1B0F14', false);
    }

    public function test_les_trois_invitations_de_demo_sont_accessibles(): void
    {
        $this->seed();

        foreach (config('ouiday.demo_tokens') as $theme => $token) {
            $guest = Guest::where('token', $token)->with('wedding')->firstOrFail();
            $this->assertSame($theme, $guest->wedding->theme->value);
            $this->get("/i/{$token}")->assertOk();
        }

        // La page d'accueil renvoie vers les trois démos.
        $home = $this->get('/')->assertOk();
        foreach (config('ouiday.demo_tokens') as $token) {
            $home->assertSee("/i/{$token}", false);
        }
    }
}
