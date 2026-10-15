<?php

namespace App\Http\Controllers;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\HomeBanner;
use App\Models\PlatformAdvertisement;
use App\Models\Post;
use App\Models\SiteBranding;
use Illuminate\Support\Facades\Storage;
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
            ->select('home_banners.*')
            ->selectSub(
                SiteBranding::query()->select('logo_path')->whereKey(1),
                'site_logo_path',
            )
            ->whereKey(1)
            ->first();
        $siteLogoPath = $homeBanner?->site_logo_path;
        $siteLogoUrl = filled($siteLogoPath)
            ? Storage::disk('public')->url($siteLogoPath)
            : null;

        if (! $homeBanner?->is_active || blank($homeBanner->image_path)) {
            $homeBanner = null;
        }

        $platformAdvertisements = PlatformAdvertisement::query()
            ->where('is_active', true)
            ->whereNotNull('image_path')
            ->whereNotNull('alt_text')
            ->where('alt_text', '!=', '')
            ->whereNotNull('whatsapp_number')
            ->where('whatsapp_number', '!=', '')
            ->orderBy('side')
            ->orderBy('sort_order')
            ->get(['id', 'side', 'sort_order', 'image_path', 'alt_text', 'description', 'whatsapp_number']);

        $leftAdvertisements = $platformAdvertisements->where('side', 'left')->values();
        $rightAdvertisements = $platformAdvertisements->where('side', 'right')->values();

        return view('home', compact('homeBanner', 'leftAdvertisements', 'platformAdvertisements', 'posts', 'rightAdvertisements', 'siteLogoUrl'));
    }
}
