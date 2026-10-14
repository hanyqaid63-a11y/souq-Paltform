<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account information')
                    ->schema([
                        Section::make('Identity')
                            ->schema([
                                TextEntry::make('id')
                                    ->label('Account ID'),
                                TextEntry::make('name')
                                    ->label('Name'),
                                TextEntry::make('email')
                                    ->label('Email'),
                                TextEntry::make('presence')
                                    ->label('Presence')
                                    ->state(fn (User $record): string => $record->isOnline() ? 'Online' : 'Offline')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'gray'),
                            ])
                            ->columns(2),
                        Section::make('Contact details')
                            ->schema([
                                TextEntry::make('phone')
                                    ->label('Phone')
                                    ->placeholder('-'),
                                TextEntry::make('whatsapp_number')
                                    ->label('WhatsApp number')
                                    ->placeholder('-'),
                                TextEntry::make('address')
                                    ->label('Address')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columns(2),
                Section::make('Account activity')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Account created')
                            ->dateTime('M j, Y H:i', 'Africa/Cairo'),
                        TextEntry::make('last_seen_at')
                            ->label('Last seen')
                            ->dateTime('M j, Y H:i', 'Africa/Cairo')
                            ->placeholder('Never'),
                    ])
                    ->columns(2),
                Section::make('Moderation')
                    ->schema([
                        TextEntry::make('moderation_status')
                            ->label('Account status')
                            ->state(fn (User $record): string => $record->isBlocked() ? 'Blocked' : 'Active')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'Blocked' ? 'danger' : 'success'),
                        TextEntry::make('blocked_at')
                            ->label('Blocked at (Cairo)')
                            ->dateTime('M j, Y H:i', 'Africa/Cairo')
                            ->placeholder('-'),
                        TextEntry::make('blocked_reason')
                            ->label('Blocking reason')
                            ->placeholder('-'),
                        TextEntry::make('blockedBy.name')
                            ->label('Blocked by')
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Moderation history')
                    ->description('The 20 most recent block and unblock actions.')
                    ->schema([
                        RepeatableEntry::make('moderation_events')
                            ->label('Recent events')
                            ->table([
                                TableColumn::make('Date (Cairo)'),
                                TableColumn::make('Action'),
                                TableColumn::make('Reason'),
                                TableColumn::make('Administrator'),
                            ])
                            ->schema([
                                TextEntry::make('created_at')
                                    ->dateTime('M j, Y H:i', 'Africa/Cairo'),
                                TextEntry::make('action'),
                                TextEntry::make('reason')
                                    ->placeholder('-'),
                                TextEntry::make('admin_name')
                                    ->placeholder('-'),
                            ])
                            ->state(fn (ViewUser $livewire): array => $livewire->moderationEvents)
                            ->placeholder('No moderation history'),
                    ])
                    ->collapsible()
                    ->collapsed(),
                Section::make('Strike history')
                    ->description('Active and revoked moderation strikes for this account.')
                    ->schema([
                        RepeatableEntry::make('strike_history')
                            ->label('Strikes')
                            ->table([
                                TableColumn::make('Date (Cairo)'),
                                TableColumn::make('Snapshot'),
                                TableColumn::make('Reason'),
                                TableColumn::make('Issued by'),
                                TableColumn::make('Status'),
                            ])
                            ->schema([
                                TextEntry::make('issued_at')
                                    ->dateTime('M j, Y H:i', 'Africa/Cairo'),
                                TextEntry::make('snapshot')
                                    ->placeholder('-'),
                                TextEntry::make('reason')
                                    ->placeholder('-'),
                                TextEntry::make('admin_name')
                                    ->placeholder('-'),
                                TextEntry::make('status')
                                    ->badge(),
                            ])
                            ->state(fn (ViewUser $livewire): array => $livewire->strikeHistory)
                            ->placeholder('No strike history'),
                    ])
                    ->collapsible()
                    ->collapsed(),
                Section::make('Network & device')
                    ->description('Registration and sign-in signals for supervisor review.')
                    ->schema([
                        Section::make('Registration')
                            ->schema(self::accessEventEntries('registration')),
                        Section::make('Latest login')
                            ->schema(self::accessEventEntries('latest_login')),
                        Section::make('Shared signals')
                            ->schema([
                                TextEntry::make('same_ip_accounts_count')
                                    ->label('Other accounts on the same IP')
                                    ->state(fn (ViewUser $livewire): int => $livewire->networkDeviceData['same_ip_accounts']['count'] ?? 0),
                                RepeatableEntry::make('same_ip_accounts')
                                    ->label('Accounts sharing an IP')
                                    ->schema([
                                        TextEntry::make('name')
                                            ->url(fn (Get $get): string => UserResource::getUrl('view', [
                                                'record' => $get('id'),
                                            ])),
                                        TextEntry::make('id')
                                            ->label('ID'),
                                    ])
                                    ->state(fn (ViewUser $livewire): array => $livewire->networkDeviceData['same_ip_accounts']['accounts'] ?? [])
                                    ->placeholder('No matching accounts'),
                                TextEntry::make('same_device_accounts_count')
                                    ->label('Other accounts on the same device')
                                    ->state(fn (ViewUser $livewire): int => $livewire->networkDeviceData['same_device_accounts']['count'] ?? 0),
                                RepeatableEntry::make('same_device_accounts')
                                    ->label('Accounts sharing a device signal')
                                    ->schema([
                                        TextEntry::make('name')
                                            ->url(fn (Get $get): string => UserResource::getUrl('view', [
                                                'record' => $get('id'),
                                            ])),
                                        TextEntry::make('id')
                                            ->label('ID'),
                                    ])
                                    ->state(fn (ViewUser $livewire): array => $livewire->networkDeviceData['same_device_accounts']['accounts'] ?? [])
                                    ->placeholder('No matching accounts'),
                            ])
                            ->columns(2),
                        Section::make('Recent access events')
                            ->description('The 20 most recent registration and login events.')
                            ->schema([
                                RepeatableEntry::make('access_events')
                                    ->label('Last 20 access events')
                                    ->table([
                                        TableColumn::make('Date'),
                                        TableColumn::make('Event'),
                                        TableColumn::make('IP'),
                                        TableColumn::make('Browser'),
                                        TableColumn::make('OS'),
                                        TableColumn::make('Device type'),
                                        TableColumn::make('Screen'),
                                        TableColumn::make('Timezone'),
                                    ])
                                    ->schema([
                                        TextEntry::make('created_at')
                                            ->dateTime('M j, Y H:i', 'Africa/Cairo'),
                                        TextEntry::make('event'),
                                        TextEntry::make('ip_address'),
                                        TextEntry::make('browser'),
                                        TextEntry::make('os'),
                                        TextEntry::make('device_type'),
                                        TextEntry::make('screen'),
                                        TextEntry::make('timezone'),
                                    ])
                                    ->state(fn (ViewUser $livewire): array => $livewire->networkDeviceData['events'] ?? [])
                                    ->placeholder('No data recorded'),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * @return array<int, TextEntry>
     */
    private static function accessEventEntries(string $event): array
    {
        $labels = [
            'ip_address' => 'IP address',
            'browser' => 'Browser',
            'browser_version' => 'Browser version',
            'os' => 'Operating system',
            'device_type' => 'Device type',
            'screen' => 'Screen',
            'timezone' => 'Timezone',
            'language' => 'Language',
            'created_at' => 'Date (Cairo)',
        ];

        return collect($labels)
            ->map(fn (string $label, string $field): TextEntry => TextEntry::make("{$event}_{$field}")
                ->label($label)
                ->state(fn (ViewUser $livewire): mixed => data_get($livewire->networkDeviceData, "{$event}.{$field}"))
                ->when(
                    $field === 'created_at',
                    fn (TextEntry $entry): TextEntry => $entry->dateTime('M j, Y H:i', 'Africa/Cairo'),
                )
                ->placeholder('No data recorded'))
            ->all();
    }
}
