<?php

namespace Tests\Feature;

use App\Actions\BlockUser;
use App\Actions\UnblockUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Models\UserModerationLog;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AccountBlockingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_blocked_account_cannot_log_in_with_correct_credentials_and_wrong_credentials_remain_generic(): void
    {
        $user = User::factory()->create([
            'email' => 'blocked-login@example.test',
            'password' => 'CorrectHorse42!',
            'blocked_at' => now(),
            'blocked_reason' => 'Policy violation',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPassword42!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'CorrectHorse42!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('ui.account_suspended')]);

        $this->assertGuest();
        $this->assertDatabaseCount('user_access_logs', 0);
    }

    public function test_blocked_signed_in_user_is_logged_out_before_last_seen_can_change(): void
    {
        $lastSeenAt = now()->subMinute();
        $updatedAt = now()->subDay();
        $user = User::factory()->create([
            'last_seen_at' => $lastSeenAt,
            'updated_at' => $updatedAt,
        ]);

        DB::table('users')->where('id', $user->id)->update([
            'blocked_at' => now(),
            'blocked_reason' => 'Abuse report',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('ui.account_suspended')]);

        $this->assertGuest();
        $this->assertSame(
            $lastSeenAt->toDateTimeString(),
            DB::table('users')->where('id', $user->id)->value('last_seen_at'),
        );
        $this->assertSame(
            $updatedAt->toDateTimeString(),
            DB::table('users')->where('id', $user->id)->value('updated_at'),
        );
    }

    public function test_blocked_administrator_cannot_access_the_supervisor_panel(): void
    {
        $administrator = $this->createAdmin([
            'blocked_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get('/supervisor')
            ->assertForbidden();
    }

    public function test_administrator_can_block_and_unblock_an_account_through_the_users_table(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create([
            'remember_token' => 'remember-token-before-block',
        ]);

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->assertTableActionVisible('block', $user)
            ->callTableAction('block', $user, ['reason' => 'Repeated abuse'])
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertTrue($user->isBlocked());
        $this->assertSame('Repeated abuse', $user->blocked_reason);
        $this->assertSame($administrator->id, $user->blocked_by);
        $this->assertNotSame('remember-token-before-block', $user->getRememberToken());
        $this->assertDatabaseHas('user_moderation_logs', [
            'user_id' => $user->id,
            'admin_id' => $administrator->id,
            'action' => 'blocked',
            'reason' => 'Repeated abuse',
        ]);

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->assertTableActionVisible('unblock', $user)
            ->callTableAction('unblock', $user, ['reason' => 'Review complete'])
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertFalse($user->isBlocked());
        $this->assertNull($user->blocked_at);
        $this->assertNull($user->blocked_reason);
        $this->assertNull($user->blocked_by);
        $this->assertDatabaseHas('user_moderation_logs', [
            'user_id' => $user->id,
            'admin_id' => $administrator->id,
            'action' => 'unblocked',
            'reason' => 'Review complete',
        ]);
    }

    public function test_blocking_requires_a_reason_and_does_not_write_a_moderation_event_when_invalid(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->callTableAction('block', $user)
            ->assertHasFormErrors(['reason' => 'required']);

        $this->assertFalse($user->fresh()->isBlocked());
        $this->assertDatabaseCount('user_moderation_logs', 0);

        try {
            app(BlockUser::class)->handle($administrator, $user, str_repeat('x', 501));
            $this->fail('An overlong block reason should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }
    }

    public function test_administrator_cannot_block_themselves_or_another_administrator_through_ui_or_action(): void
    {
        $administrator = $this->createAdmin();
        $anotherAdministrator = $this->createAdmin();

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->assertTableActionHidden('block', $administrator)
            ->assertTableActionHidden('block', $anotherAdministrator);

        try {
            app(BlockUser::class)->handle($administrator, $administrator, 'Self block');
            $this->fail('An administrator must not block themselves.');
        } catch (AuthorizationException) {
            $this->assertFalse($administrator->fresh()->isBlocked());
        }

        try {
            app(BlockUser::class)->handle($administrator, $anotherAdministrator, 'Admin block');
            $this->fail('An administrator must not block another administrator.');
        } catch (AuthorizationException) {
            $this->assertFalse($anotherAdministrator->fresh()->isBlocked());
        }

        $this->assertDatabaseCount('user_moderation_logs', 0);
    }

    public function test_non_administrator_cannot_block_or_unblock_and_guests_cannot_open_the_panel(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();
        app(BlockUser::class)->handle($administrator, $user, 'Abuse report');

        $this->get('/supervisor/users')->assertRedirect('/supervisor/login');

        $regularUser = User::factory()->create();

        try {
            app(BlockUser::class)->handle($regularUser, $user, 'Unauthorized');
            $this->fail('A regular user must not block accounts.');
        } catch (AuthorizationException) {
            $this->assertTrue($user->fresh()->isBlocked());
        }

        try {
            app(UnblockUser::class)->handle($regularUser, $user);
            $this->fail('A regular user must not unblock accounts.');
        } catch (AuthorizationException) {
            $this->assertTrue($user->fresh()->isBlocked());
        }
    }

    public function test_blocked_user_can_log_in_after_administrator_unblocks_them(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create([
            'email' => 'unblocked-login@example.test',
            'password' => 'CorrectHorse42!',
            'blocked_at' => now(),
            'blocked_reason' => 'Resolved',
        ]);
        DB::table('users')->where('id', $user->id)->update([
            'blocked_by' => $administrator->id,
        ]);

        app(UnblockUser::class)->handle($administrator, $user);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->fresh()->isBlocked());
    }

    public function test_blocking_fields_cannot_be_mass_assigned_or_set_through_registration(): void
    {
        $user = User::factory()->create();
        $user->fill([
            'blocked_at' => now(),
            'blocked_reason' => 'Mass assignment',
            'blocked_by' => $user->id,
        ]);

        $this->assertFalse($user->isBlocked());
        $this->assertNull($user->blocked_reason);
        $this->assertNull($user->blocked_by);

        $this->post('/register', [
            'name' => 'Registration User',
            'email' => 'registration-block-fields@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'password' => 'CorrectHorse42!',
            'password_confirmation' => 'CorrectHorse42!',
            'blocked_at' => now()->toDateTimeString(),
            'blocked_reason' => 'Forged',
            'blocked_by' => $user->id,
        ])->assertRedirect(route('home'));

        $registeredUser = User::query()
            ->where('email', 'registration-block-fields@example.test')
            ->firstOrFail();
        $this->assertFalse($registeredUser->isBlocked());
        $this->assertNull($registeredUser->blocked_reason);
        $this->assertNull($registeredUser->blocked_by);
    }

    public function test_user_view_displays_moderation_status_and_empty_history(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($administrator)
            ->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('Moderation')
            ->assertSee('Active')
            ->assertSee('No moderation history');
    }

    public function test_user_view_lists_moderation_events_and_block_details(): void
    {
        $administrator = $this->createAdmin(['name' => 'Moderator']);
        $user = User::factory()->create([
            'blocked_at' => now(),
            'blocked_reason' => 'Policy violation',
            'blocked_by' => $administrator->id,
        ]);
        UserModerationLog::query()->create([
            'user_id' => $user->id,
            'admin_id' => $administrator->id,
            'action' => 'blocked',
            'reason' => 'Policy violation',
            'created_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('Blocked')
            ->assertSee('Policy violation')
            ->assertSee('Moderator')
            ->assertSee('Moderation history')
            ->assertSee('Recent events');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAdmin(array $attributes = []): User
    {
        $administrator = User::factory()->create($attributes);

        DB::table('users')->where('id', $administrator->id)->update(['is_admin' => true]);

        return $administrator->fresh();
    }
}
