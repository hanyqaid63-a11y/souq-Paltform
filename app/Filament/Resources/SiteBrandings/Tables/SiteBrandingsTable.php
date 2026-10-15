<?php

namespace App\Filament\Resources\SiteBrandings\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;

class SiteBrandingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Current logo')
                    ->disk('public')
                    ->height(64)
                    ->placeholder('Text logo'),
            ])
            ->recordActions([
                EditAction::make()->label('Manage site logo'),
            ]);
    }
}
