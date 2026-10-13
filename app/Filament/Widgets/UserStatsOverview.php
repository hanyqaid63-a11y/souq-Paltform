<?php

namespace App\Filament\Widgets;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class UserStatsOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Market activity';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $now = now();
        $todayStart = $now
            ->copy()
            ->setTimezone('Africa/Cairo')
            ->startOfDay()
            ->setTimezone((string) config('app.timezone'));
        $newAccountsSevenDaysStart = $now->copy()->subDays((int) config('souq.stats.new_accounts_7_days'));
        $newAccountsThirtyDaysStart = $now->copy()->subDays((int) config('souq.stats.new_accounts_30_days'));
        $activeStart = $now->copy()->subDays((int) config('souq.stats.active_user_days'));
        $counts = DB::table('users')
            ->where('is_admin', false)
            ->selectRaw('COUNT(*) AS total_accounts')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS new_accounts_today',
                [$todayStart, $now],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS new_accounts_seven_days',
                [$newAccountsSevenDaysStart, $now],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS new_accounts_thirty_days',
                [$newAccountsThirtyDaysStart, $now],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN last_seen_at >= ? AND last_seen_at <= ? THEN 1 ELSE 0 END), 0) AS active_users',
                [$activeStart, $now],
            )
            ->first();
        $onlineUsers = User::query()
            ->where('is_admin', false)
            ->online()
            ->count();

        return [
            Stat::make('Total accounts', (int) $counts->total_accounts),
            Stat::make('New accounts today', (int) $counts->new_accounts_today),
            Stat::make(
                'New accounts, last '.(int) config('souq.stats.new_accounts_7_days').' days',
                (int) $counts->new_accounts_seven_days,
            ),
            Stat::make(
                'New accounts, last '.(int) config('souq.stats.new_accounts_30_days').' days',
                (int) $counts->new_accounts_thirty_days,
            ),
            Stat::make(
                'Active in the market, last '.(int) config('souq.stats.active_user_days').' days',
                (int) $counts->active_users,
            ),
            Stat::make(
                'Online now, last '.(int) config('souq.stats.online_user_minutes').' minutes',
                $onlineUsers,
            ),
            Stat::make(
                'Posts awaiting review',
                Post::query()->where('status', PostStatus::Pending->value)->count(),
            ),
        ];
    }
}
