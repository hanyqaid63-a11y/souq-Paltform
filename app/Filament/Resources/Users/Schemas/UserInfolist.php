<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('name'),
                TextEntry::make('email')
                    ->label('Email'),
                TextEntry::make('created_at')
                    ->label('Account created')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('phone')
                    ->label('Phone')
                    ->placeholder('-'),
                TextEntry::make('whatsapp_number')
                    ->label('WhatsApp number')
                    ->placeholder('-'),
                TextEntry::make('address')
                    ->label('Address')
                    ->placeholder('-'),
                IconEntry::make('is_admin')
                    ->label('Administrator')
                    ->boolean(),
                TextEntry::make('last_seen_at')
                    ->label('Last seen')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
