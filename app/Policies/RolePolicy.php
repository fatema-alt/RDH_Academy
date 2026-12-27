<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission('security.roles.view|security.roles.manage|roles.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission('security.roles.manage|roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        if (!$user->hasAnyPermission('security.roles.manage|roles.manage')) {
            return false;
        }

        // Only super-admin can modify the super-admin role
        if ($role->slug === 'super-admin' && !$user->hasRole('super-admin')) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Role $role): bool
    {
        if (!$user->hasAnyPermission('security.roles.manage|roles.manage')) {
            return false;
        }

        return !$role->is_system && $role->slug !== 'super-admin';
    }
}
