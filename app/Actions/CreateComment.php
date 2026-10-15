<?php

namespace App\Actions;

use App\Enums\CommentStatus;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\CommentReplyNotification;
use App\Notifications\NewCommentNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateComment
{
    public function handle(User $user, Post $post, string $body, ?Comment $replyTo = null): Comment
    {
        Gate::forUser($user)->authorize('create', [Comment::class, $post]);

        return DB::transaction(function () use ($user, $post, $body, $replyTo): Comment {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedPost = Post::query()->lockForUpdate()->findOrFail($post->getKey());
            Gate::forUser($lockedUser)->authorize('create', [Comment::class, $lockedPost]);

            $lockedParent = $replyTo === null
                ? null
                : Comment::query()->lockForUpdate()->findOrFail($replyTo->getKey());

            if ($lockedParent !== null) {
                abort_unless(
                    $lockedParent->post_id === $lockedPost->getKey()
                        && $lockedParent->parent_id === null
                    && $lockedParent->status === CommentStatus::Visible,
                    404,
                );
            }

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
                'parent_id' => $lockedParent?->getKey(),
                'user_id' => $lockedUser->getKey(),
                'body' => $body,
            ]);

            if ($lockedParent !== null) {
                if ($lockedParent->user_id !== $lockedUser->getKey()) {
                    $lockedParent->user()->firstOrFail()->notify(new CommentReplyNotification(
                        commenterName: $lockedUser->name,
                        replyBody: $comment->body,
                        parentCommentBody: $lockedParent->body,
                        postId: (int) $lockedPost->getKey(),
                        postCaption: $lockedPost->caption,
                        replyCreatedAt: $comment->created_at->toIso8601String(),
                    ));
                }
            } elseif ($lockedPost->user_id !== $lockedUser->getKey()) {
                $owner = User::query()->findOrFail($lockedPost->user_id);
                $commentCreatedAt = $comment->created_at->toIso8601String();

                $owner->notify(new NewCommentNotification(
                    commentBody: $comment->body,
                    commenterName: $lockedUser->name,
                    postId: (int) $lockedPost->getKey(),
                    postCaption: $lockedPost->caption,
                    commentCreatedAt: $commentCreatedAt,
                ));

                $notificationBody = implode("\n", [
                    'Commenter: '.$lockedUser->name,
                    'Post #'.$lockedPost->getKey().': '.Str::limit($lockedPost->caption, 160),
                    'Comment: '.$comment->body,
                    'Date: '.$comment->created_at->timezone('Africa/Cairo')->format('M j, Y H:i'),
                ]);

                Admin::query()->each(function (Admin $admin) use ($lockedPost, $notificationBody): void {
                    FilamentNotification::make()
                        ->title('New comment on a post')
                        ->body($notificationBody)
                        ->actions([
                            Action::make('view')
                                ->label('View post')
                                ->url(route('posts.show', $lockedPost).'#comments')
                                ->markAsRead(),
                        ])
                        ->sendToDatabase($admin);
                });
            }

            return $comment;
        });
    }
}
