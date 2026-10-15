<?php

namespace App\Http\Controllers;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\HomeBanner;
use App\Models\Post;
use Illuminate\View\View;

class HomeFeedController extends Controller
{
    public function __invoke(): View
    {
        $posts = Post::query()
            ->select(['id', 'user_id', 'caption', 'published_at'])
            ->where('status', PostStatus::Published->value)
            ->whereNotNull('published_at')
            ->with([
                'user:id,name,avatar_path',
                'images:id,post_id,path,width,height,size_bytes,sort_order',
            ])
            ->withCount([
                'comments as visible_comments_count' => fn ($query) => $query
                    ->where('status', CommentStatus::Visible->value),
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10);

        $homeBanner = HomeBanner::query()
            ->whereKey(1)
            ->where('is_active', true)
            ->whereNotNull('image_path')
            ->first();

        return view('home', compact('homeBanner', 'posts'));
    }
}
