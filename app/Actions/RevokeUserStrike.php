<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\User;
use App\Models\UserStrike;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RevokeUserStrike
{
    public function handle(Admin $admin, User $user, string $reason): UserStrike
    {
        $validated = Validator::make(
            ['reason' => trim($reason)],
            ['reason' => ['required', 'string', 'max:2000']],
            [
                'reason.required' => __('validation.comments.removal_reason_required'),
                'reason.max' => __('validation.comments.removal_reason_max'),
            ],
        )->validate();

        return DB::transaction(function () use ($admin, $user, $validated): UserStrike {
            $strike = $user->activeStrikes()->oldest('created_at')->oldest('id')->firstOrFail();

            return $strike->revoke($admin, $validated['reason']);
        });
    }
}
