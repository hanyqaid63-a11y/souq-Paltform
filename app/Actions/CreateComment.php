<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CreateComment
{
    public function handle(User $user, Post $post, string $body): Comment
    {
        Gate::forUser($user)->authorize('create', [Comment::class, $post]);

        return DB::transaction(function () use ($user, $post, $body): Comment {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedPost = Post::query()->lockForUpdate()->findOrFail($post->getKey());
            Gate::forUser($lockedUser)->authorize('create', [Comment::class, $lockedPost]);

            $dayStart = now('Africa/Cairo')
                ->startOfDay()
                ->setTimezone((string) config('app.timezone'));
            $commentsToday = Comment::query()
                ->whereBelongsTo($lockedUser)
                ->where('created_at', '>=', $dayStart)
                ->where('created_at', '<', $dayStart->copy()->addDay())
                ->count();

            if ($commentsToday >= (int) config('souq.comments.per_day')) {
                throw ValidationException::withMessages([
                    'body' => __('ui.comment_daily_limit', [
                        'limit' => (int) config('souq.comments.per_day'),
                    ]),
                ]);
            }

            $duplicateExists = Comment::query()
                ->whereBelongsTo($lockedUser)
                ->whereBelongsTo($lockedPost)
                ->where('body', $body)
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'body' => __('ui.comment_duplicate'),
                ]);
            }

            $comment = $lockedPost->comments()->create([
                'user_id' => $lockedUser->getKey(),
                'body' => $body,
            ]);

            if ($lockedPost->user_id !== $lockedUser->getKey()) {
                User::query()
                    ->findOrFail($lockedPost->user_id)
                    ->notify(new NewCommentNotification(
                        commentBody: $comment->body,
                        commenterName: $lockedUser->name,
                    ));
            }

            return $comment;
        });
    }
}
