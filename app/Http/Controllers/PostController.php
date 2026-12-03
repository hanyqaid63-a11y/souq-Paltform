<?php

namespace App\Http\Controllers;

use App\Actions\CreatePost;
use App\Actions\DeletePost;
use App\Enums\PostStatus;
use App\Http\Requests\StorePostRequest;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Post $post, Request $request): View
    {
        abort_unless($post->status === PostStatus::Published && $post->published_at !== null, 404);

        if ($request->user() === null && ! $request->session()->has('url.intended')) {
            $request->session()->put('url.intended', route('posts.show', $post));
        }

        $post->load(['user:id,name,avatar_path', 'images:id,post_id,path,width,height,size_bytes,sort_order']);

        return view('posts.show', compact('post'));
    }

    public function create(): View
    {
        return view('posts.create');
    }

    public function store(StorePostRequest $request, CreatePost $createPost): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $post = $createPost->handle($user, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.post_submitted'),
                'post' => [
                    'id' => $post->getKey(),
                    'status' => __('ui.post_status_pending'),
                ],
            ], 201);
        }

        return redirect()
            ->route('my-posts')
            ->with('status', __('ui.post_submitted'));
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $posts = Post::query()
            ->whereBelongsTo($user)
            ->with(['images', 'reviewer:id,name'])
            ->withCount('contactClicks')
            ->addSelect([
                'unique_interested_users_count' => PostContactClick::query()
                    ->selectRaw('COUNT(DISTINCT clicker_id)')
                    ->whereColumn('post_contact_clicks.post_id', 'posts.id'),
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(10);

        return view('posts.index', compact('posts'));
    }

    public function destroy(Request $request, Post $post, DeletePost $deletePost): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $deletePost->handle($user, $post);

        return redirect()
            ->route('my-posts')
            ->with('status', __('ui.post_deleted'));
    }
}
