<?php

namespace App\Policies;

use App\Models\BloodResponse;
use App\Models\User;

class BloodResponsePolicy
{
    public function consent(User $user, BloodResponse $bloodResponse): bool
    {
        return $user->id === $bloodResponse->donor_id || $user->id === $bloodResponse->bloodRequest->requester_id;
    }
}
