<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Admin;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ContentReportNotification;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_a_password_signs_out_every_other_session(): void
    {
        $user = User::factory()->create();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();
        Auth::forgetGuards();
        $this->get(route('profile'))->assertOk();

        User::query()->findOrFail($user->id)->update(['password' => 'changed-on-another-device']);
        Auth::forgetGuards();

        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_the_session_that_changes_the_password_stays_signed_in(): void
    {
        $user = User::factory()->create();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        Auth::forgetGuards();

        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'a-brand-new-password',
            'password_confirmation' => 'a-brand-new-password',
        ])->assertSessionHasNoErrors();
        Auth::forgetGuards();

        $this->get(route('profile'))->assertOk();
    }

    public function test_supervisor_password_reset_revokes_remember_me_tokens(): void
    {
        $user = User::factory()->create(['remember_token' => 'stolen-remember-token']);
        $this->actingAs(Admin::factory()->create(), 'admin');
        Filament::setCurrentPanel(Filament::getPanel('supervisor'));

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm([
                'password' => 'a-brand-new-password',
                'password_confirmation' => 'a-brand-new-password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotSame('stolen-remember-token', $user->refresh()->remember_token);
    }

    public function test_login_hashes_the_password_even_when_the_account_does_not_exist(): void
    {
        $hasher = Mockery::mock($this->app->make('hash'))->makePartial();
        $hasher->shouldReceive('make')->once()->with('some-password')->andReturn('unused');
        Hash::swap($hasher);

        $this->post(route('login'), ['email' => 'nobody@example.test', 'password' => 'some-password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_login_is_limited_per_ip_across_different_accounts(): void
    {
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->post(route('login'), ['email' => "victim{$attempt}@example.test", 'password' => 'guess'])
                ->assertRedirect();
        }

        $this->post(route('login'), ['email' => 'victim31@example.test', 'password' => 'guess'])
            ->assertTooManyRequests();
    }

    public function test_profile_update_cannot_be_used_to_brute_force_the_current_password(): void
    {
        $this->actingAs(User::factory()->create());

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->put(route('profile.update'), ['email' => 'new@example.test', 'email_current_password' => "guess{$attempt}"])
                ->assertSessionHasErrors('email_current_password');
        }

        $this->put(route('profile.update'), ['email' => 'new@example.test', 'email_current_password' => 'guess6'])
            ->assertTooManyRequests();
        $this->put(route('profile.update'), ['name' => 'Without a password'])->assertRedirect();
    }

    public function test_browsing_does_not_consume_the_registration_rate_limit(): void
    {
        for ($visit = 1; $visit <= 6; $visit++) {
            $this->get(route('posts.hashtags.popular'))->assertOk();
        }

        $this->post('/register', [])->assertRedirect();
    }

    public function test_oversized_profile_images_are_rejected_before_they_are_decoded(): void
    {
        $bits = (16383 - 1) | ((16383 - 1) << 14);
        $chunk = "\x2f".pack('V', $bits).str_repeat("\0", 32);
        $webp = 'RIFF'.pack('V', strlen($chunk) + 13).'WEBPVP8L'.pack('V', strlen($chunk)).$chunk."\0";

        $this->actingAs(User::factory()->create())
            ->post(route('profile.avatar.store'), [
                'avatar' => UploadedFile::fake()->createWithContent('bomb.webp', $webp),
            ])
            ->assertSessionHasErrors(['avatar' => __('validation.profile_image.dimensions', [
                'max' => (int) config('souq.profile_image.max_dimension_px'),
            ])]);
    }

    public function test_published_post_images_are_never_stored_by_shared_caches(): void
    {
        Storage::fake('posts_private');
        $post = Post::factory()->create(['status' => 'published', 'published_at' => now()]);
        $path = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        Storage::disk('posts_private')->put($path, 'image');
        $image = $post->images()->create(['path' => $path, 'width' => 1, 'height' => 1, 'size_bytes' => 5, 'sort_order' => 0]);

        $response = $this->get(route('posts.images.show', $image))->assertOk();

        $this->assertNotEmpty($response->headers->getCookies());
        $this->assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_post_images_with_unexpected_keys_fail_validation_instead_of_crashing(): void
    {
        Storage::fake('posts_private');

        $this->actingAs(User::factory()->create())
            ->post(route('posts.store'), [
                'caption' => 'Malformed upload',
                'governorate' => 'cairo',
                'images' => ['unexpected' => UploadedFile::fake()->image('photo.jpg', 400, 400)],
            ])
            ->assertSessionHasErrors('images');
    }

    public function test_the_private_disk_is_not_exposed_through_framework_file_routes(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
    }

    public function test_responses_carry_a_baseline_content_security_policy(): void
    {
        $policy = "base-uri 'self'; object-src 'none'; frame-ancestors 'none'";

        $this->get(route('login'))->assertHeader('Content-Security-Policy', $policy);
        $this->get('/supervisor/login')->assertHeader('Content-Security-Policy', $policy);
    }

    public function test_repeated_reports_of_the_same_post_do_not_flood_the_moderation_queue(): void
    {
        $post = Post::factory()->create(['status' => 'published', 'published_at' => now()]);
        $this->actingAs(User::factory()->create());

        $this->post(route('posts.reports.store', $post), ['reason' => 'Spam'])->assertRedirect(route('home'));
        $this->post(route('posts.reports.store', $post), ['reason' => 'Spam again'])->assertRedirect(route('home'));
        $this->assertSame(1, ContentReport::query()->count());

        $this->actingAs(User::factory()->create())
            ->post(route('posts.reports.store', $post), ['reason' => 'Also spam']);
        $this->assertSame(2, ContentReport::query()->count());
    }

    public function test_deleting_an_account_also_deletes_its_uploaded_files(): void
    {
        Storage::fake('posts_private');
        Storage::fake('public');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $avatar = 'profiles/'.$user->id.'/avatar.webp';
        $otherAvatar = 'profiles/'.$other->id.'/avatar.webp';
        $user->forceFill(['avatar_path' => $avatar])->save();
        $post = Post::factory()->for($user)->create();
        $image = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        $post->images()->create(['path' => $image, 'width' => 1, 'height' => 1, 'size_bytes' => 1, 'sort_order' => 0]);
        Storage::disk('public')->put($avatar, 'x');
        Storage::disk('public')->put($otherAvatar, 'x');
        Storage::disk('posts_private')->put($image, 'x');

        $this->actingAs(Admin::factory()->create(), 'admin');
        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
        $report = ContentReport::factory()->create();
        $user->notify(new ContentReportNotification($report->refresh()));
        Livewire::test(ViewUser::class, ['record' => $user->id])->callAction(DeleteAction::class);

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $user->id, 'notifiable_type' => User::class]);
        Storage::disk('public')->assertMissing($avatar);
        Storage::disk('posts_private')->assertMissing($image);
        Storage::disk('public')->assertExists($otherAvatar);
    }

    public function test_the_default_seeder_creates_no_known_credentials_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->count());
    }

    public function test_guests_are_denied_by_every_account_and_supervisor_page(): void
    {
        foreach (['profile', 'my-posts', 'posts.create', 'notifications.index', 'legal.consent.show'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        foreach (Route::getRoutes()->getRoutesByMethod()['GET'] as $route) {
            if (! str_starts_with($route->uri(), 'supervisor') || $route->uri() === 'supervisor/login') {
                continue;
            }

            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $this->actingAs(User::factory()->create(), 'web');
            $status = $this->get('/'.$uri)->getStatusCode();
            $this->assertContains($status, [302, 403, 404], $uri);
        }
    }

    public function test_null_byte_passwords_do_not_reveal_whether_an_account_exists(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, 'nobody@example.test'] as $email) {
            $this->post(route('login'), ['email' => $email, 'password' => "a\0b"])
                ->assertRedirect()
                ->assertSessionHasErrors('password');
        }
    }

    public function test_invalid_utf8_is_refused_before_it_reaches_the_database(): void
    {
        $this->post('/register', ['name' => "\xff\xfe"])->assertBadRequest();
        $this->get('/?q=%FF')->assertBadRequest();
        $this->get('/?q='.rawurlencode('سيارة'))->assertOk();
    }

    public function test_png_images_that_would_exhaust_memory_are_refused_before_decoding(): void
    {
        Storage::fake('posts_private');
        $header = 'IHDR'.pack('NNCCCCC', 6000, 4000, 8, 6, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));

        $this->actingAs(User::factory()->create())
            ->post(route('posts.store'), [
                'caption' => 'Large PNG',
                'governorate' => 'cairo',
                'images' => [UploadedFile::fake()->createWithContent('large.png', $png)],
            ])
            ->assertSessionHasErrors(['images.0' => __('validation.posts.image_dimensions', [
                'min' => (int) config('souq.posts.min_dimension_px'),
                'max' => (int) config('souq.posts.max_dimension_px'),
            ])]);
    }

    public function test_unreadable_images_fail_validation_instead_of_crashing(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('posts.store'), [
                'caption' => 'Not an image',
                'governorate' => 'cairo',
                'images' => [UploadedFile::fake()->createWithContent('page.jpg', '<html>')],
            ])
            ->assertSessionHasErrors('images.0');
    }

    public function test_json_not_found_responses_do_not_reveal_class_names(): void
    {
        $this->getJson('/posts/999999')->assertNotFound()->assertExactJson(['message' => 'Not Found']);
    }

    public function test_invisible_characters_in_the_email_do_not_bypass_the_account_login_limit(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), ['email' => 'victim@example.test', 'password' => 'guess']);
        }

        $this->post(route('login'), ['email' => "victim@example\u{200B}.test", 'password' => 'guess'])
            ->assertTooManyRequests();
    }
}
