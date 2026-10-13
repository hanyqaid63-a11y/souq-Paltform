<?php

namespace App\Http\Controllers;

use App\Actions\CreatePost;
use App\Actions\DeletePost;
use App\Http\Requests\StorePostRequest;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function create(): View
    {
        return view('posts.create');
    }

    public function store(StorePostRequest $request, CreatePost $createPost): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $post = $createPost->handle($user, $request->validated());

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
