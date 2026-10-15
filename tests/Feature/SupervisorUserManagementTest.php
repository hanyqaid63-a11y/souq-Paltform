<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Admin;
use App\Models\LegalPage;
use App\Models\User;
use App\Models\UserAccessLog;
use Database\Seeders\LegalPageSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_guests_and_regular_users_cannot_access_user_management_routes(): void
    {
        $this->get('/supervisor/users')
            ->assertRedirect('/supervisor/login');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/supervisor/users')
            ->assertRedirect('/supervisor/login');

        $target = User::factory()->create();

        $this->get("/supervisor/users/{$target->id}")
            ->assertRedirect('/supervisor/login');

        $this->get("/supervisor/users/{$target->id}/edit")
            ->assertRedirect('/supervisor/login');
    }

    public function test_administrator_can_list_view_and_edit_existing_accounts(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create([
            'name' => 'Example Member',
            'email' => 'member@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01112345678',
            'address' => 'Cairo',
        ]);

        $this->actingAs($administrator, 'admin')
            ->get('/supervisor/users')
            ->assertOk()
            ->assertSee('Example Member')
            ->assertSee('member@example.test')
            ->assertSee('Account created');

        $this->get('/supervisor/users/create')
            ->assertNotFound();

        $this->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('Example Member')
            ->assertSee('member@example.test')
            ->assertSee('01012345678')
            ->assertSee('Last seen')
            ->assertDontSee($user->getAuthPassword(), false)
            ->assertDontSee($user->getRememberToken(), false);

        $this->get("/supervisor/users/{$user->id}/edit")
            ->assertOk()
            ->assertSee('Name')
            ->assertSee('Email')
            ->assertSee('New password')
            ->assertSee('Confirm new password')
            ->assertDontSee('remember_token', false)
            ->assertDontSee('last_seen_at', false)
            ->assertDontSee($user->getAuthPassword(), false)
            ->assertDontSee($user->getRememberToken(), false);
    }

    public function test_administrator_can_view_access_details_and_linked_matching_accounts(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create(['name' => 'Account With History']);
        $matchingUser = User::factory()->create([
            'name' => "Matching <script>alert('x')</script>",
        ]);
        UserAccessLog::query()->create([
            'user_id' => $user->id,
            'event' => 'register',
            'ip_address' => '203.0.113.31',
            'browser' => 'Chrome',
            'browser_version' => '120.0',
            'os' => 'Windows',
            'device_type' => 'desktop',
            'screen' => '1920x1080',
            'timezone' => 'Africa/Cairo',
            'language' => 'ar-EG',
            'device_hash' => str_repeat('a', 64),
            'user_agent' => 'Mozilla/5.0 secret not shown',
            'created_at' => now()->subDay(),
        ]);
        UserAccessLog::query()->create([
            'user_id' => $user->id,
            'event' => 'login',
            'ip_address' => '203.0.113.32',
            'browser' => 'Firefox',
            'os' => 'Linux',
            'device_type' => 'desktop',
            'screen' => '1366x768',
            'timezone' => 'Africa/Cairo',
            'language' => 'en-US',
            'device_hash' => str_repeat('b', 64),
            'created_at' => now(),
        ]);
        UserAccessLog::query()->create([
            'user_id' => $matchingUser->id,
            'event' => 'login',
            'ip_address' => '203.0.113.31',
            'device_hash' => str_repeat('a', 64),
            'created_at' => now(),
        ]);

        $url = UserResource::getUrl('view', ['record' => $matchingUser]);
        $this->actingAs($administrator, 'admin')
            ->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('Network &amp; device', false)
            ->assertSee('Registration')
            ->assertSee('Latest login')
            ->assertSee('203.0.113.31')
            ->assertSee('Firefox')
            ->assertSee('1920x1080')
            ->assertSee('Africa/Cairo')
            ->assertSee('ar-EG')
            ->assertSee('Last 20 access events')
            ->assertSee('Other accounts on the same IP')
            ->assertSee('Other accounts on the same device')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertDontSee('Mozilla/5.0 secret not shown')
            ->assertDontSee(str_repeat('a', 64))
            ->assertSee((string) $matchingUser->id)
            ->assertSee($url);
    }

    public function test_access_account_lists_are_limited_to_twenty_and_exclude_the_viewed_account(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create(['name' => 'Viewed Account']);
        $sharedIp = '203.0.113.41';
        $sharedDeviceHash = str_repeat('c', 64);
        UserAccessLog::query()->create([
            'user_id' => $user->id,
            'event' => 'register',
            'ip_address' => $sharedIp,
            'device_hash' => $sharedDeviceHash,
            'created_at' => now(),
        ]);

        for ($index = 0; $index < 21; $index++) {
            $matchingUser = User::factory()->create([
                'name' => sprintf('Shared Account %02d', $index),
            ]);
            UserAccessLog::query()->create([
                'user_id' => $matchingUser->id,
                'event' => 'login',
                'ip_address' => $sharedIp,
                'device_hash' => $sharedDeviceHash,
                'created_at' => now(),
            ]);
        }

        $this->actingAs($administrator, 'admin')
            ->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('21')
            ->assertSee('Shared Account 00')
            ->assertSee('Shared Account 19')
            ->assertDontSee('Shared Account 20');
    }

    public function test_account_without_access_logs_renders_the_empty_state(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->get("/supervisor/users/{$user->id}")
            ->assertOk()
            ->assertSee('Network &amp; device', false)
            ->assertSee('No data recorded');
    }

    public function test_administrator_can_edit_contact_details_and_phone_values_are_normalized(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Updated Member',
                'email' => 'updated@example.test',
                'phone' => '+20 101 234 5678',
                'whatsapp_number' => '01112345678',
                'address' => 'Giza',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Updated Member', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertSame('01012345678', $user->phone);
        $this->assertSame('01112345678', $user->whatsapp_number);
        $this->assertSame('Giza', $user->address);
    }

    public function test_administrator_can_update_a_user_password_with_confirmation(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create(['password' => 'OldValidPassword123!']);

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => 'NewValidPassword456!',
                'password_confirmation' => 'NewValidPassword456!',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('NewValidPassword456!', $user->fresh()->password));
    }

    public function test_blank_password_keeps_the_existing_password_and_mismatched_confirmation_is_rejected(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create(['password' => 'OldValidPassword123!']);
        $existingHash = $user->password;

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($existingHash, $user->fresh()->password);

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => 'NewValidPassword456!',
                'password_confirmation' => 'NotTheSamePassword456!',
            ])
            ->call('save')
            ->assertHasFormErrors(['password' => 'confirmed']);

        $this->assertSame($existingHash, $user->fresh()->password);
    }

    public function test_email_must_remain_unique_when_an_account_is_edited(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $anotherUser->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
            ])
            ->call('save')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertNotSame($anotherUser->email, $user->fresh()->email);
    }

    public function test_public_user_email_must_not_overlap_a_supervisor_email(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $administrator->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
            ])
            ->call('save')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertNotSame($administrator->email, $user->fresh()->email);
    }

    public function test_phone_must_remain_unique_when_an_account_is_edited(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Livewire::actingAs($administrator, 'admin')
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $anotherUser->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
            ])
            ->call('save')
            ->assertHasFormErrors(['phone' => 'unique']);

        $this->assertNotSame($anotherUser->phone, $user->fresh()->phone);
    }

    public function test_supervisor_accounts_are_separate_from_user_management_records(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        $this->assertTrue(Gate::forUser($administrator)->allows('delete', $user));
        $this->assertDatabaseHas('admins', ['id' => $administrator->id]);
        $this->assertDatabaseMissing('users', ['email' => $administrator->email]);
    }

    public function test_administrator_can_delete_another_account_after_confirmation(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator, 'admin')
            ->test(ListUsers::class)
            ->assertTableActionVisible('delete', $user)
            ->callTableAction('delete', $user);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('admins', ['id' => $administrator->id]);
    }

    public function test_public_registration_does_not_allow_admin_status_to_be_set(): void
    {
        $this->seed(LegalPageSeeder::class);
        LegalPage::query()->update(['is_published' => true]);

        $this->post('/register', [
            'name' => 'Public User',
            'email' => 'public@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'address' => null,
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
            'terms_consent' => '1',
            'is_admin' => true,
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'public@example.test',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAdmin(array $attributes = []): Admin
    {
        return Admin::factory()->create($attributes);
    }
}
