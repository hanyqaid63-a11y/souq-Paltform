<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorAccountSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_admin_credentials_work_on_the_supervisor_login_only(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'supervisor@example.test',
            'password' => 'CorrectHorse42!',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'CorrectHorse42!',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');

        $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'CorrectHorse42!',
        ])->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest('web');
    }

    public function test_legacy_user_supervisor_credentials_are_excluded_from_public_authentication(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'legacy-supervisor@example.test',
            'password' => 'CorrectHorse42!',
        ]);
        $legacyUser = User::factory()->create([
            'email' => $admin->email,
            'password' => 'CorrectHorse42!',
        ]);
        DB::table('users')
            ->where('id', $legacyUser->id)
            ->update(['is_admin' => true]);

        $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'CorrectHorse42!',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest('web');
        $this->assertDatabaseHas('users', [
            'id' => $legacyUser->id,
            'is_admin' => true,
        ]);
        $this->assertDatabaseHas('admins', ['id' => $admin->id]);
    }

    public function test_public_user_credentials_do_not_authenticate_on_the_supervisor_login(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'CorrectHorse42!',
        ]);
        $legacyUser = User::factory()->create([
            'email' => 'legacy-member@example.test',
            'password' => 'CorrectHorse42!',
        ]);
        DB::table('users')
            ->where('id', $legacyUser->id)
            ->update(['is_admin' => true]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'CorrectHorse42!',
            ])
            ->call('authenticate')
            ->assertHasFormErrors();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $legacyUser->email,
                'password' => 'CorrectHorse42!',
            ])
            ->call('authenticate')
            ->assertHasFormErrors();

        $this->assertGuest('admin');
        $this->assertDatabaseMissing('admins', ['email' => $user->email]);
    }

    public function test_legacy_user_admin_flag_does_not_grant_supervisor_panel_access(): void
    {
        $legacyUser = User::factory()->create();
        DB::table('users')
            ->where('id', $legacyUser->id)
            ->update(['is_admin' => true]);

        $this->actingAs($legacyUser, 'web')
            ->get('/supervisor')
            ->assertRedirect('/supervisor/login');
    }

    public function test_session_cookies_and_public_authentication_are_isolated_by_guard(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertCookie(config('session.cookie'));
        $this->get('/supervisor/login')
            ->assertOk()
            ->assertCookie('souq_admin_session');
    }

    public function test_admin_session_does_not_authenticate_the_public_site(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get('/')
            ->assertOk()
            ->assertSee('تسجيل الدخول');

        $this->assertGuest('web');
    }

    public function test_public_user_session_does_not_authenticate_the_supervisor_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/supervisor')
            ->assertRedirect('/supervisor/login');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_registration_rejects_an_email_already_owned_by_a_supervisor(): void
    {
        $admin = Admin::factory()->create(['email' => 'reserved@example.test']);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Public Member',
                'email' => $admin->email,
                'phone' => '01012345678',
                'whatsapp_number' => '01012345678',
                'password' => 'ValidPassword123!',
                'password_confirmation' => 'ValidPassword123!',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => $admin->email]);
    }

    public function test_profile_email_cannot_be_changed_to_a_supervisor_email(): void
    {
        $admin = Admin::factory()->create(['email' => 'reserved-profile@example.test']);
        $user = User::factory()->create([
            'email' => 'profile-member@example.test',
            'password' => 'CorrectHorse42!',
        ]);

        $this->from(route('profile'))
            ->actingAs($user, 'web')
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $admin->email,
                'email_current_password' => 'CorrectHorse42!',
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'bio' => $user->bio,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['email']);

        $this->assertSame('profile-member@example.test', $user->fresh()->email);
    }

    public function test_filament_user_command_creates_an_admin_for_the_supervisor_panel(): void
    {
        Artisan::call('make:filament-user', [
            '--panel' => 'supervisor',
            '--name' => 'Command Supervisor',
            '--email' => 'command-supervisor@example.test',
            '--password' => 'CorrectHorse42!',
        ]);

        $this->assertDatabaseHas('admins', [
            'name' => 'Command Supervisor',
            'email' => 'command-supervisor@example.test',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'command-supervisor@example.test',
        ]);
    }
}
