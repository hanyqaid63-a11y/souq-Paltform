<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\UserModerationActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Models\UserAccessLog;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Builder;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @var array<string, mixed>
     */
    public array $networkDeviceData = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $moderationEvents = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $user = $this->getRecord();
        $user->load('blockedBy:id,name');
        $this->moderationEvents = $user->moderationLogs()
            ->with('admin:id,name')
            ->select(['id', 'user_id', 'admin_id', 'action', 'reason', 'created_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn ($event): array => [
                'created_at' => $event->created_at,
                'action' => $event->action,
                'reason' => $event->reason,
                'admin_name' => $event->admin?->name,
            ])
            ->all();
        $displayColumns = [
            'id',
            'event',
            'ip_address',
            'browser',
            'browser_version',
            'os',
            'device_type',
            'screen',
            'timezone',
            'language',
            'created_at',
        ];
        $this->networkDeviceData = [
            'registration' => $user->accessLogs()
                ->select($displayColumns)
                ->where('event', 'register')
                ->oldest('created_at')
                ->oldest('id')
                ->first()
                ?->only(array_diff($displayColumns, ['id', 'event'])),
            'latest_login' => $user->accessLogs()
                ->select($displayColumns)
                ->where('event', 'login')
                ->latest('created_at')
                ->latest('id')
                ->first()
                ?->only(array_diff($displayColumns, ['id', 'event'])),
            'events' => $user->accessLogs()
                ->select([
                    'id',
                    'event',
                    'ip_address',
                    'browser',
                    'os',
                    'device_type',
                    'screen',
                    'timezone',
                    'created_at',
                ])
                ->latest('created_at')
                ->latest('id')
                ->limit(20)
                ->get()
                ->toArray(),
            'same_ip_accounts' => $this->findAccountsSharing($user, 'ip_address'),
            'same_device_accounts' => $this->findAccountsSharing($user, 'device_hash'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit account')
                ->url(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]))
                ->authorize(fn (User $record): bool => UserResource::canEdit($record)),
            UserModerationActions::block(),
            UserModerationActions::unblock(),
            DeleteAction::make()
                ->authorize(fn (User $record): bool => UserResource::canDelete($record)),
        ];
    }

    /**
     * @return array{count: int, accounts: array<int, array{id: int, name: string}>}
     */
    private function findAccountsSharing(User $user, string $column): array
    {
        if (! in_array($column, ['ip_address', 'device_hash'], true)) {
            throw new \InvalidArgumentException('Unsupported access-log match column.');
        }

        $matchingValues = UserAccessLog::query()
            ->select($column)
            ->where('user_id', $user->getKey())
            ->whereNotNull($column);

        $query = User::query()
            ->where('users.id', '!=', $user->getKey())
            ->whereHas('accessLogs', fn (Builder $query): Builder => $query
                ->whereNotNull($column)
                ->whereIn($column, $matchingValues));

        return [
            'count' => (clone $query)->count(),
            'accounts' => $query
                ->select(['users.id', 'users.name'])
                ->orderBy('users.name')
                ->orderBy('users.id')
                ->limit(20)
                ->get()
                ->map(fn (User $match): array => [
                    'id' => $match->id,
                    'name' => $match->name,
                ])
                ->all(),
        ];
    }
}
