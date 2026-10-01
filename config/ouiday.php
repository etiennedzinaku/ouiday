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
    ],

];
