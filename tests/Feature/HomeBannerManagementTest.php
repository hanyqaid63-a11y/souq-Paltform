<?php

namespace Tests\Feature;

use App\Filament\Resources\HomeBanners\Pages\EditHomeBanner;
use App\Models\Admin;
use App\Models\HomeBanner;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HomeBannerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_active_banner_renders_between_the_navigation_and_feed_posts(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('home-banners/market-banner.webp', $this->webpBytes());
        HomeBanner::query()->whereKey(1)->update([
            'image_path' => 'home-banners/market-banner.webp',
            'alt_text' => '<Seasonal market banner>',
            'is_active' => true,
        ]);
        Post::factory()->for(User::factory()->create())->create([
            'caption' => 'Feed post after the banner',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('/storage/home-banners/market-banner.webp')
            ->assertSee('&lt;Seasonal market banner&gt;', false)
            ->assertSee('Feed post after the banner');

        $bannerPosition = strpos((string) $response->getContent(), '/storage/home-banners/market-banner.webp');
        $postPosition = strpos((string) $response->getContent(), 'Feed post after the banner');
        $this->assertIsInt($bannerPosition);
        $this->assertIsInt($postPosition);
        $this->assertLessThan($postPosition, $bannerPosition);
    }

    public function test_hidden_or_incomplete_banner_is_not_rendered(): void
    {
        HomeBanner::query()->whereKey(1)->update([
            'image_path' => 'home-banners/hidden-banner.webp',
            'alt_text' => 'Hidden banner',
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Hidden banner')
            ->assertDontSee('/storage/home-banners/hidden-banner.webp');

        HomeBanner::query()->whereKey(1)->update([
            'is_active' => true,
            'image_path' => null,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Hidden banner');
    }

    public function test_supervisor_can_upload_and_activate_banner_and_replacement_removes_old_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $oldPath = 'home-banners/old-banner.webp';
        Storage::disk('public')->put($oldPath, $this->webpBytes());
        HomeBanner::query()->whereKey(1)->update([
            'image_path' => $oldPath,
            'alt_text' => 'Old banner',
            'is_active' => false,
        ]);

        $uploadedImage = UploadedFile::fake()->image('new-banner.png', 1200, 300);

        $component = Livewire::actingAs($admin, 'admin')
            ->test(EditHomeBanner::class, ['record' => 1])
            ->fillForm([
                'alt_text' => 'New market banner',
                'is_active' => true,
            ])
            ->set('data.image_path', [])
            ->set('data.image_path', $uploadedImage);

        $component->call('save')->assertHasNoFormErrors();

        $banner = HomeBanner::query()->findOrFail(1);
        $this->assertTrue($banner->is_active);
        $this->assertSame('New market banner', $banner->alt_text);
        $this->assertNotSame($oldPath, $banner->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($banner->image_path);
    }

    public function test_banner_cannot_be_activated_without_an_image_and_alternative_text(): void
    {
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditHomeBanner::class, ['record' => 1])
            ->fillForm(['is_active' => true])
            ->call('save')
            ->assertHasFormErrors(['image_path' => 'required', 'alt_text' => 'required']);

        $this->assertFalse(HomeBanner::query()->findOrFail(1)->is_active);
    }

    public function test_supervisor_cannot_upload_an_unsupported_banner_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditHomeBanner::class, ['record' => 1])
            ->fillForm([
                'image_path' => UploadedFile::fake()->createWithContent('banner.svg', '<svg></svg>'),
                'alt_text' => 'Unsupported banner',
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['image_path']);

        $this->assertNull(HomeBanner::query()->findOrFail(1)->image_path);
        $this->assertFalse(HomeBanner::query()->findOrFail(1)->is_active);
        $this->assertSame([], Storage::disk('public')->allFiles('home-banners'));
    }

    public function test_supervisor_cannot_save_a_banner_with_an_uncropped_aspect_ratio(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditHomeBanner::class, ['record' => 1])
            ->fillForm([
                'image_path' => UploadedFile::fake()->image('banner.png', 1200, 400),
                'alt_text' => 'Market banner',
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['image_path']);

        $banner = HomeBanner::query()->findOrFail(1);
        $this->assertNull($banner->image_path);
        $this->assertFalse($banner->is_active);
        $this->assertSame([], Storage::disk('public')->allFiles('home-banners'));
    }

    public function test_only_supervisors_can_manage_the_home_banner(): void
    {
        $this->get('/supervisor/home-banners')
            ->assertRedirect('/supervisor/login');

        $this->actingAs(User::factory()->create())
            ->get('/supervisor/home-banners')
            ->assertRedirect('/supervisor/login');

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get('/supervisor/home-banners')
            ->assertOk()
            ->assertSee('Home banner');

        $this->get('/supervisor/home-banners/create')->assertNotFound();
    }

    private function webpBytes(): string
    {
        $image = imagecreatetruecolor(1200, 300);
        ob_start();
        imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        return is_string($content) ? $content : '';
    }
}
