<?php

namespace App\Support;

use App\Enums\WeddingTheme;
use App\Models\Guest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Invitation PDF d'un invité confirmé, avec son billet d'entrée (QR code).
 * Mise en forme fidèle au thème du mariage (polices, couleurs, bande).
 */
class TicketPdf
{
    public static function download(Guest $guest): Response
    {
        $wedding = $guest->wedding;

        $pdf = Pdf::setOption([
            // Polices locales uniquement (resources/fonts/pdf), aucune ressource distante.
            'isRemoteEnabled' => false,
            'chroot' => base_path(),
            'fontDir' => storage_path('fonts'),
            'fontCache' => storage_path('fonts'),
            'isFontSubsettingEnabled' => true,
            'dpi' => 96,
        ])->loadView('invitation.ticket-pdf', [
            'guest' => $guest,
            'wedding' => $wedding,
            'events' => $guest->events,
            'style' => self::style($wedding->theme, $wedding->custom_colors),
            'qr' => TicketQr::pngDataUri($guest),
            'fontPath' => str_replace('\\', '/', resource_path('fonts/pdf')),
        ])->setPaper('a5', 'portrait');

        $filename = Str::slug("invitation {$wedding->couple_names} {$guest->display_name}").'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Polices, couleurs et motif de bande du thème, avec les couleurs
     * personnalisées du mariage éventuelles.
     *
     * @return array<string, mixed>
     */
    public static function style(WeddingTheme $theme, ?array $customColors = null): array
    {
        $style = match ($theme) {
            WeddingTheme::RoyalKente => [
                'fonts' => ['title' => ['Cinzel', 'Cinzel-Medium.ttf'], 'script' => ['Great Vibes', 'GreatVibes-Regular.ttf'], 'body' => ['Lora', 'Lora-Regular.ttf'], 'italic' => ['Lora', 'Lora-Italic.ttf']],
                'bg' => '#0B2E24', 'on_bg' => '#F6EBD4', 'muted' => '#C9BFA6',
                'paper' => '#F8EFDC', 'ink' => '#1F1A12', 'ink_soft' => '#5A4B35',
                'accent' => '#D9AE45', 'accent_dark' => '#9C7420', 'title' => '#F0D27E',
                'band' => ['#D9AE45', '#1A1208', '#1E6B47', '#1A1208', '#B5532A', '#F0D27E'],
            ],
            WeddingTheme::EleganceOr => [
                'fonts' => ['title' => ['Cormorant Garamond', 'CormorantGaramond-SemiBold.ttf'], 'script' => ['Pinyon Script', 'PinyonScript-Regular.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#FBF8F2', 'on_bg' => '#2B2620', 'muted' => '#7A7062',
                'paper' => '#FFFFFF', 'ink' => '#2B2620', 'ink_soft' => '#6B6152',
                'accent' => '#B08D4A', 'accent_dark' => '#8A6B30', 'title' => '#8A6B30',
                'band' => ['#B08D4A', '#FBF8F2', '#B08D4A', '#FBF8F2'],
            ],
            WeddingTheme::JardinFloral => [
                'fonts' => ['title' => ['Playfair Display', 'PlayfairDisplay-SemiBold.ttf'], 'script' => ['Parisienne', 'Parisienne-Regular.ttf'], 'body' => ['Lora', 'Lora-Regular.ttf'], 'italic' => ['Lora', 'Lora-Italic.ttf']],
                'bg' => '#FBF3F1', 'on_bg' => '#3E3236', 'muted' => '#8A7A7E',
                'paper' => '#FFFFFF', 'ink' => '#3E3236', 'ink_soft' => '#7A6A6E',
                'accent' => '#C88A94', 'accent_dark' => '#A0606C', 'title' => '#A0606C',
                'band' => ['#C88A94', '#FBF3F1', '#6F8F72', '#FBF3F1', '#E9B9C0', '#FBF3F1'],
            ],
            WeddingTheme::MokaChampagne => [
                'fonts' => ['title' => ['Italiana', 'Italiana-Regular.ttf'], 'script' => ['Allura', 'Allura-Regular.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#F7F2EB', 'on_bg' => '#3B2A22', 'muted' => '#7A6253',
                'paper' => '#FFFDF9', 'ink' => '#3B2A22', 'ink_soft' => '#7A6253',
                'accent' => '#A47864', 'accent_dark' => '#6F4E3D', 'title' => '#6F4E3D',
                'band' => ['#A47864', '#F7F2EB', '#C9A97C', '#F7F2EB'],
            ],
        };

        // Couleurs personnalisées : mêmes règles de contraste que sur la page invité.
        $accent = ThemePalette::hex($customColors['accent'] ?? null);
        $background = ThemePalette::hex($customColors['background'] ?? null);
        $dark = $background ? ThemePalette::isDark($background) : $theme->isDark();

        if ($background) {
            $style['bg'] = $background;
            $style['on_bg'] = $dark ? '#F6EBD4' : '#2B2620';
            $style['muted'] = $dark ? '#C9BFA6' : '#7A7062';
        }
        if ($accent) {
            $style['accent'] = $accent;
            $style['accent_dark'] = ThemePalette::mix($accent, '#000000', .3);
            $style['band'] = [$accent, $style['bg'], ThemePalette::mix($accent, '#FFFFFF', .45), $style['bg']];
        }
        if ($accent || $background) {
            $style['title'] = $dark ? ThemePalette::mix($style['accent'], '#FFFFFF', .45) : $style['accent_dark'];
        }

        return $style;
    }
}
