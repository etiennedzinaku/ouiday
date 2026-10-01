<?php

namespace App\Policies;

use App\Models\Guest;
use App\Models\User;

/**
 * Droits sur un invité : l'admin, ou le couple propriétaire du mariage.
 * Empêche un couple d'accéder aux invités d'un autre mariage en
 * modifiant un identifiant dans l'URL.
 */
class GuestPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Guest $guest): bool
    {
        return $this->owns($user, $guest);
    }

    public function update(User $user, Guest $guest): bool
    {
        return $this->owns($user, $guest);
    }

    public function delete(User $user, Guest $guest): bool
    {
        return $this->owns($user, $guest);
    }

    private function owns(User $user, Guest $guest): bool
    {
        return $user->isCouple() && $guest->wedding()->value('user_id') === $user->id;
    }
}
