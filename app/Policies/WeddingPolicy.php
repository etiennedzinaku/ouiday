<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wedding;

/**
 * Droits sur les mariages.
 * - L'admin peut tout faire.
 * - Le couple peut consulter son propre mariage et gérer ses invités,
 *   mais ne modifie ni le thème, ni les événements, ni l'activation.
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
        return $this->owns($user, $wedding);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Wedding $wedding): bool
    {
        return false;
    }

    public function delete(User $user, Wedding $wedding): bool
    {
        return false;
    }

    /** Ajouter, modifier, importer, exporter les invités. */
    public function manageGuests(User $user, Wedding $wedding): bool
    {
        return $this->owns($user, $wedding);
    }

    private function owns(User $user, Wedding $wedding): bool
    {
        return $user->isCouple() && $wedding->user_id === $user->id;
    }
}
