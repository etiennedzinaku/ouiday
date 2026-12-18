<?php

namespace App\Support\Surprise\Steps;

use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use Closure;

/**
 * Module de carte surprise que l'expéditeur remplit pendant la création
 * (photos, message, vocal, quiz, cadeau). Chaque module est indépendant :
 * en ajouter un = une classe qui implémente cette interface, sa vue de
 * création, son fichier JS de carte, et une ligne dans config/surprise.php.
 */
interface SurpriseStep
{
    /** Clé du module, aussi utilisée pour ranger ses données dans content. */
    public function key(): string;

    /** Nom court affiché dans le récapitulatif. */
    public function label(): string;

    /** Question posée à l'expéditeur (« :name » = prénom du destinataire). */
    public function question(): string;

    /** Occasions où le module est proposé. */
    public function occasions(): array;

    /** Un module facultatif a un bouton « Passer ». */
    public function isOptional(): bool;

    /** Règles de validation des données saisies (clés relatives au module). */
    public function rules(): array;

    /** Messages d'erreur clairs, en français, pour ces règles. */
    public function messages(): array;

    /** Vue Blade de l'écran de création. */
    public function builderView(): string;

    /** Le module a-t-il été rempli ? */
    public function isFilled(SurpriseCard $card): bool;

    /**
     * Données envoyées à la carte du destinataire, rien de plus.
     *
     * @param  Closure(SurpriseCardMedia): string  $mediaUrl  adresse d'une photo ou d'un vocal
     */
    public function publicPayload(SurpriseCard $card, Closure $mediaUrl): array;

    /** Résumé pour le récapitulatif (« 3 photos »), ou null si vide. */
    public function summary(SurpriseCard $card): ?string;
}
