<?php

namespace Database\Seeders;

use App\Enums\EventType;
use App\Enums\RsvpStatus;
use App\Enums\UserRole;
use App\Enums\WeddingTheme;
use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Mariage de démonstration complet : Kossi & Ella, à Lomé.
 * Sert aussi d'invitation de démo sur la landing page.
 *
 * Les numéros de téléphone sont fictifs.
 */
class DemoWeddingSeeder extends Seeder
{
    public function run(): void
    {
        $couple = User::factory()->create([
            'name' => 'Kossi & Ella',
            'email' => 'kossi.ella@ouiday.tg',
            'phone' => '90 11 22 33',
            'role' => UserRole::Couple,
        ]);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'groom_name' => 'Kossi',
            'bride_name' => 'Ella',
            'slug' => 'kossi-et-ella',
            'wedding_date' => '2026-12-19',
            'theme' => WeddingTheme::RoyalKente,
            'welcome_message' => "C'est avec une immense joie que nous vous invitons à célébrer notre union. "
                .'Votre présence à nos côtés rendra ce jour encore plus beau.',
            'love_story' => "Tout a commencé en 2019, sur les bancs de l'Université de Lomé, autour d'un exposé "
                ."d'économie que ni l'un ni l'autre n'avait vraiment préparé. Un plat d'akoumé partagé à Bè, "
                .'des fous rires sur la plage de Lomé au coucher du soleil, et beaucoup de patience pendant '
                ."les années où Kossi travaillait à Kara.\n\n"
                .'Un soir de décembre, sous les lumières du Boulevard du 13 Janvier, Kossi a posé un genou à terre. '
                .'Ella a dit oui avant même la fin de la question. Aujourd\'hui, nous voulons écrire la suite avec vous.',
            'rsvp_deadline' => Carbon::parse('2026-12-05 23:59:59'),
            'is_active' => true,

            'groom_family' => 'Amouzou',
            'bride_family' => 'Lawson',

            'practical_info' => "Un parking gardé est disponible à l'Hôtel 2 Février.\n"
                ."La réception est réservée aux adultes : merci de votre compréhension.\n"
                ."Merci d'arriver 30 minutes avant la bénédiction nuptiale.\n"
                .'Les photos sont les bienvenues, sauf pendant la cérémonie à la cathédrale.',
            'protocol_name' => 'Edem',
            'protocol_phone' => '97 88 99 00',

            'mobile_money' => [
                ['operator' => 'Flooz', 'number' => '96 12 34 56', 'name' => 'Kossi Amouzou'],
                ['operator' => 'Mixx by Yas', 'number' => '90 65 43 21', 'name' => 'Ella Lawson'],
            ],
            'gift_message' => "Votre présence est notre plus beau cadeau.\n"
                .'Pour ceux qui souhaitent nous gâter, ou qui nous suivront de loin, voici nos numéros.',

            'guestbook_enabled' => true,

            // Accueil le jour J : PIN fixe pour la démonstration (à changer en production).
            'checkin_pin' => '123456',
        ]);

        // Lien « Accueil » fixe pour la démonstration (24 caractères).
        $wedding->forceFill(['checkin_key' => 'DEMOaccueilKossiElla2026'])->save();

        // Les 4 temps forts du mariage, du jeudi au samedi.
        $events = collect([
            'dot' => [
                'type' => EventType::Dot,
                'title' => 'Cérémonie de la dot',
                'starts_at' => '2026-12-17 15:00',
                'venue_name' => 'Domicile de la famille Amouzou',
                'address' => 'Quartier Bè-Kpota, Lomé',
                'dress_code' => 'Tenue traditionnelle — pagne kente bienvenu',
            ],
            'mairie' => [
                'type' => EventType::Mairie,
                'title' => 'Mariage civil',
                'starts_at' => '2026-12-18 10:00',
                'venue_name' => 'Mairie de Lomé',
                'address' => 'Boulevard du 13 Janvier, Lomé',
                'dress_code' => 'Tenue de ville élégante',
            ],
            'religieux' => [
                'type' => EventType::Religieux,
                'title' => 'Bénédiction nuptiale',
                'starts_at' => '2026-12-19 10:00',
                'venue_name' => 'Cathédrale du Sacré-Cœur de Lomé',
                'address' => 'Rue du Commerce, Lomé',
                'dress_code' => 'Tenue de cérémonie',
            ],
            'reception' => [
                'type' => EventType::Reception,
                'title' => 'Dîner & soirée dansante',
                'starts_at' => '2026-12-19 19:30',
                'venue_name' => 'Hôtel 2 Février',
                'address' => 'Place de l\'Indépendance, Lomé',
                'dress_code' => 'Chic — touches dorées appréciées',
            ],
        ])->map(fn (array $data) => $wedding->events()->create($data));

        // [nom complet, nom affiché, téléphone, accompagnants max, statut,
        //  accompagnants confirmés, ouverte il y a N jours (null = jamais),
        //  message aux mariés, événements]
        $all = ['dot', 'mairie', 'religieux', 'reception'];
        $ceremonies = ['religieux', 'reception'];

        $tables = ['Table 1 · Baobab', 'Table 2 · Iroko', 'Table 3 · Karité', 'Table 4 · Néré', 'Table 5 · Fromager'];

        $guests = [
            ['Famille Mensah Kodjo', 'Famille Mensah', '90 12 34 56', 3, RsvpStatus::EnAttente, 0, null, null, $all],
            ['Afi Lawson', 'Afi', '91 23 45 67', 1, RsvpStatus::Confirme, 1, 12, 'Félicitations mes chéris ! Que Dieu bénisse votre union 🙏', $all],
            ['Yawa Agbodjan', 'Tante Yawa', '92 34 56 78', 2, RsvpStatus::Confirme, 2, 14, 'Akpé ! Toute la famille sera là.', $all],
            ['Komla Amouzou', 'Komla', '93 45 67 89', 0, RsvpStatus::Confirme, 0, 10, null, $ceremonies],
            ['Sena Kpodar', 'Sena', '96 56 78 90', 1, RsvpStatus::Confirme, 0, 9, 'Trop hâte de danser avec vous !', $ceremonies],
            ['Edem Ayité', 'Edem', '97 67 89 01', 1, RsvpStatus::Confirme, 1, 8, null, ['mairie', 'religieux', 'reception']],
            ['Famille Agbeko', 'Famille Agbeko', '98 78 90 12', 4, RsvpStatus::Confirme, 3, 11, 'Nous serons très honorés de partager ce moment.', $all],
            ['Kafui Johnson', 'Kafui', '99 89 01 23', 0, RsvpStatus::Confirme, 0, 6, null, $ceremonies],
            ['Elom d\'Almeida', 'Elom', '90 98 76 54', 1, RsvpStatus::Confirme, 1, 5, 'Bravo Kossi, tu as trouvé la perle rare 😄', $ceremonies],
            ['Dela Tchala', 'Dela', '91 87 65 43', 0, RsvpStatus::Confirme, 0, 4, null, ['reception']],
            ['Esi Adjovi', 'Esi', '92 76 54 32', 1, RsvpStatus::Decline, 0, 7, 'Je serai à Paris à cette période, mais je pense fort à vous ❤️', $ceremonies],
            ['Mawuli Kouassi', 'Mawuli', '93 65 43 21', 0, RsvpStatus::Decline, 0, 6, 'Désolé, mission à Abidjan. Tous mes vœux de bonheur !', ['reception']],
            ['Famille Hounkpati', 'Famille Hounkpati', '96 54 32 10', 2, RsvpStatus::Decline, 0, 3, null, $ceremonies],
            ['Akossiwa Dogbé', 'Akossiwa', '97 43 21 09', 0, RsvpStatus::Decline, 0, 2, 'Je serai de cœur avec vous.', ['religieux']],
            ['Kodjo Fiagan', 'Kodjo', '98 32 10 98', 1, RsvpStatus::EnAttente, 0, 3, null, $ceremonies],
            ['Ama Gbadoe', 'Ama', '99 21 09 87', 0, RsvpStatus::EnAttente, 0, 1, null, ['reception']],
            ['Yao Sossou', 'Yao', '90 10 20 30', 2, RsvpStatus::EnAttente, 0, null, null, $ceremonies],
            ['Selom Akakpo', 'Selom', '91 20 30 40', 0, RsvpStatus::EnAttente, 0, null, null, ['reception']],
            ['Koffi Atsu', 'Tonton Koffi', '92 30 40 50', 1, RsvpStatus::EnAttente, 0, null, null, $all],
            ['Abla Ekoué', 'Abla', '93 40 50 60', 0, RsvpStatus::EnAttente, 0, null, null, $ceremonies],
        ];

        foreach ($guests as $i => [$fullName, $displayName, $phone, $max, $status, $companions, $openedDaysAgo, $message, $eventKeys]) {
            $guest = new Guest([
                'wedding_id' => $wedding->id,
                'full_name' => $fullName,
                'display_name' => $displayName,
                'phone' => $phone,
                'max_companions' => $max,
            ]);

            // Le premier invité porte le jeton fixe de l'invitation de démo.
            if ($i === 0) {
                $guest->token = config('ouiday.demo_tokens.royal_kente');
            }

            $openedAt = $openedDaysAgo === null ? null : now()->subDays($openedDaysAgo)->setTime(rand(7, 22), rand(0, 59));

            $isConfirmed = $status === RsvpStatus::Confirme;

            $guest->forceFill([
                'rsvp_status' => $status,
                'companions_count' => $companions,
                'message_to_couple' => $message,
                // Les confirmés ayant laissé un mot ont accepté le livre d'or.
                'message_is_public' => $isConfirmed && $message !== null,
                'invitation_opened_at' => $openedAt,
                // Réponse donnée quelques heures après l'ouverture.
                'responded_at' => $status === RsvpStatus::EnAttente ? null : $openedAt?->copy()->addHours(rand(1, 30)),
                // Tables nommées d'après des arbres du Togo.
                'table_name' => $isConfirmed || $i === 0 ? $tables[$i % count($tables)] : null,
            ])->save();

            $guest->events()->attach($events->only($eventKeys)->pluck('id'));
        }
    }
}
