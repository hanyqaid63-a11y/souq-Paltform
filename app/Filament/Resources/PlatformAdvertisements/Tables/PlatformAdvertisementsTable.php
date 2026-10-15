<?php

namespace App\Filament\Resources\PlatformAdvertisements\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlatformAdvertisementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('public')
                    ->height(64),
                TextColumn::make('side')
                    ->label('Side')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('sort_order')
                    ->label('Slot'),
                TextColumn::make('whatsapp_number')
                    ->label('Advertiser WhatsApp number')
                    ->placeholder('-')
                    ->copyable(),
                TextColumn::make('clicks_count')
                    ->label('WhatsApp opens')
                    ->counts('clicks')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()->label('Manage advertisement'),
            ]);
    }
}
