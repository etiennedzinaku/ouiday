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
 * Une invitation vitrine par thème, pour les présenter depuis la page
 * d'accueil et le choix du thème.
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

        $this->showcase(
            theme: WeddingTheme::MokaChampagne,
            groom: ['Mawuli', 'Akakpo'],
            bride: ['Sena', 'Dossou'],
            date: '2027-05-22',
            welcome: 'Avec une immense joie, nous vous invitons à partager le jour où nous dirons oui.',
            story: "Un café renversé sur une chemise blanche, un matin pluvieux à Tokoin. Sena s'est excusée mille fois, Mawuli a demandé son numéro « pour la facture du pressing ».\n\n"
                .'La facture n\'est jamais arrivée. La demande en mariage, si.',
            events: [
                [EventType::Mairie, 'Mariage civil', '2027-05-21 10:00', 'Mairie de Lomé', 'Boulevard du 13 Janvier, Lomé', 'Tenue de ville'],
                [EventType::Religieux, 'Bénédiction nuptiale', '2027-05-22 10:00', 'Cathédrale du Sacré-Cœur', 'Rue du Commerce, Lomé', 'Beige, moka et champagne'],
                [EventType::Reception, 'Réception', '2027-05-22 19:00', 'Salle Le Pélican', 'Kodjoviakopé, Lomé', 'Tenue de soirée'],
            ],
            demoGuest: ['Famille Amegah', 'Famille Amegah', 3],
            demoToken: config('ouiday.demo_tokens.moka_champagne'),
            notes: [['Dzifa', 'Le plus beau des couples, la plus belle des palettes !'], ['Kossi', 'Toutes nos félicitations, on sera là.']],
        );

        $this->showcase(
            theme: WeddingTheme::WaxAnkara,
            groom: ['Koffi', 'Adjanohoun'],
            bride: ['Abla', 'Gbeasor'],
            date: '2027-06-12',
            welcome: 'Sortez vos plus beaux pagnes : on se marie, et on veut danser avec vous jusqu\'au bout de la nuit !',
            story: "Abla vendait du wax au grand marché d'Adawlato. Koffi cherchait un pagne pour l'anniversaire de sa mère. Il est reparti avec trois pagnes… et le numéro de la vendeuse.\n\n"
                .'Depuis, sa mère a la plus belle garde-robe du quartier. Et nous, un amour haut en couleurs.',
            events: [
                [EventType::Dot, 'Cérémonie de la dot', '2027-06-10 15:00', 'Maison familiale Gbeasor', 'Bè-Kpota, Lomé', 'Pagne de la famille'],
                [EventType::Religieux, 'Bénédiction nuptiale', '2027-06-12 10:00', 'Temple Évangélique de Tokoin', 'Tokoin, Lomé', 'Wax obligatoire !'],
                [EventType::Reception, 'Grande fête', '2027-06-12 18:00', 'Espace Ocean Light', 'Baguida, Lomé', 'Couleurs vives, chaussures de danse'],
            ],
            demoGuest: ['Famille Kpogo', 'Famille Kpogo', 4],
            demoToken: config('ouiday.demo_tokens.wax_ankara'),
            notes: [['Akouvi', 'J\'ai déjà mon pagne, prêts pour la piste !'], ['Mensah', 'Que la fête soit aussi belle que vous deux.']],
        );

        $this->showcase(
            theme: WeddingTheme::NuitRoyale,
            groom: ['Selom', 'Ahadji'],
            bride: ['Yayra', 'Komlan'],
            date: '2027-07-24',
            welcome: 'Sous les étoiles de Lomé, nous vous convions à la plus belle nuit de notre vie.',
            story: "Un concert en plein air au bord de la lagune, une coupure de courant, et un ciel soudain rempli d'étoiles. Selom a dit : « C'est le moment de te dire que tu me plais. »\n\n"
                .'Le courant est revenu une heure plus tard. Nous, on ne s\'est plus quittés.',
            events: [
                [EventType::Mairie, 'Mariage civil', '2027-07-24 11:00', 'Mairie de Golfe 1', 'Bè, Lomé', 'Tenue de ville'],
                [EventType::Reception, 'Dîner de gala', '2027-07-24 20:00', 'Hôtel 2 Février', 'Place de l\'Indépendance, Lomé', 'Black tie, bleu nuit et or'],
            ],
            demoGuest: ['Famille Tossou', 'Famille Tossou', 2],
            demoToken: config('ouiday.demo_tokens.nuit_royale'),
            notes: [['Edem', 'Une nuit étoilée pour un couple qui brille !'], ['Afua', 'Nous serons là, sur notre trente-et-un.']],
        );

        $this->showcase(
            theme: WeddingTheme::Baraka,
            groom: ['Ibrahim', 'Ouro-Agouda'],
            bride: ['Aïcha', 'Tchagnao'],
            date: '2027-03-20',
            welcome: 'Par la grâce d\'Allah, nous avons la joie de vous inviter à célébrer notre union. Votre présence et vos prières nous honoreront.',
            story: "Nos familles se connaissent depuis toujours, à Sokodé. Nous nous sommes retrouvés à Lomé pour nos études, loin de chez nous, et c'est là que tout a commencé.\n\n"
                .'Avec la bénédiction de nos parents, nous unissons aujourd\'hui nos vies.',
            events: [
                [EventType::Religieux, 'Nikah', '2027-03-20 10:00', 'Grande Mosquée de Sokodé', 'Centre-ville, Sokodé', 'Tenue traditionnelle, épaules couvertes'],
                [EventType::Reception, 'Walima', '2027-03-20 13:00', 'Concession familiale Tchagnao', 'Komah, Sokodé', 'Tenue de fête'],
            ],
            demoGuest: ['Famille Bawa', 'Famille Bawa', 3],
            demoToken: config('ouiday.demo_tokens.baraka'),
            notes: [['Fatima', 'Barakallahu lakuma wa baraka alaykuma !'], ['Moussa', 'Qu\'Allah bénisse votre foyer.']],
            greeting: 'بارك الله لكما',
            city: 'Sokodé · Togo',
            extra: [
                'blessing_text' => 'Et parmi Ses signes, Il a créé de vous, pour vous, des épouses pour que vous viviez en tranquillité avec elles, et Il a mis entre vous de l\'affection et de la bonté.',
                'blessing_source' => 'Sourate Ar-Rûm · 30:21',
                'show_hijri_date' => true,
            ],
        );

        $this->showcase(
            theme: WeddingTheme::Portrait,
            groom: ['Elom', 'Abalo'],
            bride: ['Esi', 'Koudjo'],
            date: '2027-08-14',
            welcome: 'Une photo vaut mille mots. Celle-ci dit simplement : nous nous marions, et nous voulons vous y voir.',
            story: "Esi photographiait les mariages, Elom était témoin au mariage de son meilleur ami. Elle lui a demandé de sourire pour la photo de groupe. Il a souri… et ne s'est plus arrêté.\n\n"
                .'Cette fois, c\'est elle qui sera devant l\'objectif.',
            events: [
                [EventType::Religieux, 'Cérémonie', '2027-08-14 15:00', 'Église Saint-Esprit', 'Bè, Lomé', 'Tenue de cérémonie'],
                [EventType::Reception, 'Réception', '2027-08-14 19:30', 'Villa Koudjo', 'Avédji, Lomé', 'Chic'],
            ],
            demoGuest: ['Famille Adzoh', 'Famille Adzoh', 2],
            demoToken: config('ouiday.demo_tokens.portrait'),
            notes: [['Yao', 'Vous êtes déjà dignes d\'une couverture de magazine !'], ['Ablavi', 'Hâte de voir vos photos de ce jour.']],
        );

        $this->showcase(
            theme: WeddingTheme::Bogolan,
            groom: ['Kodjovi', 'Atsu'],
            bride: ['Ablavi', 'Dogbe'],
            date: '2027-09-18',
            welcome: 'Nos racines nous ont unis, nos familles nous bénissent : venez célébrer avec nous.',
            story: "Kodjovi restaurait de vieux tissus traditionnels, Ablavi en faisait des robes. Leur première commande commune : une toile bogolan pour un défilé à Kara.\n\n"
                .'Depuis, ils tissent leur histoire à quatre mains.',
            events: [
                [EventType::Dot, 'Cérémonie de la dot', '2027-09-16 15:00', 'Maison familiale Dogbe', 'Kpalimé', 'Tenue traditionnelle'],
                [EventType::Reception, 'Fête de mariage', '2027-09-18 17:00', 'Domaine des Cascades', 'Kpimé, Kpalimé', 'Terre, ocre et blanc'],
            ],
            demoGuest: ['Famille Agbodjan', 'Famille Agbodjan', 3],
            demoToken: config('ouiday.demo_tokens.bogolan'),
            notes: [['Komi', 'Un mariage qui sent bon nos traditions !'], ['Dela', 'Mes vœux les plus chaleureux à vous deux.']],
            city: 'Kpalimé · Togo',
        );

        $this->showcase(
            theme: WeddingTheme::Adinkra,
            groom: ['Kwame', 'Mensah'],
            bride: ['Efua', 'Agbenyega'],
            date: '2027-10-09',
            welcome: 'Osram ne nsoromma : comme la lune et l\'étoile, nous avons choisi de briller ensemble. Venez célébrer notre union.',
            story: "Kwame vient d'Accra, Efua d'Aného. Ils se sont rencontrés à la frontière, chacun pressé de passer de l'autre côté.\n\n"
                .'Ils ont finalement choisi de rester du même côté : celui de l\'amour.',
            events: [
                [EventType::Dot, 'Cérémonie traditionnelle', '2027-10-07 14:00', 'Maison familiale Agbenyega', 'Aného', 'Kente et pagne traditionnel'],
                [EventType::Religieux, 'Bénédiction nuptiale', '2027-10-09 10:00', 'Église Méthodiste d\'Aného', 'Aného', 'Tenue de cérémonie'],
                [EventType::Reception, 'Réception', '2027-10-09 18:00', 'Hôtel Oasis', 'Aného', 'Noir, rouge et or'],
            ],
            demoGuest: ['Famille Owusu', 'Famille Owusu', 2],
            demoToken: config('ouiday.demo_tokens.adinkra'),
            notes: [['Kofi', 'Akwaaba ! Two countries, one love.'], ['Ama', 'Que vos deux familles n\'en fassent plus qu\'une.']],
            greeting: 'Akwaaba !',
            city: 'Aného · Togo',
        );

        $this->showcase(
            theme: WeddingTheme::Epure,
            groom: ['Joël', 'Hounkpati'],
            bride: ['Nadège', 'Kudawoo'],
            date: '2027-11-13',
            welcome: 'Simplement : nous nous marions. Et nous aimerions beaucoup que vous soyez là.',
            story: 'Deux architectes, un même projet, des mois à dessiner des lignes droites. La plus belle, finalement, est celle qui nous a menés l\'un vers l\'autre.',
            events: [
                [EventType::Mairie, 'Mariage civil', '2027-11-13 11:00', 'Mairie de Lomé', 'Boulevard du 13 Janvier, Lomé', 'Blanc ou noir'],
                [EventType::Reception, 'Dîner', '2027-11-13 19:00', 'Galerie Kaj', 'Bè-Château, Lomé', 'Élégance sobre'],
            ],
            demoGuest: ['Famille Ahiable', 'Famille Ahiable', 2],
            demoToken: config('ouiday.demo_tokens.epure'),
            notes: [['Rodrigue', 'Sobre, élégant, à votre image. Félicitations !'], ['Linda', 'J\'ai hâte !']],
        );

        $this->showcase(
            theme: WeddingTheme::LomeTropical,
            groom: ['Kokou', 'Amenyo'],
            bride: ['Afiwa', 'Lawson'],
            date: '2027-12-18',
            welcome: 'Les pieds dans le sable, le cœur au bord de l\'océan : venez fêter notre mariage à la plage !',
            story: "Un dimanche à la plage d'Avépozo, un ballon perdu, une course dans les vagues. Kokou l'a rattrapé, Afiwa a rattrapé Kokou.\n\n"
                .'Nous revenons sur cette plage pour nous dire oui, face à l\'océan.',
            events: [
                [EventType::Religieux, 'Cérémonie sur la plage', '2027-12-18 16:00', 'Plage d\'Avépozo', 'Avépozo, Lomé', 'Lin, blanc et pieds nus'],
                [EventType::Reception, 'Soirée au bord de l\'eau', '2027-12-18 19:00', 'Hôtel Coco Beach', 'Baguida, Lomé', 'Tenue légère et colorée'],
            ],
            demoGuest: ['Famille Ekoué', 'Famille Ekoué', 3],
            demoToken: config('ouiday.demo_tokens.lome_tropical'),
            notes: [['Elinam', 'Un mariage à la plage, le rêve !'], ['Kafui', 'J\'apporte mes lunettes de soleil.']],
        );
    }

    /**
     * @param  array{0:string, 1:string}  $groom  [prénom, nom de famille]
     * @param  array{0:string, 1:string}  $bride
     * @param  array<int, array{0:EventType, 1:string, 2:string, 3:string, 4:string, 5:string}>  $events
     * @param  array{0:string, 1:string, 2:int}  $demoGuest  [nom complet, nom affiché, accompagnants max]
     * @param  array<int, array{0:string, 1:string}>  $notes  mots publics du livre d'or
     * @param  string  $city  lieu affiché sous la date
     * @param  array<string, mixed>  $extra  champs propres à la vitrine (verset, date hégirienne...)
     */
    private function showcase(WeddingTheme $theme, array $groom, array $bride, string $date, string $welcome, string $story, array $events, array $demoGuest, string $demoToken, array $notes, ?string $greeting = null, string $city = 'Lomé · Togo', array $extra = []): void
    {
        // Rejouable : une vitrine déjà créée n'est pas dupliquée.
        if (Guest::withTrashed()->where('token', $demoToken)->exists()) {
            return;
        }

        $wedding = Wedding::create([
            'groom_name' => $groom[0],
            'groom_family' => $groom[1],
            'bride_name' => $bride[0],
            'bride_family' => $bride[1],
            'wedding_date' => $date,
            'city' => $city,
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
            'local_greeting' => $greeting,
            'is_active' => true,
        ] + $extra);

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
