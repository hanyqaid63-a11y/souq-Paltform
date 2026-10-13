<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\EgyptianMobileNumber;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('View account')
                ->authorize(fn (User $record): bool => UserResource::canView($record)),
            DeleteAction::make()
                ->authorize(fn (User $record): bool => UserResource::canDelete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return Arr::only($data, [
            'name',
            'email',
            'phone',
            'whatsapp_number',
            'address',
        ]);
    }

    protected function beforeValidate(): void
    {
        foreach (['phone', 'whatsapp_number'] as $field) {
            $value = $this->data[$field] ?? null;

            if (is_string($value) && $value !== '') {
                $this->data[$field] = EgyptianMobileNumber::normalize($value);
            }
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->name = $data['name'];
        $record->email = $data['email'];
        $record->phone = $data['phone'] ?? null;
        $record->whatsapp_number = $data['whatsapp_number'] ?? null;
        $record->address = $data['address'] ?? null;

        if (filled($data['password'] ?? null)) {
            $record->password = $data['password'];
        }

        $record->save();

        return $record;
    }
}
