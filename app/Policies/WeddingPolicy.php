<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wedding;

/**
 * Droits sur les mariages.
 * - L'admin peut tout faire.
 * - Le couple et son organisateur (wedding planner) gèrent l'invitation :
 *   textes, thème, programme, invités.
 * - Seul l'admin met une invitation hors ligne ou enregistre un paiement
 *   reçu à la main (« administer »).
 */
class WeddingPolicy
{
    /** L'admin passe toutes les vérifications. */
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Wedding $wedding): bool
    {
        return $this->manages($user, $wedding);
    }

    /** Créer un mariage depuis son espace : les organisateurs (les couples passent par l'inscription). */
    public function create(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function update(User $user, Wedding $wedding): bool
    {
        return $this->manages($user, $wedding);
    }

    public function delete(User $user, Wedding $wedding): bool
    {
        return false;
    }

    /** Ajouter, modifier, importer, exporter les invités. */
    public function manageGuests(User $user, Wedding $wedding): bool
    {
        return $this->manages($user, $wedding);
    }

    /** Mise hors ligne, formule offerte ou payée en espèces : admin uniquement. */
    public function administer(User $user, Wedding $wedding): bool
    {
        return false;
    }

    /** Créer le compte de connexion du couple : l'organisateur du mariage. */
    public function manageCoupleAccount(User $user, Wedding $wedding): bool
    {
        return $user->isOrganizer() && $wedding->organizer_id === $user->id;
    }

    private function manages(User $user, Wedding $wedding): bool
    {
        return ($user->isCouple() && $wedding->user_id === $user->id)
            || ($user->isOrganizer() && $wedding->organizer_id === $user->id);
    }
}
