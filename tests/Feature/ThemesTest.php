<?php

namespace Tests\Feature;

use App\Enums\WeddingTheme;
use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use App\Support\CoverImage;
use App\Support\TicketPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ThemesTest extends TestCase
{
    use RefreshDatabase;

    public static function themes(): array
    {
        return [
            'Royal Kente' => [WeddingTheme::RoyalKente, 'Cinzel', '#061B15'],
            'Élégance Or' => [WeddingTheme::EleganceOr, 'Pinyon Script', '#FBF8F2'],
            'Jardin Floral' => [WeddingTheme::JardinFloral, 'Parisienne', '#FBF3F1'],
            'Moka Champagne' => [WeddingTheme::MokaChampagne, 'Allura', '#F7F2EB'],
            'Wax Ankara' => [WeddingTheme::WaxAnkara, 'Pinyon Script', '#EFE8DB'],
            'Nuit Royale' => [WeddingTheme::NuitRoyale, 'Pinyon Script', '#070F21'],
            'Baraka' => [WeddingTheme::Baraka, 'Amiri', '#FAF6EC'],
            'Portrait' => [WeddingTheme::Portrait, 'Playfair Display', '#0E0D0C'],
            'Bogolan' => [WeddingTheme::Bogolan, 'Marcellus', '#24150C'],
            'Adinkra' => [WeddingTheme::Adinkra, 'Cinzel', '#F4ECDC'],
            'Épure' => [WeddingTheme::Epure, 'Italiana', '#FFFFFF'],
            'Lomé Tropical' => [WeddingTheme::LomeTropical, 'Sacramento', '#FCF6EC'],
        ];
    }

    public function test_chaque_theme_est_complet_polices_pdf_et_demo(): void
    {
        foreach (WeddingTheme::cases() as $theme) {
            $this->assertFileExists(public_path("fonts/{$theme->value}.css"), "Polices web manquantes : {$theme->label()}");
            foreach (TicketPdf::style($theme)['fonts'] as [, $file]) {
                $this->assertFileExists(resource_path("fonts/pdf/{$file}"), "Police PDF manquante pour {$theme->label()} : {$file}");
            }
            $this->assertNotNull($theme->demoUrl(), "Pas d'invitation de démonstration : {$theme->label()}");
            $this->assertSame(32, strlen(config("ouiday.demo_tokens.{$theme->value}")));
        }
    }

    #[DataProvider('themes')]
    public function test_le_billet_pdf_existe_pour_chaque_theme(WeddingTheme $theme): void
    {
        $guest = Guest::factory()->for(Wedding::factory()->create(['theme' => $theme]))->confirmed()->create();

        $response = $this->get("/i/{$guest->token}/invitation.pdf")->assertOk();

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_le_theme_portrait_affiche_la_photo_du_couple_en_plein_ecran(): void
    {
        Storage::fake('public');
        $wedding = Wedding::factory()->create(['theme' => WeddingTheme::Portrait]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/mariages/{$wedding->id}/medias", [
            'cover_photo' => UploadedFile::fake()->image('couple.jpg', 1200, 1800),
        ]);
        $wedding->refresh();
        auth()->logout();

        $hero = CoverImage::heroPath($wedding->cover_photo);
        Storage::disk('public')->assertExists($hero);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($hero));
        $this->assertSame([1067, 1600], [$width, $height]);

        $guest = Guest::factory()->for($wedding)->create();
        $this->get("/i/{$guest->token}")->assertSee('--hero-photo: url(', false)->assertSee('-hero.jpg', false);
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

    public static function structures(): array
    {
        return [
            'Papeterie' => [WeddingTheme::WaxAnkara, 'papeterie', 'pap-seal', 'pap-card'],
            'Arche' => [WeddingTheme::EleganceOr, 'arche', 'class="envelope"', 'arch-frame'],
            'Affiche' => [WeddingTheme::LomeTropical, 'affiche', 'aff-cloth', 'aff-names'],
            'Tissage' => [WeddingTheme::Bogolan, 'tissage', 'tis-panel', 'tis-frame'],
            'Ciel' => [WeddingTheme::NuitRoyale, 'ciel', 'ciel-moon', 'ciel-medallion'],
            'Arcade' => [WeddingTheme::Baraka, 'arcade', 'arc-gate', 'arc-shape'],
            'Éditorial' => [WeddingTheme::Epure, 'editorial', 'ed-cover', 'ed-big-date'],
        ];
    }

    #[DataProvider('structures')]
    public function test_chaque_gabarit_a_sa_propre_ouverture_et_sa_propre_annonce(WeddingTheme $theme, string $structure, string $opening, string $hero): void
    {
        $guest = Guest::factory()->for(Wedding::factory()->create(['theme' => $theme]))->create();

        $this->get("/i/{$guest->token}")
            ->assertOk()
            ->assertSee("s-{$structure}", false)
            ->assertSee('data-envelope-screen', false)
            ->assertSee($opening, false)
            ->assertSee($hero, false)
            ->assertSee('data-effect="'.$theme->structure()->effect().'"', false);
    }

    public function test_chaque_theme_a_un_gabarit_complet(): void
    {
        foreach (WeddingTheme::cases() as $theme) {
            foreach (['style', 'hero', 'opening'] as $part) {
                $this->assertTrue(view()->exists("invitation.structures.{$theme->structure()->value}.{$part}"), "{$theme->label()} : {$part} manquant");
            }
        }
    }

    public function test_le_lieu_affiche_est_celui_du_mariage(): void
    {
        $wedding = Wedding::factory()->create(['theme' => WeddingTheme::Baraka]);
        $guest = Guest::factory()->for($wedding)->confirmed()->create();

        $this->actingAsTeamOf($wedding)
            ->put("/mariages/{$wedding->id}/informations", [
                'groom_name' => $wedding->groom_name,
                'bride_name' => $wedding->bride_name,
                'wedding_date' => $wedding->wedding_date->format('Y-m-d'),
                'city' => 'Sokodé · Togo',
                'locale' => 'fr',
            ])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->get("/i/{$guest->token}")->assertSee('Sokodé · Togo')->assertDontSee('Lomé · Togo');

        $wedding->update(['city' => null]);
        $this->get("/i/{$guest->token}")->assertOk()->assertDontSee('class="place"', false);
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
