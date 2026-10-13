<?php

namespace App\Filament\Resources\Comments\Actions;

use App\Actions\ModerateComment;
use App\Models\Admin;
use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;

class CommentActions
{
    public static function remove(): Action
    {
        return Action::make('remove')
            ->label('Remove')
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (Comment $record): bool => $record->status->value === 'visible')
            ->authorize(fn (Comment $record): bool => auth('admin')->user()?->can('remove', $record) ?? false)
            ->schema([
                Textarea::make('reason')
                    ->label('Removal reason')
                    ->required()
                    ->maxLength(2000),
            ])
            ->action(fn (Comment $record, array $data, ModerateComment $moderateComment): Comment => $moderateComment->remove(
                self::currentAdmin(),
                $record,
                $data['reason'],
            ));
    }

    public static function restore(): Action
    {
        return Action::make('restore')
            ->label('Restore')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Comment $record): bool => $record->status->value === 'removed')
            ->authorize(fn (Comment $record): bool => auth('admin')->user()?->can('restore', $record) ?? false)
            ->action(fn (Comment $record, ModerateComment $moderateComment): Comment => $moderateComment->restore(
                self::currentAdmin(),
                $record,
            ));
    }

    private static function currentAdmin(): Admin
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }
}
