<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $administrator): bool
    {
        return $administrator->is_admin;
    }

    public function view(User $administrator, User $user): bool
    {
        return $administrator->is_admin;
    }

    public function update(User $administrator, User $user): bool
    {
        return $administrator->is_admin;
    }

    public function block(User $administrator, User $user): bool
    {
        return $administrator->is_admin
            && ! $administrator->isBlocked()
            && ! $administrator->is($user)
            && ! $user->is_admin
            && ! $user->isBlocked();
    }

    public function unblock(User $administrator, User $user): bool
    {
        return $administrator->is_admin
            && ! $administrator->isBlocked()
            && ! $administrator->is($user)
            && ! $user->is_admin
            && $user->isBlocked();
    }

    public function delete(User $administrator, User $user): bool
    {
        if (! $administrator->is_admin || $administrator->is($user)) {
            return false;
        }

        if (! $user->is_admin) {
            return true;
        }

        return User::query()->where('is_admin', true)->count() > 1;
    }
}
