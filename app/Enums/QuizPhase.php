<?php

namespace App\Enums;

/**
 * Étapes du jeu des mariés, affichées sur l'écran de la salle. L'animateur
 * avance d'une étape à l'autre avec un seul bouton « Suivant ».
 */
enum QuizPhase: string
{
    /** Avant la première question : les invités se préparent. */
    case Accueil = 'accueil';

    /** Une question est posée, le chrono tourne. */
    case Question = 'question';

    /** La bonne réponse est révélée. */
    case Reponse = 'reponse';

    /** Classement des joueurs et des tables. */
    case Classement = 'classement';

    /** Partie terminée : le podium. */
    case Fin = 'fin';
}
