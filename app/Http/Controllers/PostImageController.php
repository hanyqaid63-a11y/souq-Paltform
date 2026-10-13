<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\PostImage;
use App\Models\User;
use App\Support\SecureImageStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PostImageController extends Controller
{
    public function show(PostImage $postImage, SecureImageStore $imageStore): BinaryFileResponse
    {
        $postImage->loadMissing('post:id,user_id,status');
        $post = $postImage->post;

        if ($post->status !== PostStatus::Published) {
            $user = Auth::guard('web')->user();
            abort_unless(
                $user instanceof User && Gate::forUser($user)->allows('viewImage', $post),
                404,
            );
        }

        return $this->fileResponse(
            $postImage,
            $imageStore,
            $post->status === PostStatus::Published,
        );
    }

    public function supervisor(PostImage $postImage, SecureImageStore $imageStore): BinaryFileResponse
    {
        $postImage->loadMissing('post:id,user_id,status');
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 404);
        Gate::forUser($admin)->authorize('viewImage', $postImage->post);

        return $this->fileResponse($postImage, $imageStore, false);
    }

    private function fileResponse(
        PostImage $image,
        SecureImageStore $imageStore,
        bool $isPublic,
    ): BinaryFileResponse {
        $path = $imageStore->absolutePathFor($image);
        abort_if($path === null, 404);

        $response = response()->file($path, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => $isPublic
                ? 'public, max-age=31536000, immutable'
                : 'private, no-store',
        ]);

        if (! $isPublic) {
            $response->setPrivate();
        }

        return $response;
    }
}
