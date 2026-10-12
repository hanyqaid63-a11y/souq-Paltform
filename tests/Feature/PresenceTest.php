<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Widgets\UserStatsOverview;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PresenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_online_status_uses_the_configured_window_and_excludes_blocked_accounts(): void
    {
        $this->travelTo('2026-10-12 12:00:00');
        $twoMinutesAgo = User::factory()->create(['last_seen_at' => now()->subMinutes(2)]);
        $tenMinutesAgo = User::factory()->create(['last_seen_at' => now()->subMinutes(10)]);
        $neverSeen = User::factory()->create(['last_seen_at' => null]);
        $blocked = User::factory()->create([
            'last_seen_at' => now(),
            'blocked_at' => now(),
        ]);

        $this->assertTrue($twoMinutesAgo->isOnline());
        $this->assertFalse($tenMinutesAgo->isOnline());
        $this->assertFalse($neverSeen->isOnline());
        $this->assertFalse($blocked->isOnline());
        $this->assertSame(
            [$twoMinutesAgo->id],
            User::query()->online()->orderBy('id')->pluck('id')->all(),
        );

        config(['souq.stats.online_user_minutes' => 15]);

        $this->assertTrue($tenMinutesAgo->isOnline());
        $this->assertTrue(
            User::query()->online()->whereKey($tenMinutesAgo->id)->exists(),
        );
    }

    public function test_presence_heartbeat_interval_is_shorter_than_the_online_window(): void
    {
        $this->assertLessThan(
            (int) config('souq.stats.online_user_minutes') * 60,
            (int) config('souq.presence_heartbeat_seconds'),
        );
    }

    public function test_logout_clears_last_seen_without_changing_updated_at(): void
    {
        $this->travelTo('2026-10-12 12:00:00');
        $user = User::factory()->create([
            'last_seen_at' => now()->subMinutes(2),
            'updated_at' => now()->subDay(),
        ]);
        $updatedAt = DB::table('users')->where('id', $user->id)->value('updated_at');

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('last_seen_at'));
        $this->assertSame($updatedAt, DB::table('users')->where('id', $user->id)->value('updated_at'));
        $this->assertFalse($user->fresh()->isOnline());
    }

    public function test_authenticated_presence_ping_updates_once_within_last_seen_throttle_window(): void
    {
        $this->travelTo('2026-10-12 12:00:00');
        $user = User::factory()->create([
            'last_seen_at' => null,
            'updated_at' => now()->subDay(),
        ]);
        $updatedAt = DB::table('users')->where('id', $user->id)->value('updated_at');

        $this->actingAs($user)
            ->post('/presence/ping')
            ->assertNoContent();

        $firstLastSeenAt = DB::table('users')->where('id', $user->id)->value('last_seen_at');
        $this->assertSame(now()->toDateTimeString(), $firstLastSeenAt);

        $this->travel(30)->seconds();
        $this->post('/presence/ping')->assertNoContent();

        $this->assertSame($firstLastSeenAt, DB::table('users')->where('id', $user->id)->value('last_seen_at'));
        $this->assertSame($updatedAt, DB::table('users')->where('id', $user->id)->value('updated_at'));
    }

    public function test_guest_and_blocked_users_do_not_update_presence(): void
    {
        $this->post('/presence/ping')->assertRedirect('/login');

        $user = User::factory()->create(['last_seen_at' => null]);
        DB::table('users')->where('id', $user->id)->update(['blocked_at' => now()]);

        $this->actingAs($user)
            ->post('/presence/ping')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('ui.account_suspended')]);

        $this->assertNull(DB::table('users')->where('id', $user->id)->value('last_seen_at'));
    }

    public function test_presence_ping_is_throttled_to_four_requests_per_minute_per_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/presence/ping')->assertNoContent();
        }

        $this->post('/presence/ping')->assertTooManyRequests();
    }

    public function test_heartbeat_script_only_renders_on_authenticated_public_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('presence/ping');
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('presence/ping');
        $this->get('/register')
            ->assertOk()
            ->assertDontSee('presence/ping');

        config(['souq.presence_heartbeat_seconds' => 30]);
        $user = User::factory()->create();
        $this->actingAs($user, 'web')
            ->get('/')
            ->assertOk()
            ->assertSee('heartbeatSeconds = 30', false)
            ->assertSee('visibilitychange', false);
    }

    public function test_online_filter_and_dashboard_stat_match_and_presence_is_displayed(): void
    {
        $this->travelTo('2026-10-12 12:00:00');
        $online = User::factory()->create(['last_seen_at' => now()->subMinutes(2)]);
        $offline = User::factory()->create(['last_seen_at' => now()->subMinutes(10)]);
        $blocked = User::factory()->create([
            'last_seen_at' => now(),
            'blocked_at' => now(),
        ]);
        $administrator = User::factory()->create(['last_seen_at' => now()]);
        DB::table('users')->where('id', $administrator->id)->update(['is_admin' => true]);
        $administrator->refresh();

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->assertTableColumnExists('presence')
            ->assertTableColumnExists('last_seen_at')
            ->assertTableFilterExists('online_status')
            ->filterTable('online_status', true)
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$online])
            ->assertTableColumnStateSet('presence', 'Online', $online)
            ->assertCanNotSeeTableRecords([$offline, $blocked]);

        Livewire::test(UserStatsOverview::class)
            ->assertSeeInOrder([
                'Online now, last 5 minutes',
                '1',
            ]);

        $this->get("/supervisor/users/{$online->id}")
            ->assertOk()
            ->assertSee('Presence')
            ->assertSee('Online')
            ->assertSee('Last seen');

        $this->get("/supervisor/users/{$blocked->id}")
            ->assertOk()
            ->assertSee('Offline');
    }

    public function test_heartbeat_does_not_render_on_supervisor_panel(): void
    {
        $administrator = User::factory()->create();
        DB::table('users')->where('id', $administrator->id)->update(['is_admin' => true]);

        $this->actingAs($administrator->fresh())
            ->get('/supervisor')
            ->assertOk()
            ->assertDontSee('presence/ping');
    }
}
