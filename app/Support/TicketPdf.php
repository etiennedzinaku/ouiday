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
            WeddingTheme::WaxAnkara => [
                'fonts' => ['title' => ['Cormorant Garamond', 'CormorantGaramond-SemiBold.ttf'], 'script' => ['Pinyon Script', 'PinyonScript-Regular.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#EFE8DB', 'on_bg' => '#1E2547', 'muted' => '#5A5C6E',
                'paper' => '#FBF8F1', 'ink' => '#1E2547', 'ink_soft' => '#5A5C6E',
                'accent' => '#B0883E', 'accent_dark' => '#8A6626', 'title' => '#1E2547',
                'band' => ['#1C2C66', '#C24F1F', '#EDB13F', '#1C2C66', '#1D7350', '#EDB13F'],
            ],
            WeddingTheme::NuitRoyale => [
                'fonts' => ['title' => ['Cinzel', 'Cinzel-Medium.ttf'], 'script' => ['Pinyon Script', 'PinyonScript-Regular.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#0E1B33', 'on_bg' => '#F4EBD6', 'muted' => '#B9B3A4',
                'paper' => '#F8F1E2', 'ink' => '#18202F', 'ink_soft' => '#4F5566',
                'accent' => '#D4B26A', 'accent_dark' => '#9A7A35', 'title' => '#F1DA9C',
                'band' => ['#D4B26A', '#142546', '#F1DA9C', '#142546'],
            ],
            WeddingTheme::Baraka => [
                'fonts' => ['title' => ['Amiri', 'Amiri-Regular.ttf'], 'script' => ['Great Vibes', 'GreatVibes-Regular.ttf'], 'body' => ['Amiri', 'Amiri-Regular.ttf'], 'italic' => ['Amiri', 'Amiri-Italic.ttf']],
                'bg' => '#FAF6EC', 'on_bg' => '#12352A', 'muted' => '#4F6A5E',
                'paper' => '#FFFDF8', 'ink' => '#12352A', 'ink_soft' => '#4F6A5E',
                'accent' => '#B08D4A', 'accent_dark' => '#8A6B30', 'title' => '#0F5C45',
                'band' => ['#0F5C45', '#D9BE7E', '#0F5C45', '#B08D4A'],
            ],
            WeddingTheme::Portrait => [
                'fonts' => ['title' => ['Playfair Display', 'PlayfairDisplay-SemiBold.ttf'], 'script' => ['Great Vibes', 'GreatVibes-Regular.ttf'], 'body' => ['Lora', 'Lora-Regular.ttf'], 'italic' => ['Lora', 'Lora-Italic.ttf']],
                'bg' => '#1A1816', 'on_bg' => '#F7F2EA', 'muted' => '#BDB4A7',
                'paper' => '#FBF8F3', 'ink' => '#1C1A17', 'ink_soft' => '#5E574E',
                'accent' => '#C8A46E', 'accent_dark' => '#8E6D3C', 'title' => '#F7F2EA',
                'band' => ['#C8A46E', '#1A1816', '#E9D3AA', '#1A1816'],
            ],
            WeddingTheme::Bogolan => [
                'fonts' => ['title' => ['Marcellus', 'Marcellus-Regular.ttf'], 'script' => ['Allura', 'Allura-Regular.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#3B2416', 'on_bg' => '#F3E6CF', 'muted' => '#CDBB9E',
                'paper' => '#F4E8D4', 'ink' => '#2A1A0F', 'ink_soft' => '#6B4F38',
                'accent' => '#D08A3E', 'accent_dark' => '#9A5E22', 'title' => '#EDBE7C',
                'band' => ['#1F1209', '#F3E6CF', '#1F1209', '#D08A3E'],
            ],
            WeddingTheme::Adinkra => [
                'fonts' => ['title' => ['Cinzel', 'Cinzel-Medium.ttf'], 'script' => ['Great Vibes', 'GreatVibes-Regular.ttf'], 'body' => ['Lora', 'Lora-Regular.ttf'], 'italic' => ['Lora', 'Lora-Italic.ttf']],
                'bg' => '#F4ECDC', 'on_bg' => '#1E1A15', 'muted' => '#5C5144',
                'paper' => '#FFFBF2', 'ink' => '#1E1A15', 'ink_soft' => '#5C5144',
                'accent' => '#A3301C', 'accent_dark' => '#7A2213', 'title' => '#7A2213',
                'band' => ['#1E1A15', '#D8A642', '#1E1A15', '#A3301C'],
            ],
            WeddingTheme::Epure => [
                'fonts' => ['title' => ['Italiana', 'Italiana-Regular.ttf'], 'script' => ['Cormorant Garamond', 'CormorantGaramond-SemiBold.ttf'], 'body' => ['EB Garamond', 'EBGaramond-Regular.ttf'], 'italic' => ['EB Garamond', 'EBGaramond-Italic.ttf']],
                'bg' => '#FFFFFF', 'on_bg' => '#1A1A1A', 'muted' => '#6B6B6B',
                'paper' => '#FFFFFF', 'ink' => '#1A1A1A', 'ink_soft' => '#6B6B6B',
                'accent' => '#1A1A1A', 'accent_dark' => '#1A1A1A', 'title' => '#1A1A1A',
                'band' => ['#1A1A1A', '#FFFFFF'],
            ],
            WeddingTheme::LomeTropical => [
                'fonts' => ['title' => ['Playfair Display', 'PlayfairDisplay-SemiBold.ttf'], 'script' => ['Sacramento', 'Sacramento-Regular.ttf'], 'body' => ['Lora', 'Lora-Regular.ttf'], 'italic' => ['Lora', 'Lora-Italic.ttf']],
                'bg' => '#FCF6EC', 'on_bg' => '#183A40', 'muted' => '#4C6A6E',
                'paper' => '#FFFDF8', 'ink' => '#183A40', 'ink_soft' => '#4C6A6E',
                'accent' => '#1F7A8C', 'accent_dark' => '#145763', 'title' => '#145763',
                'band' => ['#1F7A8C', '#F3E5CC', '#F28C6B', '#F3E5CC', '#3E8E5A', '#F3E5CC'],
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
