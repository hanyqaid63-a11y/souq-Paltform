<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlockUser
{
    public function handle(User $administrator, User $user, string $reason): User
    {
        $reason = trim($reason);
        Validator::make(
            ['reason' => $reason],
            ['reason' => ['required', 'string', 'max:500']],
        )->validate();

        return DB::transaction(function () use ($administrator, $user, $reason): User {
            [$administrator, $user] = $this->lockAccounts($administrator, $user);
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

    /**
     * @return array{User, User}
     */
    private function lockAccounts(User $administrator, User $user): array
    {
        $accounts = User::query()
            ->whereKey([$administrator->getKey(), $user->getKey()])
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (User $account): int => (int) $account->getKey());

        $administrator = $accounts->get((int) $administrator->getKey());
        $user = $accounts->get((int) $user->getKey());

        if (! $administrator instanceof User || ! $user instanceof User) {
            throw ValidationException::withMessages([
                'user' => 'The account is no longer available.',
            ]);
        }

        return [$administrator, $user];
    }
}
