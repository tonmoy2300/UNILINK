<?php

namespace App\Policies;

use App\Models\Competition;
use App\Models\User;

class CompetitionPolicy
{
    public function delete(User $user, Competition $competition): bool
    {
        return $user->id === $competition->organizer_id || $user->isAdmin();
    }

    public function close(User $user, Competition $competition): bool
    {
        return $user->id === $competition->organizer_id || $user->isAdmin();
    }
}
