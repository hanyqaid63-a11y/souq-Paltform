<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UnblockUser
{
    public function handle(Authenticatable $administrator, User $user, ?string $reason = null): User
    {
        $reason = filled($reason) ? trim($reason) : null;
        Validator::make(
            ['reason' => $reason],
            ['reason' => ['nullable', 'string', 'max:500']],
        )->validate();

        return DB::transaction(function () use ($administrator, $user, $reason): User {
            $user = $this->lockAccount($user);
            Gate::forUser($administrator)->authorize('unblock', $user);

            $user->blocked_at = null;
            $user->blocked_reason = null;
            $user->blocked_by = null;
            $user->save();

            $user->moderationLogs()->create([
                'admin_id' => $administrator->getKey(),
                'action' => 'unblocked',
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
