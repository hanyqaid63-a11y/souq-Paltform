<?php

namespace App\Filament\Pages;

use App\Models\PlatformAdvertisement;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PlatformAdvertisementPerformance extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Ad performance';

    protected static ?string $title = 'Advertisement performance';

    protected static string|\UnitEnum|null $navigationGroup = 'Site content';

    protected string $view = 'filament.pages.platform-advertisement-performance';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                PlatformAdvertisement::query()
                    ->withCount('clicks')
                    ->orderBy('side')
                    ->orderBy('sort_order'),
            )
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Image')
                    ->state(fn (PlatformAdvertisement $record): ?string => $record->image_url)
                    ->imageSize(56),
                TextColumn::make('side')
                    ->label('Placement')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->description(fn (PlatformAdvertisement $record): string => 'Slot '.$record->sort_order)
                    ->sortable(),
                TextColumn::make('whatsapp_number')
                    ->label('Advertiser')
                    ->placeholder('Not set')
                    ->searchable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('clicks_count')
                    ->label('WhatsApp opens')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Visible',
                        0 => 'Hidden',
                    ]),
            ])
            ->defaultSort('side')
            ->paginated([10, 25, 50]);
    }
}
