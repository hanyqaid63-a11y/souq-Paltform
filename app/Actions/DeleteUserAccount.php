<?php

namespace App\Actions;

use App\Models\Admin;
use App\Models\Post;
use App\Models\User;
use App\Support\SecureImageStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DeleteUserAccount
{
    public function __construct(private SecureImageStore $imageStore) {}

    public function handle(Admin $admin, User $user): bool
    {
        Gate::forUser($admin)->authorize('delete', $user);

        $imagePathsByPost = DB::transaction(function () use ($user): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $imagePathsByPost = $lockedUser->posts()
                ->with('images:id,post_id,path')
                ->get(['id', 'user_id'])
                ->mapWithKeys(fn (Post $post): array => [
                    (int) $post->getKey() => $post->images->pluck('path')->all(),
                ])
                ->all();

            $lockedUser->notifications()->delete();
            $lockedUser->deleteOrFail();

            return $imagePathsByPost;
        });

        foreach ($imagePathsByPost as $postId => $paths) {
            $this->reportFailure(fn () => $this->imageStore->deleteFilesForPost($postId, $paths));
        }

        $this->reportFailure(fn () => Storage::disk('public')->deleteDirectory('profiles/'.(int) $user->getKey()));

        return true;
    }

    /**
     * The account is already gone, so one unreadable file must not keep the remaining files online.
     */
    private function reportFailure(callable $cleanup): void
    {
        try {
            $cleanup();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
