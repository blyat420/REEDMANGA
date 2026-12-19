<?php

namespace App\Policies;

use App\Models\CommunityPost;
use App\Models\User;

class CommunityPostPolicy
{
    /** Readers may delete their own posts from the public site. */
    public function delete(User $user, CommunityPost $post): bool
    {
        return $user->id === $post->user_id;
    }

    /** Moderation (approve / hide / delete any post) from the admin. */
    public function moderate(User $user, ?CommunityPost $post = null): bool
    {
        return $user->isStaff();
    }
}
