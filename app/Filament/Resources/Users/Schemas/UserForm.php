<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\EgyptianMobileNumber;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->maxLength(255)
                    ->required(),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('phone')
                    ->label('Phone')
                    ->tel()
                    ->nullable()
                    ->rules(['regex:'.EgyptianMobileNumber::validationPattern()])
                    ->unique(ignoreRecord: true),
                TextInput::make('whatsapp_number')
                    ->label('WhatsApp number')
                    ->tel()
                    ->nullable()
                    ->rules(['regex:'.EgyptianMobileNumber::validationPattern()]),
                TextInput::make('address')
                    ->label('Address')
                    ->nullable()
                    ->maxLength(500),
                Toggle::make('is_admin')
                    ->label('Administrator')
                    ->default(false)
                    ->dehydrated()
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user())
                        || ($record?->is_admin && User::query()->where('is_admin', true)->count() <= 1)),
            ]);
    }
}
