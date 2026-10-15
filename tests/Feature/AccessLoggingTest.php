<?php

namespace Tests\Feature;

use App\Models\LegalPage;
use App\Models\User;
use App\Models\UserAccessLog;
use Database\Seeders\LegalPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLoggingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LegalPageSeeder::class);
        LegalPage::query()->update(['is_published' => true]);
    }

    public function test_registration_records_server_ip_and_parsed_user_agent(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeader('User-Agent', $this->chromeUserAgent())
            ->post(route('register'), $this->validRegistrationData())
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'access-log@example.test')->firstOrFail();
        $log = UserAccessLog::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('user_access_logs', [
            'user_id' => $user->id,
            'event' => 'register',
            'ip_address' => '203.0.113.10',
            'browser' => 'Chrome',
            'os' => 'Windows',
            'device_type' => 'desktop',
        ]);
        $this->assertNotSame('', $log->user_agent);
    }

    public function test_registration_succeeds_with_garbage_client_signals_and_ignores_forged_ip_and_hash(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->post(route('register'), $this->validRegistrationData([
                'client_screen' => str_repeat('9', 500),
                'client_timezone' => 'not/a-timezone',
                'client_language' => ['invalid'],
                'client_cores' => 'many',
                'client_memory' => '1e999',
                'client_platform' => str_repeat('x', 500),
                'ip_address' => '198.51.100.99',
                'device_hash' => str_repeat('f', 64),
            ]))
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'access-log@example.test')->firstOrFail();
        $log = UserAccessLog::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('203.0.113.11', $log->ip_address);
        $this->assertNotSame(str_repeat('f', 64), $log->device_hash);
        $this->assertNull($log->screen);
        $this->assertNull($log->timezone);
        $this->assertNull($log->language);
        $this->assertNull($log->cpu_cores);
        $this->assertNull($log->device_memory_gb);
        $this->assertNull($log->device_type);
    }

    public function test_login_records_access_even_when_client_signals_are_missing(): void
    {
        $user = User::factory()->create([
            'email' => 'login-access@example.test',
            'password' => 'CorrectHorse42!',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])
            ->withHeader('User-Agent', $this->chromeUserAgent())
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectHorse42!',
            ])
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('user_access_logs', [
            'user_id' => $user->id,
            'event' => 'login',
            'ip_address' => '203.0.113.12',
            'browser' => 'Chrome',
        ]);
    }

    public function test_login_succeeds_when_client_signals_are_oversized_or_invalid(): void
    {
        $user = User::factory()->create([
            'email' => 'invalid-signals@example.test',
            'password' => 'CorrectHorse42!',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
            'client_screen' => str_repeat('x', 500),
            'client_timezone' => str_repeat('z', 100),
            'client_language' => 'not a language',
            'client_cores' => 'no cores',
            'client_memory' => 'not memory',
            'client_platform' => str_repeat('x', 500),
        ])->assertRedirect(route('home'));

        $log = UserAccessLog::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('login', $log->event);
        $this->assertNull($log->screen);
        $this->assertNull($log->timezone);
        $this->assertNull($log->language);
        $this->assertNull($log->cpu_cores);
        $this->assertNull($log->device_memory_gb);
    }

    public function test_identical_device_signals_produce_the_same_hash_and_changed_signals_do_not(): void
    {
        $user = User::factory()->create([
            'email' => 'device-hash@example.test',
            'password' => 'CorrectHorse42!',
        ]);
        $credentials = [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
            'client_screen' => '1920x1080',
            'client_timezone' => 'Africa/Cairo',
            'client_language' => 'ar-EG',
            'client_cores' => '8',
            'client_memory' => '8',
            'client_platform' => 'Win32',
        ];

        $this->withHeader('User-Agent', $this->chromeUserAgent())
            ->post(route('login'), $credentials)
            ->assertRedirect(route('home'));
        $firstHash = UserAccessLog::query()->where('user_id', $user->id)->value('device_hash');

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->withHeader('User-Agent', $this->chromeUserAgent())
            ->post(route('login'), $credentials)
            ->assertRedirect(route('home'));
        $secondHash = UserAccessLog::query()->where('user_id', $user->id)->latest('id')->value('device_hash');

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->withHeader('User-Agent', $this->chromeUserAgent())
            ->post(route('login'), [...$credentials, 'client_screen' => '1366x768'])
            ->assertRedirect(route('home'));
        $thirdHash = UserAccessLog::query()->where('user_id', $user->id)->latest('id')->value('device_hash');

        $this->assertSame($firstHash, $secondHash);
        $this->assertNotSame($secondHash, $thirdHash);
    }

    public function test_access_log_pruning_uses_the_configured_retention_period(): void
    {
        config(['souq.access_log_retention_days' => 30]);
        $this->travelTo(now()->setDate(2026, 10, 12)->startOfDay());
        $user = User::factory()->create();
        $oldLog = $this->createLog($user, ['created_at' => now()->subDays(31)]);
        $recentLog = $this->createLog($user, ['created_at' => now()->subDays(29)]);

        $prunableIds = (new UserAccessLog)->prunable()->pluck('id')->all();

        $this->assertContains($oldLog->id, $prunableIds);
        $this->assertNotContains($recentLog->id, $prunableIds);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function validRegistrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Access Log User',
            'email' => 'access-log@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'password' => 'CorrectHorse42!',
            'password_confirmation' => 'CorrectHorse42!',
            'terms_consent' => '1',
        ], $overrides);
    }

    private function chromeUserAgent(): string
    {
        return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLog(User $user, array $attributes = []): UserAccessLog
    {
        return UserAccessLog::query()->create(array_replace([
            'user_id' => $user->id,
            'event' => 'login',
            'ip_address' => '203.0.113.20',
            'created_at' => now(),
        ], $attributes));
    }
}
