<?php

namespace App\Filament\Pages;

use App\Models\PlatformAdvertisement;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PlatformAdvertisementPerformance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Ad performance';

    protected static ?string $title = 'Advertisement performance';

    protected static string|\UnitEnum|null $navigationGroup = 'Site content';

    protected string $view = 'filament.pages.platform-advertisement-performance';

    /**
     * @return array{advertisements: Collection<int, PlatformAdvertisement>, totalClicks: int}
     */
    protected function getViewData(): array
    {
        $advertisements = PlatformAdvertisement::query()
            ->withCount('clicks')
            ->orderBy('side')
            ->orderBy('sort_order')
            ->get();

        return [
            'advertisements' => $advertisements,
            'totalClicks' => $advertisements->sum('clicks_count'),
        ];
    }
}
