<?php

namespace Tests\Feature;

use App\Filament\Widgets\UserStatsOverview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_the_supervisor_login_page(): void
    {
        $this->get('/supervisor')->assertRedirect('/supervisor/login');
    }

    public function test_regular_user_cannot_access_the_supervisor_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/supervisor')
            ->assertForbidden();
    }

    public function test_admin_can_access_the_supervisor_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/supervisor')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false);
    }

    public function test_supervisor_panel_is_english_ltr_and_public_auth_pages_remain_arabic_rtl(): void
    {
        $this->get('/supervisor/login')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Sign in');

        $this->get('/login')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('تسجيل الدخول');

        $this->get('/register')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('إنشاء حساب جديد');

        $this->assertSame('ar', app()->getLocale());
    }

    public function test_is_admin_is_not_mass_assignable(): void
    {
        $user = User::factory()->create()->fresh();

        $user->fill(['is_admin' => true]);

        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_last_seen_updates_on_authenticated_web_requests_at_most_once_per_minute(): void
    {
        $this->travelTo('2025-02-10 10:00:00');
        $user = User::factory()->create(['updated_at' => now()->subDay()]);
        $originalUpdatedAt = DB::table('users')->where('id', $user->id)->value('updated_at');

        $this->actingAs($user)->get('/')->assertOk();

        $firstLastSeenAt = DB::table('users')->where('id', $user->id)->value('last_seen_at');
        $this->assertNotNull($firstLastSeenAt);

        $this->travel(30)->seconds();
        $this->get('/')->assertOk();

        $this->assertSame(
            $firstLastSeenAt,
            DB::table('users')->where('id', $user->id)->value('last_seen_at'),
        );
        $this->assertSame(
            $originalUpdatedAt,
            DB::table('users')->where('id', $user->id)->value('updated_at'),
        );

        $this->travel(31)->seconds();
        $this->get('/')->assertOk();

        $this->assertNotSame(
            $firstLastSeenAt,
            DB::table('users')->where('id', $user->id)->value('last_seen_at'),
        );
        $this->assertSame(
            $originalUpdatedAt,
            DB::table('users')->where('id', $user->id)->value('updated_at'),
        );
    }

    public function test_successful_login_sets_last_seen_at(): void
    {
        $user = User::factory()->create(['password' => 'CorrectHorse42!']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
        ])->assertRedirect(route('home'));

        $this->assertNotNull($user->fresh()->last_seen_at);
    }

    public function test_livewire_polling_does_not_rewrite_last_seen_within_sixty_seconds(): void
    {
        $this->travelTo('2025-02-10 10:00:00');
        $admin = $this->createAdmin(['last_seen_at' => null]);

        $this->actingAs($admin)->get('/supervisor')->assertOk();
        $firstLastSeenAt = DB::table('users')->where('id', $admin->id)->value('last_seen_at');

        $this->travel(30)->seconds();

        Livewire::test(UserStatsOverview::class)
            ->call('$refresh')
            ->assertSuccessful();

        $this->assertSame(
            $firstLastSeenAt,
            DB::table('users')->where('id', $admin->id)->value('last_seen_at'),
        );
    }

    public function test_dashboard_stats_count_configured_windows_and_exclude_admin_accounts(): void
    {
        $this->travelTo('2025-02-10 10:00:00');

        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-02-10 09:00:00'),
            'last_seen_at' => now(),
        ]);
        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-02-09 22:00:00'),
            'last_seen_at' => now()->subDays(7),
        ]);
        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-02-03 10:00:00'),
            'last_seen_at' => now()->subDays(7)->subSecond(),
        ]);
        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-01-12 10:00:00'),
            'last_seen_at' => now()->subMinutes(5),
        ]);
        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-01-12 09:59:59'),
            'last_seen_at' => null,
        ]);
        User::factory()->create([
            'created_at' => CarbonImmutable::parse('2025-01-10 10:00:00'),
            'last_seen_at' => now()->subMinutes(4),
        ]);

        $admin = $this->createAdmin([
            'created_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(UserStatsOverview::class)
            ->assertSeeInOrder([
                'Total accounts',
                '6',
                'New accounts today',
                '2',
                'New accounts, last 7 days',
                '3',
                'New accounts, last 30 days',
                '5',
                'Active in the market, last 7 days',
                '4',
                'Online now, last 5 minutes',
                '3',
            ]);
    }

    public function test_stats_widget_polls_every_thirty_seconds(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin);

        Livewire::test(UserStatsOverview::class)
            ->assertSee('wire:poll.30s', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAdmin(array $attributes = []): User
    {
        $admin = User::factory()->create($attributes);

        DB::table('users')->where('id', $admin->id)->update(['is_admin' => true]);

        return $admin->fresh();
    }
}
