<?php

namespace App\Actions;

use App\Enums\CommentStatus;
use App\Models\Admin;
use App\Models\Comment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class ModerateComment
{
    public function remove(Admin $admin, Comment $comment, string $reason): Comment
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

        return DB::transaction(function () use ($admin, $comment, $validated): Comment {
            $lockedComment = Comment::query()->lockForUpdate()->findOrFail($comment->getKey());
            Gate::forUser($admin)->authorize('remove', $lockedComment);

            $lockedComment->status = CommentStatus::Removed;
            $lockedComment->removed_by = $admin->getKey();
            $lockedComment->removed_at = now();
            $lockedComment->removal_reason = $validated['reason'];
            $lockedComment->save();

            return $lockedComment;
        });
    }

    public function restore(Admin $admin, Comment $comment): Comment
    {
        Gate::forUser($admin)->authorize('restore', $comment);

        return DB::transaction(function () use ($admin, $comment): Comment {
            $lockedComment = Comment::query()->lockForUpdate()->findOrFail($comment->getKey());
            Gate::forUser($admin)->authorize('restore', $lockedComment);

            $lockedComment->status = CommentStatus::Visible;
            $lockedComment->removed_by = null;
            $lockedComment->removed_at = null;
            $lockedComment->removal_reason = null;
            $lockedComment->save();

            return $lockedComment;
        });
    }
}
