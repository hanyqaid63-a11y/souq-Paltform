<?php

namespace App\Filament\Resources\Users\Actions;

use App\Actions\BlockUser;
use App\Actions\UnblockUser;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

class UserModerationActions
{
    public static function block(): Action
    {
        return Action::make('block')
            ->label('Block')
            ->color('danger')
            ->icon('heroicon-o-no-symbol')
            ->visible(fn (User $record): bool => ! $record->is_admin && ! $record->isBlocked())
            ->authorize(fn (User $record): bool => auth()->user()?->can('block', $record) ?? false)
            ->requiresConfirmation()
            ->modalHeading('Block account')
            ->modalDescription('The user will be signed out on their next request and will not be able to log in.')
            ->modalSubmitActionLabel('Block account')
            ->schema([
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (User $record, array $data, BlockUser $blockUser): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                $blockUser->handle($actor, $record, $data['reason']);

                Notification::make()
                    ->title('Account blocked')
                    ->success()
                    ->send();
            });
    }

    public static function unblock(): Action
    {
        return Action::make('unblock')
            ->label('Unblock')
            ->color('success')
            ->icon('heroicon-o-check-circle')
            ->visible(fn (User $record): bool => ! $record->is_admin && $record->isBlocked())
            ->authorize(fn (User $record): bool => auth()->user()?->can('unblock', $record) ?? false)
            ->requiresConfirmation()
            ->modalHeading('Unblock account')
            ->modalDescription('The user will be able to log in again.')
            ->modalSubmitActionLabel('Unblock account')
            ->schema([
                Textarea::make('reason')
                    ->label('Reason (optional)')
                    ->nullable()
                    ->maxLength(500),
            ])
            ->action(function (User $record, array $data, UnblockUser $unblockUser): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                $unblockUser->handle($actor, $record, $data['reason'] ?? null);

                Notification::make()
                    ->title('Account unblocked')
                    ->success()
                    ->send();
            });
    }
}
