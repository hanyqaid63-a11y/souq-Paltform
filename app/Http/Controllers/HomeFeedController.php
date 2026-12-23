<?php

namespace App\Http\Controllers;

use App\Enums\EgyptGovernorate;
use App\Enums\PostStatus;
use App\Models\HomeBanner;
use App\Models\PlatformAdvertisement;
use App\Models\Post;
use App\Models\SiteBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeFeedController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', Rule::enum(EgyptGovernorate::class)],
        ]);
        $searchTerm = trim($validated['q'] ?? '');
        $selectedGovernorate = $validated['governorate'] ?? '';

        $posts = Post::query()
            ->select(['id', 'user_id', 'caption', 'governorate', 'published_at'])
            ->where('status', PostStatus::Published->value)
            ->whereNotNull('published_at')
            ->when($searchTerm !== '', fn ($query) => $query->where('caption', 'like', '%'.$searchTerm.'%'))
            ->when($selectedGovernorate !== '', fn ($query) => $query->where('governorate', $selectedGovernorate))
            ->with([
                'user:id,name,avatar_path',
                'images:id,post_id,path,width,height,size_bytes,sort_order',
            ])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        $homeBanners = HomeBanner::query()
            ->where('is_active', true)
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->whereNotNull('alt_text')
            ->where('alt_text', '!=', '')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(HomeBanner::MAX_SLIDES)
            ->get(['id', 'image_path', 'alt_text']);
        $siteLogoPath = SiteBranding::query()->whereKey(1)->value('logo_path');
        $siteLogoUrl = filled($siteLogoPath)
            ? Storage::disk('public')->url($siteLogoPath)
            : null;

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

        return view('home', [
            'homeBanners' => $homeBanners,
            'platformAdvertisements' => $platformAdvertisements,
            'posts' => $posts,
            'searchTerm' => $searchTerm,
            'selectedGovernorate' => $selectedGovernorate,
            'governorates' => EgyptGovernorate::options(),
            'siteLogoUrl' => $siteLogoUrl,
        ]);
    }
}
