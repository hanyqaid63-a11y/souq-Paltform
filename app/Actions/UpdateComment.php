<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateComment
{
    public function handle(User $user, Comment $comment, string $body): Comment
    {
        $comment->loadMissing('post');
        Gate::forUser($user)->authorize('update', $comment);

        return DB::transaction(function () use ($user, $comment, $body): Comment {
            $lockedComment = Comment::query()
                ->with('post:id,user_id')
                ->lockForUpdate()
                ->findOrFail($comment->getKey());

            Gate::forUser($user)->authorize('update', $lockedComment);
            $lockedComment->body = $body;
            $lockedComment->save();

            return $lockedComment->load(['user:id,name,avatar_path', 'post:id,user_id']);
        });
    }
}
