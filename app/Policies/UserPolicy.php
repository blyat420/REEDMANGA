<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isStaff();
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->isStaff();
    }

    /**
     * Activate / deactivate an account.
     * - Nobody can deactivate themselves.
     * - Admins may only manage reader accounts.
     * - Super Admins may manage anyone except the last active Super Admin.
     */
    public function updateStatus(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }
        if ($actor->isSuperAdmin()) {
            return ! ($target->isSuperAdmin() && $target->is_active && self::activeSuperAdminCount() <= 1);
        }

        return $actor->role === User::ROLE_ADMIN && $target->role === User::ROLE_USER;
    }

    /** Role changes: Super Admin only, never on their own account, and never leaving zero Super Admins. */
    public function changeRole(User $actor, User $target): bool
    {
        if (! $actor->isSuperAdmin() || $actor->is($target)) {
            return false;
        }

        return ! ($target->isSuperAdmin() && self::activeSuperAdminCount() <= 1);
    }

    private static function activeSuperAdminCount(): int
    {
        return User::where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->count();
    }
}
