<?php

namespace App\Enums;

/**
 * Comment se joue le jeu des mariés.
 */
enum QuizMode: string
{
    /** Le jour J : questions sur grand écran, chacun répond en direct depuis son invitation. */
    case JourJ = 'jour_j';

    /** Avant le mariage, en bas de l'invitation : réponses secrètes, résultats pour le couple seulement. */
    case Invitation = 'invitation';

    public function label(): string
    {
        return match ($this) {
            self::JourJ => 'Le jour J, sur grand écran',
            self::Invitation => 'Avant le mariage, sur l\'invitation',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::JourJ => 'Un animateur projette les questions dans la salle ; les invités répondent en direct, table contre table.',
            self::Invitation => 'En bas de leur invitation, les invités répondent à vos questions sans voir les bonnes réponses. Vous seuls découvrez qui vous connaît le mieux.',
        };
    }
}
