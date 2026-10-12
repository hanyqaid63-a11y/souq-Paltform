<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit account')
                ->url(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]))
                ->authorize(fn (User $record): bool => UserResource::canEdit($record)),
            DeleteAction::make()
                ->authorize(fn (User $record): bool => UserResource::canDelete($record)),
        ];
    }
}
