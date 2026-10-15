<?php

namespace App\Filament\Resources\Comments\Actions;

use App\Actions\ModerateComment;
use App\Actions\PermanentlyDeleteContent;
use App\Models\Admin;
use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;

class CommentActions
{
    public static function permanentlyDelete(): Action
    {
        return Action::make('permanently_delete')
            ->label('Delete permanently')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (Comment $record): bool => auth('admin')->user()?->can('forceDelete', $record) ?? false)
            ->successNotificationTitle('Comment permanently deleted')
            ->action(function (Comment $record, PermanentlyDeleteContent $permanentlyDeleteContent): void {
                $permanentlyDeleteContent->handle(self::currentAdmin(), $record);
            });
    }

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
                Toggle::make('issue_strike')
                    ->label('Issue a strike to the commenter')
                    ->default(true)
                    ->inline(),
            ])
            ->action(fn (Comment $record, array $data, ModerateComment $moderateComment): Comment => $moderateComment->remove(
                self::currentAdmin(),
                $record,
                $data['reason'],
                (bool) ($data['issue_strike'] ?? true),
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
            ->schema([
                Toggle::make('revoke_strike')
                    ->label('Revoke the strike tied to this comment')
                    ->default(true)
                    ->inline(),
            ])
            ->action(fn (Comment $record, array $data, ModerateComment $moderateComment): Comment => $moderateComment->restore(
                self::currentAdmin(),
                $record,
                (bool) ($data['revoke_strike'] ?? true),
            ));
    }

    private static function currentAdmin(): Admin
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }
}
