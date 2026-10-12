<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
            ->assertForbidden();

        $target = User::factory()->create();

        $this->get("/supervisor/users/{$target->id}")
            ->assertForbidden();

        $this->get("/supervisor/users/{$target->id}/edit")
            ->assertForbidden();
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

        $this->actingAs($administrator)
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

    public function test_administrator_can_edit_contact_details_and_phone_values_are_normalized(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Updated Member',
                'email' => 'updated@example.test',
                'phone' => '+20 101 234 5678',
                'whatsapp_number' => '01112345678',
                'address' => 'Giza',
                'is_admin' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Updated Member', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertSame('01012345678', $user->phone);
        $this->assertSame('01112345678', $user->whatsapp_number);
        $this->assertSame('Giza', $user->address);
        $this->assertFalse($user->is_admin);
    }

    public function test_administrator_can_update_a_user_password_with_confirmation(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create(['password' => 'OldValidPassword123!']);

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => 'NewValidPassword456!',
                'password_confirmation' => 'NewValidPassword456!',
                'is_admin' => false,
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

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => '',
                'password_confirmation' => '',
                'is_admin' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($existingHash, $user->fresh()->password);

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'password' => 'NewValidPassword456!',
                'password_confirmation' => 'NotTheSamePassword456!',
                'is_admin' => false,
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

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $anotherUser->email,
                'phone' => $user->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'is_admin' => false,
            ])
            ->call('save')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertNotSame($anotherUser->email, $user->fresh()->email);
    }

    public function test_phone_must_remain_unique_when_an_account_is_edited(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $anotherUser->phone,
                'whatsapp_number' => $user->whatsapp_number,
                'address' => $user->address,
                'is_admin' => false,
            ])
            ->call('save')
            ->assertHasFormErrors(['phone' => 'unique']);

        $this->assertNotSame($anotherUser->phone, $user->fresh()->phone);
    }

    public function test_administrator_cannot_delete_their_own_account_or_change_their_admin_status(): void
    {
        $administrator = $this->createAdmin();

        $this->assertFalse(Gate::forUser($administrator)->allows('delete', $administrator));

        Livewire::actingAs($administrator)
            ->test(EditUser::class, ['record' => $administrator->getKey()])
            ->fillForm([
                'name' => $administrator->name,
                'email' => $administrator->email,
                'phone' => $administrator->phone,
                'whatsapp_number' => $administrator->whatsapp_number,
                'address' => $administrator->address,
                'is_admin' => false,
            ])
            ->call('save')
            ->assertHasErrors('data.is_admin');

        $this->assertTrue($administrator->fresh()->is_admin);
    }

    public function test_administrator_can_delete_another_account_after_confirmation(): void
    {
        $administrator = $this->createAdmin();
        $user = User::factory()->create();

        Livewire::actingAs($administrator)
            ->test(ListUsers::class)
            ->assertTableActionHidden('delete', $administrator)
            ->assertTableActionVisible('delete', $user)
            ->callTableAction('delete', $user);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $administrator->id]);
    }

    public function test_public_registration_does_not_allow_admin_status_to_be_set(): void
    {
        $this->post('/register', [
            'name' => 'Public User',
            'email' => 'public@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'address' => null,
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
            'is_admin' => true,
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'public@example.test',
            'is_admin' => false,
        ]);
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
