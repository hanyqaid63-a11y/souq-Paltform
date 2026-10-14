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
        $contactTodayStart = $now
            ->copy()
            ->setTimezone((string) config('souq.contact_tracking.today_timezone'))
            ->startOfDay()
            ->setTimezone((string) config('app.timezone'));
        $uniqueContactUsersStart = $now
            ->copy()
            ->subDays((int) config('souq.contact_tracking.unique_clickers_days'));
        $commentsTodayStart = $now
            ->copy()
            ->setTimezone((string) config('souq.comments.today_timezone'))
            ->startOfDay()
            ->setTimezone((string) config('app.timezone'));
        $commentsSevenDaysStart = $now->copy()->subDays((int) config('souq.comments.last_7_days'));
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
        $contactCounts = DB::table('post_contact_clicks')
            ->where('created_at', '>=', min($contactTodayStart, $uniqueContactUsersStart))
            ->where('created_at', '<=', $now)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS contact_clicks_today',
                [$contactTodayStart, $now],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN created_at >= ? AND created_at <= ? THEN clicker_id END) AS unique_contact_users',
                [$uniqueContactUsersStart, $now],
            )
            ->first();
        $onlineUsers = User::query()
            ->where('is_admin', false)
            ->online()
            ->count();
        $commentCounts = DB::table('comments')
            ->where('created_at', '>=', min($commentsTodayStart, $commentsSevenDaysStart))
            ->where('created_at', '<=', $now)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS comments_today',
                [$commentsTodayStart, $now],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END), 0) AS comments_seven_days',
                [$commentsSevenDaysStart, $now],
            )
            ->first();
        $usersAtStrikeLimit = DB::table('user_strikes')
            ->whereNull('revoked_at')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [(int) config('souq.moderation.strike_limit', 3)])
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
            Stat::make('Contact clicks today', (int) $contactCounts->contact_clicks_today),
            Stat::make(
                'Unique users who tried to contact (last '.(int) config('souq.contact_tracking.unique_clickers_days').' days)',
                (int) $contactCounts->unique_contact_users,
            ),
            Stat::make('Comments today', (int) $commentCounts->comments_today),
            Stat::make(
                'Comments, last '.(int) config('souq.comments.last_7_days').' days',
                (int) $commentCounts->comments_seven_days,
            ),
            Stat::make('Users at strike limit', $usersAtStrikeLimit),
        ];
    }
}
