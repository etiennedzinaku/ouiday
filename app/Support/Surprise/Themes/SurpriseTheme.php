<?php

namespace App\Support\Surprise\Themes;

use App\Enums\Surprise\Occasion;

/**
 * Thème de carte surprise : un décor et une mise en scène des modules.
 * Ajouter un thème = une classe qui implémente cette interface, son
 * fichier JS de carte, et une ligne dans config/surprise.php.
 */
interface SurpriseTheme
{
    public function key(): string;

    public function label(): string;

    /** Une phrase qui donne envie, sur l'écran de choix. */
    public function tagline(): string;

    /** Occasions pour lesquelles le thème est proposé. */
    public function occasions(): array;

    /**
     * Ordre des modules de la carte pour cette occasion. Les modules de
     * contenu (photos, quiz...) n'apparaissent que s'ils ont été remplis.
     *
     * @return list<string>
     */
    public function steps(Occasion $occasion): array;
}
