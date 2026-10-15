<?php

namespace App\Http\Controllers;

use App\Models\SiteBranding;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $logoPath = SiteBranding::query()->whereKey(1)->value('logo_path');
        $logoExtension = is_string($logoPath) ? strtolower(pathinfo($logoPath, PATHINFO_EXTENSION)) : null;
        $logoMimeType = match ($logoExtension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/svg+xml',
        };
        $logoUrl = filled($logoPath)
            ? Storage::disk('public')->url($logoPath)
            : asset('pwa-icon.svg');

        return response()->json([
            'id' => '/',
            'name' => 'سوق',
            'short_name' => 'سوق',
            'description' => 'منصة سوق للمشترين والبائعين.',
            'lang' => 'ar',
            'dir' => 'rtl',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f7f3eb',
            'theme_color' => '#c28a2c',
            'icons' => [
                [
                    'src' => $logoUrl,
                    'sizes' => '192x192 512x512',
                    'type' => $logoMimeType,
                    'purpose' => 'any',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json; charset=utf-8')
            ->header('Cache-Control', 'no-cache');
    }
}
