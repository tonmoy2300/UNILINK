<?php

namespace App\Policies;

use App\Models\BloodRequest;
use App\Models\User;

class BloodRequestPolicy
{
    public function update(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->id === $bloodRequest->requester_id;
    }

    public function delete(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->id === $bloodRequest->requester_id || $user->isAdmin();
    }

    public function respond(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->id !== $bloodRequest->requester_id && $bloodRequest->status === 'open';
    }
}
