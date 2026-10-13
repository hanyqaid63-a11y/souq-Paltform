<?php

namespace App\Actions;

use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class ReviewPost
{
    public function handle(Admin $admin, Post $post, PostStatus $status, ?string $reason = null): Post
    {
        $ability = match ($status) {
            PostStatus::Published => 'approve',
            PostStatus::Rejected => 'reject',
            PostStatus::Removed => 'remove',
            PostStatus::Pending => throw new \InvalidArgumentException('A post cannot be reviewed back to pending.'),
        };

        Gate::forUser($admin)->authorize($ability, $post);

        if ($status === PostStatus::Rejected || $status === PostStatus::Removed) {
            $reason = trim((string) $reason);

            $validated = Validator::make(
                ['reason' => $reason],
                ['reason' => ['required', 'string', 'max:2000']],
                [
                    'reason.required' => __('validation.posts.reason_required'),
                    'reason.max' => __('validation.posts.reason_max'),
                ],
            )->validate();
            $reason = $validated['reason'];
        }

        return DB::transaction(function () use ($admin, $post, $status, $reason, $ability): Post {
            $lockedPost = Post::query()
                ->lockForUpdate()
                ->findOrFail($post->getKey());

            Gate::forUser($admin)->authorize($ability, $lockedPost);

            $lockedPost->reviewed_by = $admin->getKey();
            $lockedPost->reviewed_at = now();
            $lockedPost->status = $status;
            $lockedPost->rejection_reason = $status === PostStatus::Published ? null : $reason;
            $lockedPost->published_at = $status === PostStatus::Published
                ? now()
                : $lockedPost->published_at;
            $lockedPost->save();

            return $lockedPost;
        });
    }
}
