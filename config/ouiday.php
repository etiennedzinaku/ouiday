<?php

/*
| Réglages propres à la plateforme OuiDay.
*/
return [

    // Numéro WhatsApp de contact affiché sur la landing page (format international sans « + »).
    'contact_whatsapp' => env('OUIDAY_CONTACT_WHATSAPP', '22879721482'),

    // Jetons fixes des invitations de démonstration, un par thème (liens de la
    // landing page). 32 caractères, comme tous les jetons d'invités.
    'demo_tokens' => [
        'royal_kente' => 'DEMOkossiELLAouiday2026invitatio',
        'elegance_or' => 'DEMOyaoAKOSSIWAouiday2026invitat',
        'jardin_floral' => 'DEMOedemDELAouiday2026invitation',
        'moka_champagne' => 'DEMOmawuliSENAouiday2027invitati',
        'wax_ankara' => 'DEMOkoffiABLAouiday2027invitatio',
        'nuit_royale' => 'DEMOselomYAYRAouiday2027invitati',
        'baraka' => 'DEMOibrahimAICHAouiday2027invita',
        'portrait' => 'DEMOelomESIouiday2027invitationd',
        'bogolan' => 'DEMOkodjoviABLAVIouiday2027invit',
        'adinkra' => 'DEMOkwameEFUAouiday2027invitatio',
        'epure' => 'DEMOjoelNADEGEouiday2027invitati',
        'lome_tropical' => 'DEMOkokouAFIWAouiday2027invitati',
    ],

    /*
    | Formules (prix en francs CFA). Le nombre d'invités compte les
    | invitations (une famille = une invitation), pas les personnes.
    | null = illimité.
    */
    'plans' => [
        'essentiel' => [
            'label' => 'Essentiel',
            'price' => (int) env('OUIDAY_PRICE_ESSENTIEL', 25000),
            'max_guests' => 100,
            'tagline' => 'Pour un mariage intime.',
            'features' => [
                'Jusqu\'à 100 invitations personnelles',
                'Tous les thèmes et styles',
                'Réponses, relances et rappels WhatsApp',
                'Billets QR et accueil le jour J',
            ],
        ],
        'premium' => [
            'label' => 'Premium',
            'price' => (int) env('OUIDAY_PRICE_PREMIUM', 45000),
            'max_guests' => 300,
            'tagline' => 'Le choix de la plupart des couples.',
            'highlight' => true,
            'features' => [
                'Jusqu\'à 300 invitations personnelles',
                'Tout l\'Essentiel',
                'Plan de tables et album photo partagé',
                'Musique, couleurs personnalisées, anglais',
            ],
        ],
        'prestige' => [
            'label' => 'Prestige',
            'price' => (int) env('OUIDAY_PRICE_PRESTIGE', 75000),
            'max_guests' => null,
            'tagline' => 'Les grands mariages, sans limite.',
            'features' => [
                'Invitations illimitées',
                'Tout le Premium',
                'Mise en place de votre invitation par notre équipe',
                'Assistance prioritaire sur WhatsApp le jour J',
            ],
        ],
    ],

    // Version d'essai (avant paiement) : tout est disponible, avec ce nombre d'invitations au plus.
    'trial_max_guests' => (int) env('OUIDAY_TRIAL_MAX_GUESTS', 10),

    /*
    | Paiement Mobile Money.
    | - simulation : aucun argent n'est débité, pour tester le parcours
    |   tant que le site n'est pas en ligne ;
    | - fedapay : paiement réel (T-Money, Flooz, cartes) via FedaPay.
    */
    'payments' => [
        'provider' => env('OUIDAY_PAYMENT_PROVIDER', 'simulation'),

        'fedapay' => [
            'secret_key' => env('FEDAPAY_SECRET_KEY'),
            // sandbox ou live.
            'environment' => env('FEDAPAY_ENVIRONMENT', 'sandbox'),
        ],
    ],

    // Corbeille des invités : suppression définitive après ce nombre de jours.
    'trash_days' => 30,

    // Accès « Accueil » mémorisé sur le téléphone après saisie du code PIN (heures).
    'checkin_remember_hours' => 36,

    // Nombre d'appareils différents à partir duquel un lien est signalé comme transféré.
    'shared_link_devices' => 3,

];
