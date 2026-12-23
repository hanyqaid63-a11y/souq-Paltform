<?php

namespace App\Filament\Resources\Users\Tables;

use App\Actions\DeleteUserAccount;
use App\Filament\Resources\Users\Actions\UserModerationActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
                TextColumn::make('active_strikes_count')
                    ->label('Active strikes')
                    ->state(fn (User $record): int => $record->activeStrikes()->count())
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw(
                        '(SELECT COUNT(*) FROM user_strikes WHERE user_id = users.id AND revoked_at IS NULL) '.$direction,
                    )),
                TextColumn::make('presence')
                    ->label('Presence')
                    ->state(fn (User $record): string => $record->isOnline() ? 'Online' : 'Offline')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('needs_decision')
                    ->label('Needs decision')
                    ->nullable()
                    ->trueLabel('Needs decision')
                    ->falseLabel('Not at limit')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereIn('users.id', DB::table('user_strikes')
                            ->select('user_id')
                            ->whereNull('revoked_at')
                            ->groupBy('user_id')
                            ->havingRaw('COUNT(*) >= ?', [(int) config('souq.moderation.strike_limit', 3)])),
                        false: fn (Builder $query): Builder => $query->whereNotIn('users.id', DB::table('user_strikes')
                            ->select('user_id')
                            ->whereNull('revoked_at')
                            ->groupBy('user_id')
                            ->havingRaw('COUNT(*) >= ?', [(int) config('souq.moderation.strike_limit', 3)])),
                    ),
                TernaryFilter::make('online_status')
                    ->label('Online status')
                    ->nullable()
                    ->trueLabel('Online')
                    ->falseLabel('Offline')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereIn(
                            'users.id',
                            User::query()
                                ->online()
                                ->select('users.id'),
                        ),
                        false: fn (Builder $query): Builder => $query
                            ->whereNotIn('users.id', User::query()->online()->select('users.id')),
                    ),
                TernaryFilter::make('blocked_at')
                    ->label('Account status')
                    ->nullable()
                    ->trueLabel('Blocked')
                    ->falseLabel('Active'),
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
                    ->using(fn (User $record, DeleteUserAccount $deleteUserAccount): bool => $deleteUserAccount->handle(
                        auth('admin')->user(),
                        $record,
                    ))
                    ->label('Delete')
                    ->authorize(fn (User $record): bool => UserResource::canDelete($record)),
            ]);
    }
}
