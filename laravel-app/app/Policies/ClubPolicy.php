<?php

namespace App\Policies;

use App\Models\Club;
use App\Models\User;

class ClubPolicy
{
    public function manage(User $user, Club $club): bool
    {
        return $user->isAdmin() || $club->isAdministeredBy($user);
    }

    public function postAnnouncement(User $user, Club $club): bool
    {
        return $this->manage($user, $club);
    }

    public function delete(User $user, Club $club): bool
    {
        return $user->isAdmin() || $club->admins()->where('user_id', $user->id)->where('role', 'owner')->exists();
    }

    public function manageRoles(User $user, Club $club): bool
    {
        return $user->isAdmin() || $club->admins()->where('user_id', $user->id)->where('role', 'owner')->exists();
    }
}
