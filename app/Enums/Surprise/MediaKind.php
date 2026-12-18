<?php

namespace App\Enums\Surprise;

/** Type de fichier attaché à une carte. */
enum MediaKind: string
{
    case Photo = 'photo';

    /** Vocal caché de l'expéditeur. */
    case Voice = 'voice';

    /** Réponse vocale du destinataire. */
    case Reply = 'reply';
}
