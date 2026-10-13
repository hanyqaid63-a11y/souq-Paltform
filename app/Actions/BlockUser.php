<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlockUser
{
    public function handle(Authenticatable $administrator, User $user, string $reason): User
    {
        $reason = trim($reason);
        Validator::make(
            ['reason' => $reason],
            ['reason' => ['required', 'string', 'max:500']],
        )->validate();

        return DB::transaction(function () use ($administrator, $user, $reason): User {
            $user = $this->lockAccount($user);
            Gate::forUser($administrator)->authorize('block', $user);

            $user->blocked_at = now();
            $user->blocked_reason = $reason;
            $user->blocked_by = $administrator->getKey();
            $user->remember_token = Str::random(60);
            $user->save();

            $user->moderationLogs()->create([
                'admin_id' => $administrator->getKey(),
                'action' => 'blocked',
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $user;
        });
    }

    private function lockAccount(User $user): User
    {
        $lockedUser = User::query()
            ->whereKey($user->getKey())
            ->lockForUpdate()
            ->first();

        if (! $lockedUser instanceof User) {
            throw ValidationException::withMessages([
                'user' => 'The account is no longer available.',
            ]);
        }

        return $lockedUser;
    }
}
