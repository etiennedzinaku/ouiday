<?php

/*
| Réglages propres à la plateforme OuiDay.
*/
return [

    // Numéro WhatsApp de contact affiché sur la landing page (format international sans « + »).
    'contact_whatsapp' => env('OUIDAY_CONTACT_WHATSAPP', '22879721482'),

    // Jeton fixe de l'invitation de démonstration (lien « Voir la démo » de la landing page).
    // 32 caractères, comme tous les jetons d'invités.
    'demo_token' => env('OUIDAY_DEMO_TOKEN', 'DEMOkossiELLAouiday2026invitatio'),

];
