<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class UserPolicy
{
    public function viewAny(Authenticatable $actor): bool
    {
        return $actor instanceof Admin;
    }

    public function view(Authenticatable $actor, User $user): bool
    {
        return $actor instanceof Admin;
    }

    public function update(Authenticatable $actor, User $user): bool
    {
        return $actor instanceof Admin;
    }

    public function block(Authenticatable $actor, User $user): bool
    {
        return $actor instanceof Admin && ! $user->isBlocked();
    }

    public function unblock(Authenticatable $actor, User $user): bool
    {
        return $actor instanceof Admin && $user->isBlocked();
    }

    public function delete(Authenticatable $actor, User $user): bool
    {
        return $actor instanceof Admin;
    }
}
