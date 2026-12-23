<?php

namespace App\Actions;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Support\SecureImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreatePost
{
    public function __construct(private SecureImageStore $imageStore) {}

    /**
     * @param  array{caption: string, governorate: string, images: array<int, UploadedFile>}  $attributes
     */
    public function handle(User $user, array $attributes): Post
    {
        $inspections = [];

        foreach ($attributes['images'] as $index => $image) {
            $inspections[] = $this->imageStore->inspect($image, $index);
        }

        $postId = null;
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $attributes, $inspections, &$postId, &$storedPaths): Post {
                $lockedUser = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user->getKey());

                if ($lockedUser->isBlocked()) {
                    throw ValidationException::withMessages([
                        'caption' => __('ui.blocked_post_error'),
                    ]);
                }

                $dayStart = now('Africa/Cairo')
                    ->startOfDay()
                    ->setTimezone((string) config('app.timezone'));
                $postCount = Post::query()
                    ->whereBelongsTo($lockedUser)
                    ->where('created_at', '>=', $dayStart)
                    ->where('created_at', '<', $dayStart->copy()->addDay())
                    ->count();

                if ($postCount >= (int) config('souq.posts.per_day')) {
                    throw ValidationException::withMessages([
                        'caption' => __('ui.daily_post_limit', [
                            'limit' => (int) config('souq.posts.per_day'),
                        ]),
                    ]);
                }

                $post = new Post;
                $post->caption = $attributes['caption'];
                $post->governorate = $attributes['governorate'];
                $post->status = PostStatus::Published;
                $post->published_at = now();
                $lockedUser->posts()->save($post);
                $postId = (int) $post->getKey();

                foreach ($attributes['images'] as $index => $image) {
                    $storedImage = $this->imageStore->store(
                        $image,
                        $postId,
                        $inspections[$index],
                    );
                    $storedPaths[] = $storedImage['path'];

                    $post->images()->create([
                        'path' => $storedImage['path'],
                        'width' => $storedImage['width'],
                        'height' => $storedImage['height'],
                        'size_bytes' => $storedImage['size_bytes'],
                        'sort_order' => $index,
                    ]);
                }

                return $post->load(['images', 'user']);
            });
        } catch (Throwable $exception) {
            if ($postId !== null && $storedPaths !== []) {
                try {
                    $this->imageStore->deleteFilesForPost($postId, $storedPaths);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }
}
