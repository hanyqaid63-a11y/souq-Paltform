<?php

namespace App\Filament\Resources\Posts\RelationManagers;

use App\Filament\Resources\Comments\Actions\CommentActions;
use App\Models\Comment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user:id,name,email'))
            ->columns([
                TextColumn::make('user.name')->label('Commenter'),
                TextColumn::make('user.email')->label('Email'),
                TextColumn::make('body')->label('Comment')->wrap(),
                TextColumn::make('status')
                    ->state(fn (Comment $record): string => $record->status->value)
                    ->badge()
                    ->color(fn (string $state): string => $state === 'visible' ? 'success' : 'danger'),
                TextColumn::make('created_at')->label('Submitted')->dateTime('M j, Y H:i')->sortable(),
            ])
            ->recordActions([
                CommentActions::remove(),
                CommentActions::restore(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([20, 50, 100])
            ->defaultPaginationPageOption(20);
    }
}
