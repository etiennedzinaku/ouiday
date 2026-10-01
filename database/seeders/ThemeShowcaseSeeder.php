<?php

namespace Database\Seeders;

use App\Enums\EventType;
use App\Enums\RsvpStatus;
use App\Enums\WeddingTheme;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Deux invitations vitrines supplémentaires, pour présenter les thèmes
 * Élégance Or et Jardin Floral depuis la page d'accueil.
 * (Le thème Royal Kente est présenté par le mariage de Kossi & Ella.)
 */
class ThemeShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->showcase(
            theme: WeddingTheme::EleganceOr,
            groom: ['Yao', 'Agbeko'],
            bride: ['Akossiwa', 'Mensah'],
            date: '2027-02-13',
            welcome: 'Entourés de nos familles, nous serions profondément touchés de vous compter parmi nous pour célébrer notre union.',
            story: "Nous nous sommes rencontrés au mariage d'amis communs, à Kpalimé. Une valse maladroite, beaucoup de rires, puis des années d'appels entre Lomé et Paris.\n\n"
                ."Aujourd'hui, la distance est derrière nous. Il ne nous manque plus que vous pour fêter le début de notre vie à deux.",
            events: [
                [EventType::Mairie, 'Mariage civil', '2027-02-13 09:30', 'Mairie de Lomé', 'Boulevard du 13 Janvier, Lomé', 'Tenue de ville élégante'],
                [EventType::Religieux, 'Bénédiction nuptiale', '2027-02-13 14:00', 'Paroisse Saint-Augustin', 'Amoutiévé, Lomé', 'Tenue de cérémonie'],
                [EventType::Reception, 'Dîner de gala', '2027-02-13 19:30', 'Hôtel Sarakawa', 'Boulevard du Mono, Lomé', 'Black tie — blanc, ivoire et or'],
            ],
            demoGuest: ['Famille Lawson Kodjo', 'Famille Lawson', 3],
            demoToken: config('ouiday.demo_tokens.elegance_or'),
            notes: [['Afi', 'Quelle élégance ! Nous avons hâte de vous voir dire oui.'], ['Komla', 'Tous mes vœux de bonheur, mes amis.']],
        );

        $this->showcase(
            theme: WeddingTheme::JardinFloral,
            groom: ['Edem', 'Kpodar'],
            bride: ['Dela', 'Ayité'],
            date: '2027-04-17',
            welcome: 'Au milieu des fleurs et des gens que nous aimons, nous vous attendons pour célébrer notre amour.',
            story: "Dela tenait un petit stand de fleurs au marché de Bè. Edem est venu acheter un bouquet pour sa mère… puis est revenu chaque samedi pendant trois mois.\n\n"
                .'Sa mère n\'a jamais eu autant de fleurs. Et nous, nous avons trouvé notre jardin.',
            events: [
                [EventType::Dot, 'Cérémonie de la dot', '2027-04-15 16:00', 'Maison familiale Ayité', 'Agoè-Nyivé, Lomé', 'Pagne de la famille'],
                [EventType::Religieux, 'Bénédiction en plein air', '2027-04-17 11:00', 'Jardin de la villa Kpodar', 'Avépozo, Lomé', 'Couleurs pastel'],
                [EventType::Reception, 'Déjeuner champêtre & soirée', '2027-04-17 13:30', 'Jardin de la villa Kpodar', 'Avépozo, Lomé', 'Chic décontracté, chaussures plates conseillées'],
            ],
            demoGuest: ['Ama Gbadoe', 'Tante Ama', 2],
            demoToken: config('ouiday.demo_tokens.jardin_floral'),
            notes: [['Sena', 'Un mariage dans un jardin, c\'est tellement vous !'], ['Kafui', 'Je serai là avec mes plus belles fleurs.']],
        );
    }

    /**
     * @param  array{0:string, 1:string}  $groom  [prénom, nom de famille]
     * @param  array{0:string, 1:string}  $bride
     * @param  array<int, array{0:EventType, 1:string, 2:string, 3:string, 4:string, 5:string}>  $events
     * @param  array{0:string, 1:string, 2:int}  $demoGuest  [nom complet, nom affiché, accompagnants max]
     * @param  array<int, array{0:string, 1:string}>  $notes  mots publics du livre d'or
     */
    private function showcase(WeddingTheme $theme, array $groom, array $bride, string $date, string $welcome, string $story, array $events, array $demoGuest, string $demoToken, array $notes): void
    {
        $wedding = Wedding::create([
            'groom_name' => $groom[0],
            'groom_family' => $groom[1],
            'bride_name' => $bride[0],
            'bride_family' => $bride[1],
            'wedding_date' => $date,
            'theme' => $theme,
            'welcome_message' => $welcome,
            'love_story' => $story,
            'rsvp_deadline' => Carbon::parse($date)->subWeeks(2)->endOfDay(),
            'practical_info' => "Parking disponible sur place.\nMerci d'arriver 20 minutes avant chaque cérémonie.",
            'protocol_name' => 'Elom',
            'protocol_phone' => '97 11 22 33',
            'mobile_money' => [
                ['operator' => 'Flooz', 'number' => '96 00 11 22', 'name' => "{$groom[0]} {$groom[1]}"],
                ['operator' => 'Mixx by Yas', 'number' => '90 00 33 44', 'name' => "{$bride[0]} {$bride[1]}"],
            ],
            'guestbook_enabled' => true,
            'is_active' => true,
        ]);

        $eventIds = collect($events)->map(fn (array $e) => $wedding->events()->create([
            'type' => $e[0],
            'title' => $e[1],
            'starts_at' => $e[2],
            'venue_name' => $e[3],
            'address' => $e[4],
            'dress_code' => $e[5],
        ])->id);

        // L'invité de démonstration (lien fixe de la landing page), en attente de réponse.
        $guest = new Guest([
            'wedding_id' => $wedding->id,
            'full_name' => $demoGuest[0],
            'display_name' => $demoGuest[1],
            'phone' => '90 00 00 0'.$wedding->id,
            'max_companions' => $demoGuest[2],
        ]);
        $guest->token = $demoToken;
        $guest->save();
        $guest->events()->attach($eventIds);

        // Quelques invités confirmés, pour animer le livre d'or.
        foreach ($notes as $i => [$name, $message]) {
            $note = Guest::create([
                'wedding_id' => $wedding->id,
                'full_name' => $name,
                'display_name' => $name,
                'max_companions' => 1,
            ]);
            $note->events()->attach($eventIds);
            $note->respond(RsvpStatus::Confirme, $i % 2, $message, true);
        }
    }
}
