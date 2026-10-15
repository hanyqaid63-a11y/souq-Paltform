<?php

namespace App\Filament\Resources\PlatformAdvertisements\Pages;

use App\Filament\Resources\PlatformAdvertisements\PlatformAdvertisementResource;
use Filament\Resources\Pages\ListRecords;

class ListPlatformAdvertisements extends ListRecords
{
    protected static string $resource = PlatformAdvertisementResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
