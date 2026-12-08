<?php

namespace Tests\Feature;

use App\Actions\UpdateProfileImage;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, string>
     */
    private array $temporaryUploads = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryUploads as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_guests_are_redirected_from_every_profile_route(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->put('/profile', [])->assertRedirect(route('login'));
        $this->put('/profile/password', [])->assertRedirect(route('login'));
        $this->post('/profile/avatar', [])->assertRedirect(route('login'));
        $this->delete('/profile/avatar')->assertRedirect(route('login'));
        $this->post('/profile/cover', [])->assertRedirect(route('login'));
        $this->delete('/profile/cover')->assertRedirect(route('login'));
    }

    public function test_blocked_users_are_redirected_from_their_profile(): void
    {
        $user = User::factory()->create();
        $user->blocked_at = now();
        $user->save();

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => __('ui.account_suspended'),
            ]);

        $this->assertGuest();

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileData($user, ['name' => 'Blocked edit']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => __('ui.account_suspended'),
            ]);
        $this->assertSame($user->name, $user->fresh()->name);
    }

    public function test_profile_renders_in_arabic_with_empty_image_placeholders_and_tabs(): void
    {
        $user = User::factory()->create([
            'name' => 'سلمى',
            'bio' => null,
            'avatar_path' => null,
            'cover_path' => null,
        ]);

        $response = $this->actingAs($user)->get(route('profile'));

        $response->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('name="robots" content="noindex, nofollow, noarchive"', false)
            ->assertSee('name="description" content="إدارة الملف الشخصي وبيانات الحساب وإعداداته."', false)
            ->assertSee('الرئيسية')
            ->assertSee('section class="rounded-[30px]', false)
            ->assertSee('overflow-hidden rounded-t-[30px]', false)
            ->assertSee('data-upload-actions', false)
            ->assertSee('id="cover-placeholder"', false)
            ->assertSee('absolute inset-x-0 top-0', false)
            ->assertSee('id="avatar-placeholder"', false)
            ->assertSee('accept="image/*"', false)
            ->assertSee('data-convert-to-webp', false)
            ->assertSee('createImageBitmap(file)', false)
            ->assertSee('href="#overview"', false)
            ->assertSee('href="#edit-info"', false)
            ->assertSee('href="#change-password"', false)
            ->assertSee('data-profile-whatsapp-field', false)
            ->assertSee('URL.createObjectURL(file)', false)
            ->assertSee('image/webp', false)
            ->assertSee(__('ui.edit_cover'))
            ->assertDontSee(__('ui.remove_cover'))
            ->assertSee(__('ui.edit_profile'));
    }

    public function test_profile_escapes_user_supplied_text(): void
    {
        $user = User::factory()->create([
            'bio' => '<script>alert("profile")</script>',
        ]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;profile&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("profile")</script>', false);
    }

    public function test_signed_in_home_links_to_profile_without_showing_contact_details(): void
    {
        $user = User::factory()->create([
            'email' => 'private@example.com',
            'phone' => '01012345678',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('profile'))
            ->assertDontSee($user->email)
            ->assertDontSee($user->phone);
    }

    public function test_avatar_and_cover_uploads_are_reencoded_to_configured_webp_sizes(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $avatarUpload = $this->webpUpload('untrusted-name.jpg', 300, 250);
        $this->assertSame('image/webp', $avatarUpload->getMimeType());
        $this->assertSame(IMAGETYPE_WEBP, getimagesize($avatarUpload->getRealPath())[2]);

        $avatarResponse = $this->actingAs($user)->post(route('profile.avatar.store'), [
            'avatar' => $avatarUpload,
            'is_admin' => true,
            'avatar_path' => 'profiles/another-user/forged.webp',
            'blocked_at' => now()->toDateTimeString(),
            'last_seen_at' => null,
        ]);

        $avatarResponse->assertRedirect(route('profile').'#overview');
        $avatarPath = $user->fresh()->avatar_path;
        $this->assertIsString($avatarPath);
        $this->assertMatchesRegularExpression(
            '~\Aprofiles/'.$user->getKey().'/[0-9A-HJKMNP-TV-Z]{26}\.webp\z~',
            $avatarPath,
        );
        Storage::disk('public')->assertExists($avatarPath);
        $avatarInfo = getimagesize(Storage::disk('public')->path($avatarPath));
        $this->assertSame([400, 400], [$avatarInfo[0], $avatarInfo[1]]);
        $this->assertSame('image/webp', $avatarInfo['mime']);

        $this->post(route('profile.cover.store'), [
            'cover' => $this->webpUpload('cover-input.webp', 1200, 900),
        ])->assertRedirect(route('profile').'#overview');

        $coverPath = $user->fresh()->cover_path;
        $this->assertIsString($coverPath);
        $this->assertMatchesRegularExpression(
            '~\Aprofiles/'.$user->getKey().'/[0-9A-HJKMNP-TV-Z]{26}\.webp\z~',
            $coverPath,
        );
        Storage::disk('public')->assertExists($coverPath);
        $coverInfo = getimagesize(Storage::disk('public')->path($coverPath));
        $this->assertSame([1600, 600], [$coverInfo[0], $coverInfo[1]]);
        $this->assertSame('image/webp', $coverInfo['mime']);

        $user->refresh();
        $this->assertFalse((bool) $user->getRawOriginal('is_admin'));
        $this->assertSame($avatarPath, $user->avatar_path);
        $this->assertSame($coverPath, $user->cover_path);
        $this->assertSame(Storage::disk('public')->url($avatarPath), $user->avatar_url);
        $this->assertSame(Storage::disk('public')->url($coverPath), $user->cover_url);

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee($user->avatar_url, false)
            ->assertSee($user->cover_url, false)
            ->assertDontSee(__('ui.edit_cover'))
            ->assertSee('class="mb-0 ms-auto"', false)
            ->assertSee(__('ui.remove_cover'));
    }

    public function test_non_webp_uploads_are_rejected_without_storing_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $uploads = [
            $this->uploadedFile('photo.jpg', $this->rasterContents('jpeg', 240, 240)),
            $this->uploadedFile('photo.png', $this->rasterContents('png', 240, 240)),
            $this->uploadedFile('photo.gif', $this->rasterContents('gif', 240, 240)),
            $this->uploadedFile('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            $this->uploadedFile('renamed.webp', $this->rasterContents('png', 240, 240)),
            $this->uploadedFile('renamed.webp', '<?php echo "not an image";'),
        ];

        foreach ($uploads as $upload) {
            $this->actingAs($user)
                ->post(route('profile.avatar.store'), ['avatar' => $upload])
                ->assertSessionHasErrors([
                    'avatar' => __('validation.profile_image.webp'),
                ]);
        }

        $this->assertSame([], Storage::disk('public')->allFiles('profiles'));
        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_upload_rejects_more_than_one_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), [
                'avatar' => $this->webpUpload('avatar.webp', 220, 220),
                'extra' => $this->webpUpload('extra.webp', 220, 220),
            ])
            ->assertSessionHasErrors([
                'avatar' => __('validation.profile_image.single'),
            ]);

        $this->assertSame([], Storage::disk('public')->allFiles('profiles'));
    }

    public function test_avatar_upload_rejects_files_above_the_configured_size(): void
    {
        Storage::fake('public');
        config(['souq.profile_image.avatar_max_kb' => 1]);
        $user = User::factory()->create();
        $upload = $this->webpUpload('large.webp', 200, 200, true);
        $this->assertGreaterThan(1024, $upload->getSize());

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => $upload])
            ->assertSessionHasErrors([
                'avatar' => __('validation.profile_image.size', ['max' => 1]),
            ]);

        $this->assertSame([], Storage::disk('public')->allFiles('profiles'));
    }

    public function test_avatar_and_cover_uploads_reject_out_of_range_dimensions(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), [
                'avatar' => $this->webpUpload('too-small.webp', 199, 200),
            ])
            ->assertSessionHasErrors([
                'avatar' => __('validation.profile_image.dimensions', ['max' => 4000]),
            ]);

        $this->post(route('profile.cover.store'), [
            'cover' => $this->webpUpload('too-narrow.webp', 799, 600),
        ])->assertSessionHasErrors([
            'cover' => __('validation.profile_image.dimensions', ['max' => 4000]),
        ]);

        config(['souq.profile_image.max_dimension_px' => 250]);
        $this->post(route('profile.avatar.store'), [
            'avatar' => $this->webpUpload('too-wide.webp', 300, 300),
        ])->assertSessionHasErrors([
            'avatar' => __('validation.profile_image.dimensions', ['max' => 250]),
        ]);

        $this->assertSame([], Storage::disk('public')->allFiles('profiles'));
    }

    public function test_replacing_and_removing_images_only_deletes_the_owners_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $oldAvatar = 'profiles/'.$user->getKey().'/old-avatar.webp';
        $oldCover = 'profiles/'.$user->getKey().'/old-cover.webp';
        $otherAvatar = 'profiles/'.$otherUser->getKey().'/other-avatar.webp';
        Storage::disk('public')->put($oldAvatar, 'old avatar');
        Storage::disk('public')->put($oldCover, 'old cover');
        Storage::disk('public')->put($otherAvatar, 'other user');
        $user->avatar_path = $oldAvatar;
        $user->cover_path = $oldCover;
        $user->save();

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), [
                'avatar' => $this->webpUpload('replacement.webp', 220, 220),
            ])
            ->assertRedirect(route('profile').'#overview');

        $newAvatar = $user->fresh()->avatar_path;
        Storage::disk('public')->assertMissing($oldAvatar);
        Storage::disk('public')->assertExists($oldCover);
        Storage::disk('public')->assertExists($otherAvatar);

        $this->delete(route('profile.avatar.destroy'))->assertRedirect(route('profile').'#overview');
        $this->delete(route('profile.cover.destroy'))->assertRedirect(route('profile').'#overview');

        $user->refresh();
        $this->assertNull($user->avatar_path);
        $this->assertNull($user->cover_path);
        Storage::disk('public')->assertMissing($newAvatar);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($otherAvatar);
    }

    public function test_failed_image_storage_keeps_the_existing_image_and_database_path(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $oldAvatar = 'profiles/'.$user->getKey().'/existing.webp';
        Storage::disk('public')->put($oldAvatar, 'existing image');
        $user->avatar_path = $oldAvatar;
        $user->save();
        $oldAvatarFile = Storage::disk('public')->path($oldAvatar);

        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        $disk->shouldReceive('delete')->once()->with(Mockery::type('string'))->andReturn(true);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        try {
            app(UpdateProfileImage::class)->updateAvatar($user, $this->webpUpload('replacement.webp', 220, 220));
            $this->fail('The storage failure should be surfaced.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unable to store the profile image.', $exception->getMessage());
        }
        $this->assertSame($oldAvatar, $user->fresh()->avatar_path);
        $this->assertSame($oldAvatar, $user->fresh()->avatar_path);
        $this->assertFileExists($oldAvatarFile);
    }

    public function test_profile_update_normalizes_numbers_and_allows_existing_unique_values(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'phone' => '01012345678',
            'whatsapp_number' => '01123456789',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileData($user, [
                'phone' => '+20 101 234 5678',
                'whatsapp_number' => '01199998888',
                'whatsapp_same_as_phone' => '1',
                'bio' => 'نبذة جديدة',
                'name' => 'اسم جديد',
                'address' => 'عنوان جديد',
            ]))
            ->assertRedirect(route('profile').'#edit-info')
            ->assertSessionHas('status', __('ui.profile_updated'));

        $user->refresh();
        $this->assertSame('01012345678', $user->phone);
        $this->assertSame('01012345678', $user->whatsapp_number);
        $this->assertSame('نبذة جديدة', $user->bio);
        $this->assertSame('اسم جديد', $user->name);
        $this->assertSame('عنوان جديد', $user->address);
        $this->assertSame('owner@example.com', $user->email);
    }

    public function test_profile_requires_a_valid_whatsapp_number_when_not_using_the_phone(): void
    {
        $user = User::factory()->create();
        $data = $this->profileData($user, [
            'whatsapp_same_as_phone' => '0',
        ]);
        unset($data['whatsapp_number']);

        $this->actingAs($user)
            ->from(route('profile').'#edit-info')
            ->put(route('profile.update'), $data)
            ->assertSessionHasErrors(['whatsapp_number']);

        $this->put(route('profile.update'), $this->profileData($user, [
            'whatsapp_same_as_phone' => '0',
            'whatsapp_number' => '01312345678',
        ]))->assertSessionHasErrors(['whatsapp_number']);
    }

    public function test_profile_update_rejects_another_users_email_and_phone(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile').'#edit-info')
            ->put(route('profile.update'), $this->profileData($user, [
                'email' => $otherUser->email,
                'phone' => $otherUser->phone,
            ]))
            ->assertSessionHasErrors(['email', 'phone']);

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame($user->phone, $user->fresh()->phone);
    }

    public function test_email_change_requires_the_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'CorrectHorse42!',
        ]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->put(route('profile.update'), $this->profileData($user, [
                'email' => 'updated@example.com',
            ]))
            ->assertSessionHasErrors([
                'email_current_password' => __('ui.email_password_required'),
            ]);

        $this->put(route('profile.update'), $this->profileData($user, [
            'email' => 'updated@example.com',
            'email_current_password' => 'CorrectHorse42!',
        ]))->assertRedirect(route('profile').'#edit-info');

        $this->assertSame('updated@example.com', $user->fresh()->email);
    }

    public function test_email_change_rejects_a_current_password_longer_than_255_characters(): void
    {
        $user = User::factory()->create([
            'password' => 'CorrectHorse42!',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileData($user, [
                'email' => 'updated@example.com',
                'email_current_password' => str_repeat('x', 256),
            ]))
            ->assertSessionHasErrors(['email_current_password']);

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_password_change_rejects_credentials_longer_than_255_characters(): void
    {
        $user = User::factory()->create([
            'password' => 'CorrectHorse42!',
        ]);
        $newPassword = str_repeat('x', 256);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => str_repeat('x', 256),
                'password' => 'NewHorse42!',
                'password_confirmation' => 'NewHorse42!',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->put(route('profile.password.update'), [
            'current_password' => 'CorrectHorse42!',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('CorrectHorse42!', $user->fresh()->password));
    }

    public function test_profile_requests_ignore_protected_and_image_path_fields(): void
    {
        $user = User::factory()->create();
        $user->last_seen_at = now();
        $user->save();
        $lastSeen = $user->last_seen_at->toDateTimeString();

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileData($user, [
                'is_admin' => true,
                'blocked_at' => now()->addDay()->toDateTimeString(),
                'blocked_reason' => 'forged',
                'blocked_by' => 999,
                'last_seen_at' => null,
                'avatar_path' => 'profiles/999/forged.webp',
                'cover_path' => 'profiles/999/forged.webp',
            ]))
            ->assertRedirect(route('profile').'#edit-info');

        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'UpdatedHorse42!',
            'password_confirmation' => 'UpdatedHorse42!',
            'is_admin' => true,
            'blocked_at' => now()->addDay()->toDateTimeString(),
            'last_seen_at' => null,
            'avatar_path' => 'profiles/999/forged.webp',
            'cover_path' => 'profiles/999/forged.webp',
        ])->assertRedirect(route('profile').'#change-password');

        $user->refresh();
        $this->assertFalse((bool) $user->getRawOriginal('is_admin'));
        $this->assertNull($user->blocked_at);
        $this->assertNull($user->blocked_reason);
        $this->assertNull($user->blocked_by);
        $this->assertSame($lastSeen, $user->last_seen_at->toDateTimeString());
        $this->assertNull($user->avatar_path);
        $this->assertNull($user->cover_path);
        $this->assertFalse($user->isFillable('is_admin'));
        $this->assertFalse($user->isFillable('avatar_path'));
        $this->assertFalse($user->isFillable('cover_path'));
    }

    public function test_password_change_rejects_a_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'CorrectHorse42!',
        ]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->put(route('profile.password.update'), [
                'current_password' => 'WrongHorse42!',
                'password' => 'UpdatedHorse42!',
                'password_confirmation' => 'UpdatedHorse42!',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->assertTrue(Hash::check('CorrectHorse42!', $user->fresh()->password));
        $this->get(route('profile'))
            ->assertOk()
            ->assertDontSee('WrongHorse42!')
            ->assertDontSee('UpdatedHorse42!');
    }

    public function test_password_change_rotates_remember_token_and_keeps_the_user_signed_in(): void
    {
        $user = User::factory()->create([
            'password' => 'CorrectHorse42!',
        ]);
        $rememberToken = $user->remember_token;

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'CorrectHorse42!',
                'password' => 'UpdatedHorse42!',
                'password_confirmation' => 'UpdatedHorse42!',
                'is_admin' => true,
                'avatar_path' => 'profiles/999/forged.webp',
            ])
            ->assertRedirect(route('profile').'#change-password')
            ->assertSessionHas('status', __('ui.password_updated'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertTrue(Hash::check('UpdatedHorse42!', $user->fresh()->password));
        $this->assertNotSame($rememberToken, $user->fresh()->remember_token);
        $this->assertFalse((bool) $user->fresh()->getRawOriginal('is_admin'));
        $this->assertNull($user->fresh()->avatar_path);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->from(route('login'))
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectHorse42!',
            ])
            ->assertSessionHasErrors(['email']);
    }

    public function test_password_change_is_throttled_per_user(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->put(route('profile.password.update'), [
                    'current_password' => 'wrong',
                    'password' => 'UpdatedHorse42!',
                    'password_confirmation' => 'UpdatedHorse42!',
                ])
                ->assertSessionHasErrors(['current_password']);
        }

        $this->put(route('profile.password.update'), [
            'current_password' => 'wrong',
            'password' => 'UpdatedHorse42!',
            'password_confirmation' => 'UpdatedHorse42!',
        ])->assertTooManyRequests();
    }

    public function test_image_uploads_are_throttled_per_user(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($user)
                ->post(route('profile.avatar.store'), [])
                ->assertSessionHasErrors(['avatar']);
        }

        $this->post(route('profile.avatar.store'), [])->assertTooManyRequests();
    }

    private function profileData(User $user, array $overrides = []): array
    {
        return array_replace([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'whatsapp_number' => $user->whatsapp_number,
            'address' => $user->address,
            'governorate' => $user->governorate?->value ?? 'cairo',
            'bio' => $user->bio,
        ], $overrides);
    }

    private function webpUpload(string $name, int $width, int $height, bool $noise = false): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        if ($noise) {
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $color = imagecolorallocate(
                        $image,
                        ($x * 73 + $y * 17) % 256,
                        ($x * 31 + $y * 97) % 256,
                        ($x * 53 + $y * 41) % 256,
                    );
                    imagesetpixel($image, $x, $y, $color);
                }
            }
        } else {
            $color = imagecolorallocate($image, 25, 90, 140);
            imagefill($image, 0, 0, $color);
        }

        ob_start();
        $encoded = imagewebp($image, null, 100);
        $contents = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || ! is_string($contents)) {
            $this->fail('The test image could not be encoded as WebP.');
        }

        return $this->uploadedFile($name, $contents);
    }

    private function rasterContents(string $format, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 25, 90, 140);
        imagefill($image, 0, 0, $color);

        ob_start();
        $encoded = match ($format) {
            'jpeg' => imagejpeg($image),
            'png' => imagepng($image),
            'gif' => imagegif($image),
        };
        $contents = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || ! is_string($contents)) {
            $this->fail('The test image could not be encoded.');
        }

        return $contents;
    }

    private function uploadedFile(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'souq-profile-');
        file_put_contents($path, $contents);
        $this->temporaryUploads[] = $path;

        return new UploadedFile($path, $name, 'application/octet-stream', UPLOAD_ERR_OK, true);
    }
}
