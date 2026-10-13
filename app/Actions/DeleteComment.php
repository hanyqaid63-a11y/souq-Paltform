<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteComment
{
    public function handle(User $user, Comment $comment): void
    {
        $comment->loadMissing('post');
        Gate::forUser($user)->authorize('delete', $comment);

        DB::transaction(function () use ($user, $comment): void {
            $lockedComment = Comment::query()
                ->with('post:id,user_id')
                ->lockForUpdate()
                ->findOrFail($comment->getKey());

            Gate::forUser($user)->authorize('delete', $lockedComment);
            $lockedComment->deleteOrFail();
        });
    }
}
