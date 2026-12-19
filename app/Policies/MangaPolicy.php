<?php

namespace App\Policies;

use App\Models\Manga;
use App\Models\User;

class MangaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Manga $manga): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Manga $manga): bool
    {
        return $user->isStaff();
    }

    /** Moving a manga to the trash is restricted to Super Admins. */
    public function delete(User $user, Manga $manga): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user, Manga $manga): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Manga $manga): bool
    {
        return $user->isSuperAdmin();
    }
}
