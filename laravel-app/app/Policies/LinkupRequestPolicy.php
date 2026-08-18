<?php

namespace App\Policies;

use App\Models\LinkupRequest;
use App\Models\User;

class LinkupRequestPolicy
{
    public function update(User $user, LinkupRequest $linkupRequest): bool
    {
        return $user->id === $linkupRequest->user_id;
    }

    public function delete(User $user, LinkupRequest $linkupRequest): bool
    {
        return $user->id === $linkupRequest->user_id || $user->isAdmin();
    }

    public function respond(User $user, LinkupRequest $linkupRequest): bool
    {
        return $user->id !== $linkupRequest->user_id && $linkupRequest->status === 'open';
    }
}
