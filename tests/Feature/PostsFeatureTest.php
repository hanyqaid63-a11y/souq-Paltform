<?php

namespace Tests\Feature;

use App\Actions\CreatePost;
use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_post_is_published_immediately_with_reencoded_private_webp_images(): void
    {
        Storage::fake('posts_private');
        $user = User::factory()->create();
        $marker = 'injected_php_payload_49f1';
        $jpeg = $this->jpegWithExifMetadata($this->imageBytes('jpeg', 2000, 1000))
            ."<?php echo '{$marker}'; ?>";

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'caption' => " \n <script>alert(1)</script> \0",
            'governorate' => 'cairo',
            'images' => [
                UploadedFile::fake()->createWithContent('original-name.jpg', $jpeg),
                UploadedFile::fake()->createWithContent('png-disguised.webp', $this->imageBytes('png')),
            ],
            'status' => 'published',
            'reviewed_by' => 99,
            'published_at' => now()->subYear()->toIso8601String(),
        ]);

        $response->assertRedirect(route('my-posts'))
            ->assertSessionHas('status', __('ui.post_submitted'));

        $post = Post::query()->firstOrFail();
        $images = $post->images()->get();
        $image = $images->firstOrFail();
        $storedImage = Storage::disk('posts_private')->get($image->path);
        $decoded = getimagesizefromstring($storedImage);
        $secondStoredImage = Storage::disk('posts_private')->get($images[1]->path);
        $secondDecoded = getimagesizefromstring($secondStoredImage);

        $this->assertSame('<script>alert(1)</script>', $post->caption);
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertCount(2, $images);
        $this->assertNull($post->reviewed_by);
        $this->assertTrue($post->published_at->isToday());
        $this->get(route('home'))->assertOk()->assertSee(route('posts.show', $post));
        $this->get(route('posts.show', $post))->assertOk();
        $this->assertSame('image/webp', $decoded['mime'] ?? null);
        $this->assertSame([1600, 800], [$decoded[0] ?? null, $decoded[1] ?? null]);
        $this->assertSame('image/webp', $secondDecoded['mime'] ?? null);
        $this->assertStringNotContainsString($marker, $storedImage);
        $this->assertStringNotContainsString('Exif', $storedImage);
        $this->assertMatchesRegularExpression(
            '/\Aposts\/'.$post->id.'\/[0-9A-HJKMNP-TV-Z]{26}\.webp\z/',
            $image->path,
        );
        Storage::disk('posts_private')->assertExists($image->path);
        Storage::disk('public')->assertMissing($image->path);
        $this->assertFalse($post->isFillable('status'));
        $this->assertFalse($post->isFillable('reviewed_by'));
        $this->assertFalse($post->isFillable('published_at'));
    }

    public function test_post_requires_caption_and_at_least_one_image_and_enforces_the_image_count(): void
    {
        Storage::fake('posts_private');
        config(['souq.posts.max_images' => 2]);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('posts.store'), [
            'caption' => ' ',
            'images' => [],
        ])->assertSessionHasErrors(['caption', 'images']);

        $this->post(route('posts.store'), [
            'caption' => 'A valid caption',
            'images' => [],
        ])->assertSessionHasErrors([
            'images' => __('validation.posts.images_required'),
        ]);

        $this->post(route('posts.store'), [
            'caption' => 'A valid caption',
            'images' => [
                $this->uploadedImage('one.webp', 'webp'),
                $this->uploadedImage('two.webp', 'webp'),
                $this->uploadedImage('three.webp', 'webp'),
            ],
        ])->assertSessionHasErrors([
            'images' => __('validation.posts.images_max', ['max' => 2]),
        ]);

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    public function test_post_creation_page_shows_duplicate_image_errors_only_once(): void
    {
        config(['souq.posts.max_image_kb' => 1]);
        $user = User::factory()->create();
        $imageSizeError = __('validation.posts.image_size', ['max' => 1]);

        $response = $this->from(route('posts.create'))
            ->actingAs($user)
            ->followingRedirects()
            ->post(route('posts.store'), [
                'caption' => 'Oversized images',
                'governorate' => 'cairo',
                'images' => [
                    UploadedFile::fake()->createWithContent('first.jpg', str_repeat('x', 2048)),
                    UploadedFile::fake()->createWithContent('second.jpg', str_repeat('x', 2048)),
                ],
            ]);

        $response->assertOk()->assertSee($imageSizeError);
        $this->assertSame(1, substr_count($response->getContent(), $imageSizeError));
    }

    #[DataProvider('invalidImageKinds')]
    public function test_non_raster_or_unsupported_uploads_are_rejected(
        string $kind,
        string $filename,
    ): void {
        Storage::fake('posts_private');
        $user = User::factory()->create();
        $content = match ($kind) {
            'php' => '<?php echo "not an image"; ?>',
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'pdf' => "%PDF-1.7\n1 0 obj\n<<>>\nendobj",
        };

        $this->actingAs($user)->post(route('posts.store'), [
            'caption' => 'Invalid upload',
            'governorate' => 'cairo',
            'images' => [UploadedFile::fake()->createWithContent($filename, $content)],
        ])->assertSessionHasErrors([
            'images.0' => __('validation.posts.image_type'),
        ]);

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidImageKinds(): array
    {
        return [
            'php renamed as jpeg' => ['php', 'payload.jpg'],
            'script svg' => ['svg', 'payload.svg'],
            'pdf' => ['pdf', 'payload.pdf'],
        ];
    }

    public function test_gif_and_bmp_uploads_are_reencoded_as_webp(): void
    {
        Storage::fake('posts_private');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'caption' => 'Raster formats',
            'governorate' => 'cairo',
            'images' => [
                UploadedFile::fake()->createWithContent('animation.gif', $this->imageBytes('gif')),
                UploadedFile::fake()->createWithContent('bitmap.bmp', $this->imageBytes('bmp')),
            ],
        ])->assertRedirect(route('my-posts'));

        $images = Post::query()->firstOrFail()->images()->get();

        $this->assertCount(2, $images);

        foreach ($images as $image) {
            $storedImage = Storage::disk('posts_private')->get($image->path);

            $this->assertSame('image/webp', getimagesizefromstring($storedImage)['mime'] ?? null);
            $this->assertStringEndsWith('.webp', $image->path);
        }
    }

    public function test_upload_rejects_dimensions_before_decoding_and_rejects_oversized_files(): void
    {
        Storage::fake('posts_private');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('posts.store'), [
            'caption' => 'Too small',
            'governorate' => 'cairo',
            'images' => [
                UploadedFile::fake()->createWithContent(
                    'small.png',
                    $this->pngHeader(200, 200),
                ),
            ],
        ])->assertSessionHasErrors([
            'images.0' => __('validation.posts.image_dimensions', ['min' => 300, 'max' => 6000]),
        ]);

        $this->post(route('posts.store'), [
            'caption' => 'Too large',
            'governorate' => 'cairo',
            'images' => [
                UploadedFile::fake()->createWithContent(
                    'large.png',
                    $this->pngHeader(6001, 4000),
                ),
            ],
        ])->assertSessionHasErrors([
            'images.0' => __('validation.posts.image_dimensions', ['min' => 300, 'max' => 6000]),
        ]);

        config(['souq.posts.max_image_kb' => 1]);
        $this->post(route('posts.store'), [
            'caption' => 'Too big',
            'governorate' => 'cairo',
            'images' => [
                UploadedFile::fake()->createWithContent('large.bin', str_repeat('x', 2048)),
            ],
        ])->assertSessionHasErrors([
            'images.0' => __('validation.posts.image_size', ['max' => 1]),
        ]);

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    public function test_guest_other_users_and_admins_have_the_expected_post_image_access(): void
    {
        Storage::fake('posts_private');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = Admin::factory()->create();
        $pendingPost = Post::factory()->for($owner)->create();
        $pendingImage = $this->storedImageFor($pendingPost);

        $this->get(route('posts.images.show', $pendingImage))
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->get(route('posts.images.show', $pendingImage))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('posts.images.show', $pendingImage))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin, 'admin')
            ->get(route('supervisor.posts.images.show', $pendingImage))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        auth('admin')->logout();
        $this->actingAs($otherUser, 'web')
            ->get(route('supervisor.posts.images.show', $pendingImage))
            ->assertRedirect(route('login'));

        $publishedPost = Post::factory()->for($owner)->create();
        $publishedPost->status = PostStatus::Published;
        $publishedPost->published_at = now();
        $publishedPost->save();
        $publishedImage = $this->storedImageFor($publishedPost);

        auth('admin')->logout();
        $this->get(route('posts.images.show', $publishedImage))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'max-age=86400, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get('/storage/'.$publishedImage->path)->assertNotFound();
    }

    public function test_my_posts_escapes_captions_and_deletes_only_the_owners_post_files(): void
    {
        Storage::fake('posts_private');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->for($owner)->create([
            'caption' => '<script>alert(1)</script>',
            'status' => PostStatus::Rejected,
            'rejection_reason' => '<script>reason</script>',
        ]);
        $image = $this->storedImageFor($post);
        $otherPost = Post::factory()->for($otherUser)->create();
        $otherImage = $this->storedImageFor($otherPost);

        $this->actingAs($owner)->get(route('my-posts'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('&lt;script&gt;reason&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->delete(route('my-posts.destroy', $otherPost))
            ->assertForbidden();
        Storage::disk('posts_private')->assertExists($otherImage->path);

        $this->delete(route('my-posts.destroy', $post))
            ->assertRedirect(route('my-posts'))
            ->assertSessionHas('status', __('ui.post_deleted'));

        $this->assertModelMissing($post);
        Storage::disk('posts_private')->assertMissing($image->path);
        Storage::disk('posts_private')->assertExists($otherImage->path);
    }

    public function test_my_posts_shows_only_one_create_button_when_the_user_has_no_posts(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('my-posts'));

        $response->assertOk()
            ->assertSee(__('ui.no_posts_yet'))
            ->assertSee('الرئيسية')
            ->assertSee(route('posts.create'));

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'rounded-xl bg-[var(--page-accent)] px-5 py-3'),
        );
    }

    public function test_daily_limit_uses_cairo_midnight_counts_removed_posts_and_ignores_deleted_posts(): void
    {
        Storage::fake('posts_private');
        config(['souq.posts.per_day' => 1]);
        $user = User::factory()->create();
        $this->travelTo('2025-01-15 21:30:00');

        $this->actingAs($user)->post(route('posts.store'), [
            'caption' => 'Submitted before Cairo midnight',
            'governorate' => 'cairo',
            'images' => [$this->uploadedImage('before.webp', 'webp')],
        ])->assertRedirect(route('my-posts'));

        $firstPost = Post::query()->firstOrFail();
        $firstPost->status = PostStatus::Removed;
        $firstPost->save();

        $this->post(route('posts.store'), [
            'caption' => 'Over the limit',
            'governorate' => 'cairo',
            'images' => [$this->uploadedImage('over.webp', 'webp')],
        ])->assertSessionHasErrors([
            'caption' => __('ui.daily_post_limit', ['limit' => 1]),
        ]);

        $this->travelTo('2025-01-15 22:01:00');
        $this->post(route('posts.store'), [
            'caption' => 'New Cairo day',
            'governorate' => 'cairo',
            'images' => [$this->uploadedImage('after.webp', 'webp')],
        ])->assertRedirect(route('my-posts'));

        $this->assertDatabaseCount('posts', 2);
    }

    public function test_deleted_posts_do_not_count_toward_the_daily_limit(): void
    {
        Storage::fake('posts_private');
        config(['souq.posts.per_day' => 1]);
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create();
        $image = $this->storedImageFor($post);

        $this->actingAs($user)
            ->delete(route('my-posts.destroy', $post))
            ->assertRedirect(route('my-posts'));

        Storage::disk('posts_private')->assertMissing($image->path);
        $this->post(route('posts.store'), [
            'caption' => 'Replaced deleted post',
            'governorate' => 'cairo',
            'images' => [$this->uploadedImage('replacement.webp', 'webp')],
        ])->assertRedirect(route('my-posts'));

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_rejected_and_removed_posts_both_count_toward_the_daily_limit(): void
    {
        Storage::fake('posts_private');
        config(['souq.posts.per_day' => 1]);

        foreach ([PostStatus::Rejected, PostStatus::Removed] as $status) {
            $user = User::factory()->create();
            Post::factory()->for($user)->create(['status' => $status]);

            $this->actingAs($user)->post(route('posts.store'), [
                'caption' => 'Over the daily limit',
                'governorate' => 'cairo',
                'images' => [$this->uploadedImage('limit.webp', 'webp')],
            ])->assertSessionHasErrors([
                'caption' => __('ui.daily_post_limit', ['limit' => 1]),
            ]);
        }

        $this->assertDatabaseCount('posts', 2);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    public function test_files_written_before_a_database_failure_are_cleaned_up(): void
    {
        Storage::fake('posts_private');
        $user = User::factory()->create();
        $imageInsertions = 0;

        PostImage::creating(function () use (&$imageInsertions): void {
            $imageInsertions++;

            if ($imageInsertions === 2) {
                throw new \RuntimeException('Simulated database write failure.');
            }
        });

        try {
            app(CreatePost::class)->handle($user, [
                'caption' => 'Will roll back',
                'governorate' => 'cairo',
                'images' => [
                    $this->uploadedImage('first.webp', 'webp'),
                    $this->uploadedImage('second.webp', 'webp'),
                ],
            ]);

            $this->fail('The second image insert should fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated database write failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    public function test_blocked_users_and_guests_cannot_create_or_manage_posts(): void
    {
        Storage::fake('posts_private');
        $blockedUser = User::factory()->create(['blocked_at' => now()]);
        $post = Post::factory()->for($blockedUser)->create();

        $this->get(route('posts.create'))
            ->assertRedirect(route('login'));

        $this->get(route('my-posts'))
            ->assertRedirect(route('login'));

        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->post(route('posts.store'), [
            'caption' => 'Blocked',
            'images' => [$this->uploadedImage('blocked.webp', 'webp')],
        ])->assertRedirect(route('login'));

        $this->actingAs($blockedUser)
            ->post(route('posts.store'), [
                'caption' => 'Blocked',
                'images' => [$this->uploadedImage('blocked.webp', 'webp')],
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('ui.account_suspended')]);

        $this->actingAs(User::factory()->create())
            ->delete(route('my-posts.destroy', $post))
            ->assertForbidden();

        $this->assertDatabaseCount('posts', 1);
        $this->assertSame([], Storage::disk('posts_private')->allFiles());
    }

    public function test_authenticated_user_can_render_the_post_creation_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('posts.create'))
            ->assertOk()
            ->assertSee(__('ui.submit_post'));
    }

    public function test_post_creation_is_throttled_per_authenticated_user(): void
    {
        Storage::fake('posts_private');
        config(['souq.posts.per_day' => 20]);
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('posts.store'), [
                'caption' => 'Post '.$attempt,
                'governorate' => 'cairo',
                'images' => [$this->uploadedImage('post-'.$attempt.'.webp', 'webp')],
            ])->assertRedirect(route('my-posts'));
        }

        $this->post(route('posts.store'), [
            'caption' => 'Rate limited',
            'governorate' => 'cairo',
            'images' => [$this->uploadedImage('post-limited.webp', 'webp')],
        ])->assertTooManyRequests();

        $this->assertDatabaseCount('posts', 5);
    }

    private function imageBytes(string $format, int $width = 400, int $height = 400): string
    {
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 100, 160, 210);
        imagefill($image, 0, 0, $color);
        ob_start();

        match ($format) {
            'jpeg' => imagejpeg($image, null, 90),
            'png' => imagepng($image),
            'gif' => imagegif($image),
            'bmp' => imagebmp($image),
            'webp' => imagewebp($image, null, 85),
            default => throw new \InvalidArgumentException('Unsupported test image format.'),
        };

        $content = ob_get_clean();
        imagedestroy($image);

        return is_string($content) ? $content : '';
    }

    private function pngHeader(int $width, int $height): string
    {
        $ihdr = 'IHDR'.pack('N2C5', $width, $height, 8, 6, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            .pack('N', 13)
            .$ihdr
            .pack('H*', hash('crc32b', $ihdr))
            .pack('N', 0)
            .'IEND'
            .pack('H*', hash('crc32b', 'IEND'));
    }

    private function uploadedImage(string $filename, string $format): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, $this->imageBytes($format));
    }

    private function jpegWithExifMetadata(string $jpeg): string
    {
        $tiff = "II*\0".pack('V', 8)
            .pack('v', 1)
            .pack('v', 0x8825).pack('v', 4).pack('V', 1).pack('V', 26)
            .pack('V', 0)
            .pack('v', 1)
            .pack('v', 0).pack('v', 1).pack('V', 4)."\x02\x03\x00\x00"
            .pack('V', 0);
        $metadata = "Exif\0\0".$tiff.'GPS-METADATA-SENTINEL';
        $segment = "\xFF\xE1".pack('n', strlen($metadata) + 2).$metadata;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }

    private function storedImageFor(Post $post): PostImage
    {
        $path = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        Storage::disk('posts_private')->put($path, $this->imageBytes('webp'));

        return $post->images()->create([
            'path' => $path,
            'width' => 400,
            'height' => 400,
            'size_bytes' => 1200,
            'sort_order' => 0,
        ]);
    }
}
