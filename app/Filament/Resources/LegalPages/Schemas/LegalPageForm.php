<?php

namespace App\Filament\Resources\LegalPages\Schemas;

use App\Models\LegalPage;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LegalPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('version')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('updated_by_admin_id')
                    ->label('Last updated by')
                    ->formatStateUsing(fn (?LegalPage $record): string => $record?->updatedByAdmin?->name ?? '—')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('updated_at')
                    ->label('Last updated at')
                    ->formatStateUsing(fn (?LegalPage $record): string => $record?->updated_at?->format('Y-m-d H:i') ?? '—')
                    ->disabled()
                    ->dehydrated(false),
                Toggle::make('is_published')
                    ->label('Published'),
                RichEditor::make('content')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
