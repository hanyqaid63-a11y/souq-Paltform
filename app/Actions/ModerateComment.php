<?php

namespace App\Actions;

use App\Enums\CommentStatus;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\UserStrike;
use App\Notifications\CommentModerationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ModerateComment
{
    public function remove(Admin $admin, Comment $comment, string $reason, bool $issueStrike = true): Comment
    {
        $validated = Validator::make(
            ['reason' => trim($reason)],
            ['reason' => ['required', 'string', 'max:2000']],
            [
                'reason.required' => __('validation.comments.removal_reason_required'),
                'reason.max' => __('validation.comments.removal_reason_max'),
            ],
        )->validate();

        Gate::forUser($admin)->authorize('remove', $comment);

        return DB::transaction(function () use ($admin, $comment, $validated, $issueStrike): Comment {
            $lockedComment = Comment::query()->lockForUpdate()->findOrFail($comment->getKey());
            Gate::forUser($admin)->authorize('remove', $lockedComment);

            if ($lockedComment->status !== CommentStatus::Visible) {
                abort(403, 'Only visible comments can be removed.');
            }

            $lockedComment->status = CommentStatus::Removed;
            $lockedComment->removed_by = $admin->getKey();
            $lockedComment->removed_at = now();
            $lockedComment->removal_reason = $validated['reason'];
            $lockedComment->save();

            if ($issueStrike && $lockedComment->user) {
                $strike = new UserStrike();
                $strike->user_id = $lockedComment->user_id;
                $strike->comment_id = $lockedComment->getKey();
                $strike->issued_by = $admin->getKey();
                $strike->reason = $validated['reason'];
                $strike->comment_body_snapshot = $lockedComment->body;
                $strike->save();

                $lockCount = $lockedComment->user->activeStrikes()->count();
                $lockedComment->user->notify(new CommentModerationNotification(
                    kind: 'comment_removed_with_strike',
                    excerpt: Str::limit($lockedComment->body, 100),
                    reason: $validated['reason'],
                    strikeNumber: $lockCount,
                    strikeLimit: (int) config('souq.moderation.strike_limit', 3),
                ));
            } elseif ($lockedComment->user) {
                $lockedComment->user->notify(new CommentModerationNotification(
                    kind: 'comment_removed_without_strike',
                    reason: $validated['reason'],
                ));
            }

            return $lockedComment;
        });
    }

    public function restore(Admin $admin, Comment $comment, bool $revokeStrike = true): Comment
    {
        Gate::forUser($admin)->authorize('restore', $comment);

        return DB::transaction(function () use ($admin, $comment, $revokeStrike): Comment {
            $lockedComment = Comment::query()->lockForUpdate()->findOrFail($comment->getKey());
            Gate::forUser($admin)->authorize('restore', $lockedComment);

            if ($lockedComment->status !== CommentStatus::Removed) {
                abort(403, 'Only removed comments can be restored.');
            }

            $lockedComment->status = CommentStatus::Visible;
            $lockedComment->removed_by = null;
            $lockedComment->removed_at = null;
            $lockedComment->removal_reason = null;
            $lockedComment->save();

            if ($revokeStrike) {
                $activeStrike = $lockedComment->strikes()->whereNull('revoked_at')->first();
                if ($activeStrike instanceof UserStrike) {
                    $activeStrike->revoke($admin, 'Comment restored');
                }
            }

            return $lockedComment;
        });
    }
}
