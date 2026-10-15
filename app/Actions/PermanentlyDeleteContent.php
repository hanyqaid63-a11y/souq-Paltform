<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Support\SecureImageStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PermanentlyDeleteContent
{
    public function __construct(private SecureImageStore $imageStore) {}

    public function handle(Admin $admin, Post|Comment $content): void
    {
        Gate::forUser($admin)->authorize('forceDelete', $content);

        if ($content instanceof Post) {
            $this->deletePost($admin, $content);

            return;
        }

        DB::transaction(function () use ($admin, $content): void {
            $comment = Comment::query()
                ->lockForUpdate()
                ->findOrFail($content->getKey());

            Gate::forUser($admin)->authorize('forceDelete', $comment);
            $comment->deleteOrFail();
        });
    }

    private function deletePost(Admin $admin, Post $post): void
    {
        $imagePaths = DB::transaction(function () use ($admin, $post): array {
            $lockedPost = Post::query()
                ->lockForUpdate()
                ->with('images:id,post_id,path')
                ->findOrFail($post->getKey());

            Gate::forUser($admin)->authorize('forceDelete', $lockedPost);
            $imagePaths = $lockedPost->images->pluck('path')->all();
            $lockedPost->deleteOrFail();

            return $imagePaths;
        });

        $this->imageStore->deleteFilesForPost((int) $post->getKey(), $imagePaths);
    }
}
