<?php

namespace Tests\Feature;

use App\Models\LegalPage;
use App\Models\User;
use Database\Seeders\LegalPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LegalPageSeeder::class);
        LegalPage::query()->update(['is_published' => true]);
    }

    public function test_registration_creates_and_authenticates_a_user(): void
    {
        $response = $this->post(route('register'), $this->validRegistrationData());

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'مستخدم جديد',
            'email' => 'new@example.com',
            'phone' => '01012345678',
            'whatsapp_number' => '01123456789',
            'address' => 'القاهرة',
        ]);
    }

    public function test_registration_does_not_accept_the_admin_flag(): void
    {
        $this->post(route('register'), $this->validRegistrationData([
            'is_admin' => true,
        ]))->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'is_admin' => false,
        ]);
    }

    public function test_guest_authentication_pages_render_in_arabic_rtl(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('register'));
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee(__('ui.access_log_privacy_notice'));
        $this->get(route('login'))->assertOk()->assertSee('lang="ar" dir="rtl"', false);
    }

    #[DataProvider('supportedPhoneFormats')]
    public function test_registration_normalizes_egyptian_phone_formats(string $phone): void
    {
        $response = $this->post(route('register'), $this->validRegistrationData([
            'phone' => $phone,
            'whatsapp_same_as_phone' => '1',
        ]));

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
        ]);
    }

    public static function supportedPhoneFormats(): array
    {
        return [
            'international prefix' => ['+201012345678'],
            'local leading zero' => ['01012345678'],
            'local without leading zero' => ['1012345678'],
            'Arabic-Indic digits' => ['٠١٠١٢٣٤٥٦٧٨'],
            'Persian digits' => ['۰۱۰۱۲۳۴۵۶۷۸'],
            'international prefix with separators' => ['0020 (10) 123-45678'],
        ];
    }

    #[DataProvider('invalidPhoneNumbers')]
    public function test_registration_rejects_invalid_egyptian_phone_numbers(string $phone): void
    {
        $response = $this->from(route('register'))->post(route('register'), $this->validRegistrationData([
            'phone' => $phone,
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['phone']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_passwords_longer_than_255_characters(): void
    {
        $password = str_repeat('A', 256);

        $this->from(route('register'))
            ->post(route('register'), $this->validRegistrationData([
                'password' => $password,
                'password_confirmation' => $password,
            ]))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public static function invalidPhoneNumbers(): array
    {
        return [
            'wrong length' => ['0101234567'],
            'unsupported prefix' => ['01312345678'],
        ];
    }

    public function test_registration_rejects_duplicate_email_addresses(): void
    {
        User::factory()->create(['email' => 'new@example.com']);

        $response = $this->from(route('register'))->post(route('register'), $this->validRegistrationData());

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['email']);
    }

    public function test_registration_rejects_duplicate_phone_numbers(): void
    {
        $existingUser = User::factory()->create(['phone' => '01012345678']);

        $response = $this->from(route('register'))->post(route('register'), $this->validRegistrationData([
            'phone' => '+20'.$existingUser->phone,
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['phone']);
    }

    public function test_registration_accepts_an_omitted_optional_address(): void
    {
        $data = $this->validRegistrationData();
        unset($data['address']);

        $response = $this->post(route('register'), $data);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'address' => null,
        ]);
    }

    public function test_registration_rejects_an_address_longer_than_500_characters(): void
    {
        $response = $this->from(route('register'))->post(route('register'), $this->validRegistrationData([
            'address' => str_repeat('ا', 501),
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['address']);
    }

    public function test_same_as_phone_option_overrides_a_different_posted_whatsapp_number(): void
    {
        $response = $this->post(route('register'), $this->validRegistrationData([
            'phone' => '1012345678',
            'whatsapp_number' => '01155554444',
            'whatsapp_same_as_phone' => '1',
        ]));

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
        ]);
    }

    public function test_whatsapp_number_is_required_when_it_is_not_the_phone_number(): void
    {
        $data = $this->validRegistrationData();
        unset($data['whatsapp_number']);

        $response = $this->from(route('register'))->post(route('register'), $data);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'whatsapp_number' => 'حقل رقم الواتس اب مطلوب.',
        ]);
    }

    public function test_whatsapp_number_is_validated_as_an_egyptian_mobile_number(): void
    {
        $response = $this->from(route('register'))->post(route('register'), $this->validRegistrationData([
            'whatsapp_number' => '01312345678',
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['whatsapp_number']);
    }

    public function test_login_authenticates_with_email_and_password(): void
    {
        $user = User::factory()->create(['password' => 'CorrectHorse42!']);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->getRememberToken());
    }

    public function test_login_shows_a_generic_error_for_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'known@example.com']);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'known@example.com',
            'password' => 'IncorrectPassword42!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
        ]);
        $this->assertGuest();
    }

    public function test_login_rejects_oversized_email_and_password_before_authentication(): void
    {
        $longEmail = str_repeat('a', 244).'@example.com';

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => $longEmail,
                'password' => str_repeat('x', 256),
            ])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_logout(): void
    {
        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_registration(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect(route('home'));
        $this->get(route('register'))->assertRedirect(route('home'));
    }

    public function test_authenticated_home_page_does_not_show_a_welcome_banner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee(__('ui.welcome', ['name' => $user->name]));
    }

    public function test_login_is_throttled_after_five_attempts_per_email_and_ip(): void
    {
        $payload = [
            'email' => 'unknown@example.com',
            'password' => 'IncorrectPassword42!',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), $payload)->assertSessionHasErrors(['email']);
        }

        $this->post(route('login'), $payload)->assertTooManyRequests();
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('register'), [])->assertSessionHasErrors(['name']);
        }

        $this->post(route('register'), [])->assertTooManyRequests();
    }

    private function validRegistrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'مستخدم جديد',
            'email' => 'new@example.com',
            'phone' => '01012345678',
            'whatsapp_number' => '01123456789',
            'address' => 'القاهرة',
            'governorate' => 'cairo',
            'password' => 'CorrectHorse42!',
            'password_confirmation' => 'CorrectHorse42!',
            'terms_consent' => '1',
        ], $overrides);
    }
}
