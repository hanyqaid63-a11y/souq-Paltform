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
use Illuminate\Validation\ValidationException;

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
            'is_admin',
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

    protected function beforeSave(): void
    {
        $user = $this->getRecord();
        $willBeAdmin = (bool) ($this->data['is_admin'] ?? false);

        if ($user->is(auth()->user()) && $willBeAdmin !== $user->is_admin) {
            throw ValidationException::withMessages([
                'data.is_admin' => 'You cannot change your own administrator status.',
            ]);
        }

        if ($user->is_admin && ! $willBeAdmin
            && User::query()->where('is_admin', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'data.is_admin' => 'The final administrator cannot be demoted.',
            ]);
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->name = $data['name'];
        $record->email = $data['email'];
        $record->phone = $data['phone'] ?? null;
        $record->whatsapp_number = $data['whatsapp_number'] ?? null;
        $record->address = $data['address'] ?? null;
        $record->is_admin = (bool) $data['is_admin'];

        if (filled($data['password'] ?? null)) {
            $record->password = $data['password'];
        }

        $record->save();

        return $record;
    }
}
