<?php

namespace App\Filament\Resources\HomeBanners\Tables;

use App\Models\HomeBanner;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class HomeBannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Banner image')
                    ->disk('public')
                    ->height(64),
                TextColumn::make('alt_text')
                    ->label('Alternative text')
                    ->placeholder('-'),
                TextColumn::make('sort_order')
                    ->label('Display order')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()->label('Manage banner'),
                DeleteAction::make()
                    ->label('Delete banner')
                    ->after(function (HomeBanner $record): void {
                        $imagePath = $record->image_path;

                        if (! is_string($imagePath) || preg_match('~\Ahome-banners/[^/]+\z~D', $imagePath) !== 1) {
                            return;
                        }

                        DB::afterCommit(function () use ($imagePath): void {
                            $disk = Storage::disk('public');

                            if ($disk->exists($imagePath) && ! $disk->delete($imagePath)) {
                                throw new RuntimeException('Unable to delete the home banner image.');
                            }
                        });
                    }),
            ])
            ->reorderable('sort_order');
    }
}
