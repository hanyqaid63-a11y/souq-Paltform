<?php

namespace App\Filament\Resources\LegalPages\RelationManagers;

use App\Models\LegalPageRevision;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->columns([
                TextColumn::make('version')->sortable(),
                TextColumn::make('title'),
                TextColumn::make('editedByAdmin.name')->label('Edited by'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View revision')
                    ->modalHeading(fn (LegalPageRevision $record): string => 'Revision '.$record->version)
                    ->modalContent(fn (LegalPageRevision $record): View => view('filament.legal-pages.revision', [
                        'revision' => $record,
                    ]))
                    ->modalSubmitAction(false),
            ]);
    }
}
