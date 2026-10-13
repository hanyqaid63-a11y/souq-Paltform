<?php

namespace App\Filament\Resources\PostContactClicks\Pages;

use App\Filament\Resources\PostContactClicks\PostContactClickResource;
use Filament\Resources\Pages\ListRecords;

class ManagePostContactClicks extends ListRecords
{
    protected static string $resource = PostContactClickResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
