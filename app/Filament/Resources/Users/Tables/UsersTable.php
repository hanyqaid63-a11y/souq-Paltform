<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Actions\UserModerationActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Account created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label('Last seen')
                    ->since('Africa/Cairo')
                    ->dateTimeTooltip('M j, Y H:i', 'Africa/Cairo')
                    ->sortable()
                    ->placeholder('Never')
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('whatsapp_number')
                    ->label('WhatsApp number')
                    ->searchable(),
                TextColumn::make('address')
                    ->searchable(),
                IconColumn::make('is_admin')
                    ->label('Administrator')
                    ->boolean(),
                TextColumn::make('presence')
                    ->label('Presence')
                    ->state(fn (User $record): string => $record->isOnline() ? 'Online' : 'Offline')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('online_status')
                    ->label('Online status')
                    ->nullable()
                    ->trueLabel('Online')
                    ->falseLabel('Offline')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereIn(
                            'users.id',
                            User::query()
                                ->where('is_admin', false)
                                ->online()
                                ->select('users.id'),
                        ),
                        false: fn (Builder $query): Builder => $query
                            ->where('users.is_admin', false)
                            ->whereNotIn('users.id', User::query()->online()->select('users.id')),
                    ),
                TernaryFilter::make('blocked_at')
                    ->label('Account status')
                    ->nullable()
                    ->trueLabel('Blocked')
                    ->falseLabel('Active'),
                TernaryFilter::make('is_admin')
                    ->label('Administrator status')
                    ->trueLabel('Administrators')
                    ->falseLabel('Regular users'),
                Filter::make('created_at')
                    ->label('Account creation date')
                    ->schema([
                        DatePicker::make('created_from')
                            ->label('Created from'),
                        DatePicker::make('created_until')
                            ->label('Created until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['created_from'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date),
                        )),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn (User $record): string => UserResource::getUrl('view', ['record' => $record]))
                    ->authorize(fn (User $record): bool => UserResource::canView($record)),
                EditAction::make()
                    ->label('Edit')
                    ->url(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]))
                    ->authorize(fn (User $record): bool => UserResource::canEdit($record)),
                UserModerationActions::block(),
                UserModerationActions::unblock(),
                DeleteAction::make()
                    ->label('Delete')
                    ->authorize(fn (User $record): bool => UserResource::canDelete($record)),
            ]);
    }
}
