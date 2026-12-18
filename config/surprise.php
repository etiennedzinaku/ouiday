<?php

use App\Support\Surprise\Steps\BalloonsStep;
use App\Support\Surprise\Steps\GiftStep;
use App\Support\Surprise\Steps\HiddenVoiceStep;
use App\Support\Surprise\Steps\MessageStep;
use App\Support\Surprise\Steps\QuizStep;
use App\Support\Surprise\Themes\CielDeLomeTheme;

/*
| Cartes surprises (anniversaire, nouvel an) : prix, offre de lancement,
| ambassadeurs, numéros de paiement. Montants en francs CFA, entiers.
| Référence complète : docs/CARTES-SURPRISES.md.
*/
return [

    // Prix normal d'une carte, sans code.
    'price' => (int) env('SURPRISE_PRICE', 500),

    // Prix avec un code promo, une fois l'offre de lancement terminée.
    'price_with_code' => (int) env('SURPRISE_PRICE_WITH_CODE', 400),

    // Offre de lancement : prix avec un code jusqu'à la fin de cette date (heure de Lomé).
    'launch' => [
        'ends_at' => env('SURPRISE_LAUNCH_ENDS_AT', '2027-01-31 23:59:59'),
        'price_with_code' => (int) env('SURPRISE_LAUNCH_PRICE_WITH_CODE', 250),
    ],

    // Commission de l'ambassadeur par carte payée avec son code.
    'commission' => (int) env('SURPRISE_COMMISSION', 100),

    // Solde minimum pour demander un retrait.
    'withdrawal_minimum' => (int) env('SURPRISE_WITHDRAWAL_MINIMUM', 1000),

    // Numéros qui reçoivent les paiements (format international sans « + »).
    'payment_numbers' => [
        'flooz' => env('SURPRISE_FLOOZ_NUMBER'),
        'tmoney' => env('SURPRISE_TMONEY_NUMBER'),
    ],

    // WhatsApp Business de OuiDay (bouton « Me contacter », blocages).
    'whatsapp_business' => env('SURPRISE_WHATSAPP_BUSINESS', env('OUIDAY_CONTACT_WHATSAPP', '22879721482')),

    // Paiements refusés pour un même numéro avant blocage.
    'max_rejections' => 3,

    // Délai avant d'afficher « Me contacter » sur la page d'attente (minutes).
    'contact_after_minutes' => 120,

    // Photos et vocaux supprimés ce nombre de mois après l'ouverture de la carte.
    'media_retention_months' => 6,

    /*
    | Modules remplis pendant la création, dans l'ordre des questions.
    | Ajouter un module : sa classe ici (voir SurpriseStep).
    */
    'steps' => [
        BalloonsStep::class,
        MessageStep::class,
        HiddenVoiceStep::class,
        QuizStep::class,
        GiftStep::class,
    ],

    // Thèmes proposés (voir SurpriseTheme).
    'themes' => [
        CielDeLomeTheme::class,
    ],

    /*
    | Où vit le destinataire : l'heure d'ouverture et le minuit du nouvel an
    | se calculent dans ce fuseau. Le premier est le choix par défaut.
    */
    'timezones' => [
        'Africa/Lome' => 'Togo',
        'Africa/Porto-Novo' => 'Bénin',
        'Africa/Abidjan' => 'Côte d\'Ivoire',
        'Africa/Accra' => 'Ghana',
        'Europe/Paris' => 'France',
        'Europe/Brussels' => 'Belgique',
        'America/Toronto' => 'Canada (Est)',
        'America/New_York' => 'États-Unis (Est)',
    ],

];
