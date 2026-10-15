<?php

namespace App\Filament\Resources\SiteBrandings\Pages;

use App\Filament\Resources\SiteBrandings\SiteBrandingResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteBrandings extends ListRecords
{
    protected static string $resource = SiteBrandingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
