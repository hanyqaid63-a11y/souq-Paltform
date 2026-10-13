<?php

namespace App\Actions;

use App\Models\Post;
use App\Models\User;
use App\Support\SecureImageStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeletePost
{
    public function __construct(private SecureImageStore $imageStore) {}

    public function handle(User $user, Post $post): void
    {
        Gate::forUser($user)->authorize('delete', $post);

        $paths = DB::transaction(function () use ($user, $post): array {
            $lockedPost = Post::query()
                ->lockForUpdate()
                ->with('images:id,post_id,path')
                ->findOrFail($post->getKey());

            Gate::forUser($user)->authorize('delete', $lockedPost);

            $paths = $lockedPost->images->pluck('path')->all();
            $lockedPost->deleteOrFail();

            return $paths;
        });

        $this->imageStore->deleteFilesForPost((int) $post->getKey(), $paths);
    }
}
