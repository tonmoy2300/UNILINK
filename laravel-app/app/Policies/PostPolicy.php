<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->id === $post->user_id || $user->isAdmin()) {
            return true;
        }

        return $post->club_id && $post->club->isAdministeredBy($user);
    }
}
