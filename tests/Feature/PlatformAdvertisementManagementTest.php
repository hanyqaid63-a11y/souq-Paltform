<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformAdvertisementPerformance;
use App\Filament\Resources\PlatformAdvertisements\Pages\EditPlatformAdvertisement;
use App\Models\Admin;
use App\Models\PlatformAdvertisement;
use App\Models\PlatformAdvertisementClick;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformAdvertisementManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_active_advertisements_render_in_side_slots_and_rotate_between_feed_posts(): void
    {
        Storage::fake('public');

        PlatformAdvertisement::query()->whereKey(1)->update([
            'image_path' => 'platform-advertisements/right-top.webp',
            'alt_text' => 'Right side advertisement',
            'description' => 'Discover our latest offer.',
            'whatsapp_number' => '01012345678',
            'is_active' => true,
        ]);
        PlatformAdvertisement::query()->whereKey(4)->update([
            'image_path' => 'platform-advertisements/left-top.webp',
            'alt_text' => 'Left side advertisement',
            'whatsapp_number' => '01112345678',
            'is_active' => true,
        ]);
        PlatformAdvertisement::query()->whereKey(2)->update([
            'image_path' => 'platform-advertisements/hidden.webp',
            'alt_text' => 'Hidden advertisement',
            'is_active' => false,
        ]);

        foreach (range(1, 4) as $postNumber) {
            Post::factory()->for(User::factory()->create())->create([
                'caption' => "Feed post {$postNumber}",
                'status' => 'published',
                'published_at' => now()->subMinutes($postNumber),
            ]);
        }

        $response = $this->get(route('home'));
        $content = (string) $response->getContent();

        $response->assertOk()
            ->assertSee('/storage/platform-advertisements/right-top.webp')
            ->assertSee('/storage/platform-advertisements/left-top.webp')
            ->assertSee(route('platform-advertisements.contact', 1))
            ->assertSee('data-ad-location="right"', false)
            ->assertSee('data-ad-location="left"', false)
            ->assertSee('data-ad-location="feed"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('ممول')
            ->assertSee('Discover our latest offer.')
            ->assertDontSee('إعلان ممول من سوق')
            ->assertSee('class="w-full min-w-0 max-w-[56rem] justify-self-center space-y-6"', false)
            ->assertSee('class="hidden pt-16 xl:block"', false)
            ->assertSee('sticky top-32 grid content-start gap-6', false)
            ->assertDontSee('Hidden advertisement');

        $this->assertSame(2, substr_count($content, 'data-ad-location="feed"'));
        preg_match_all(
            '/data-ad-location="feed">\s*<article[^>]+data-platform-advertisement="(\d+)"/',
            $content,
            $mobileAdvertisements,
        );
        $this->assertSame(['4', '1'], $mobileAdvertisements[1]);
    }

    public function test_supervisor_can_manage_but_not_create_or_delete_the_six_fixed_advertisement_slots(): void
    {
        $admin = Admin::factory()->create();

        $this->assertSame(6, PlatformAdvertisement::query()->count());
        $this->assertSame(3, PlatformAdvertisement::query()->where('side', 'left')->count());
        $this->assertSame(3, PlatformAdvertisement::query()->where('side', 'right')->count());

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/platform-advertisements')
            ->assertOk()
            ->assertSee('Platform advertisements')
            ->assertSee('Right')
            ->assertSee('Left');

        $this->get('/supervisor/platform-advertisements/create')->assertNotFound();
        $this->get('/supervisor/platform-advertisements/7/edit')->assertNotFound();
    }

    public function test_supervisor_can_upload_edit_and_hide_an_advertisement(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $oldImagePath = 'platform-advertisements/old-image.webp';
        Storage::disk('public')->put($oldImagePath, $this->webpBytes());
        PlatformAdvertisement::query()->whereKey(1)->update([
            'image_path' => $oldImagePath,
            'alt_text' => 'Old advertisement',
            'is_active' => false,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(EditPlatformAdvertisement::class, ['record' => 1])
            ->fillForm([
                'alt_text' => 'New sponsored offer',
                'description' => 'A special offer for customers.',
                'whatsapp_number' => '01012345678',
                'is_active' => true,
            ])
            ->set('data.image_path', [])
            ->set('data.image_path', UploadedFile::fake()->image('new-ad.png', 300, 300))
            ->call('save')
            ->assertHasNoFormErrors();

        $advertisement = PlatformAdvertisement::query()->findOrFail(1);
        $this->assertTrue($advertisement->is_active);
        $this->assertSame('New sponsored offer', $advertisement->alt_text);
        $this->assertSame('A special offer for customers.', $advertisement->description);
        $this->assertSame('01012345678', $advertisement->whatsapp_number);
        $this->assertNotSame($oldImagePath, $advertisement->image_path);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($advertisement->image_path);

        Livewire::actingAs($admin, 'admin')
            ->test(EditPlatformAdvertisement::class, ['record' => 1])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse(PlatformAdvertisement::query()->findOrFail(1)->is_active);
    }

    public function test_supervisor_cannot_activate_an_advertisement_without_an_image_and_alt_text(): void
    {
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditPlatformAdvertisement::class, ['record' => 1])
            ->fillForm(['is_active' => true])
            ->call('save')
            ->assertHasFormErrors([
                'image_path' => 'required',
                'alt_text' => 'required',
                'whatsapp_number' => 'required',
            ]);

        $this->assertFalse(PlatformAdvertisement::query()->findOrFail(1)->is_active);
    }

    public function test_supervisor_cannot_save_an_advertisement_with_an_invalid_whatsapp_number(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditPlatformAdvertisement::class, ['record' => 1])
            ->fillForm([
                'image_path' => UploadedFile::fake()->image('unsafe-ad.png', 300, 300),
                'alt_text' => 'Invalid WhatsApp number',
                'whatsapp_number' => '01312345678',
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_number']);

        $this->assertNull(PlatformAdvertisement::query()->findOrFail(1)->image_path);
        $this->assertFalse(PlatformAdvertisement::query()->findOrFail(1)->is_active);
    }

    public function test_supervisor_can_replace_a_previous_invalid_value_with_a_valid_whatsapp_number(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        Storage::disk('public')->put('platform-advertisements/existing.webp', $this->webpBytes());
        PlatformAdvertisement::query()->whereKey(1)->update([
            'image_path' => 'platform-advertisements/existing.webp',
            'alt_text' => 'Existing offer',
            'whatsapp_number' => null,
        ]);

        $component = Livewire::actingAs($admin, 'admin')
            ->test(EditPlatformAdvertisement::class, ['record' => 1])
            ->fillForm([
                'alt_text' => 'Existing offer',
                'whatsapp_number' => 'https://s10.app/Vw93Mm',
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_number']);

        $component->set('data.whatsapp_number', '01025253389')
            ->call('save')
            ->assertHasNoFormErrors();

        $advertisement = PlatformAdvertisement::query()->findOrFail(1);
        $this->assertSame('01025253389', $advertisement->whatsapp_number);
        $this->assertTrue($advertisement->is_active);
    }

    public function test_active_advertisement_click_is_recorded_before_redirecting_to_whatsapp(): void
    {
        PlatformAdvertisement::query()->whereKey(1)->update([
            'image_path' => 'platform-advertisements/customer-ad.webp',
            'alt_text' => 'Customer offer',
            'whatsapp_number' => '01012345678',
            'is_active' => true,
        ]);

        $this->post(route('platform-advertisements.contact', 1))
            ->assertRedirect('https://wa.me/201012345678?text='.rawurlencode('مرحباً، رأيت إعلانكم على سوق وأود الاستفسار.'));

        $this->assertDatabaseCount('platform_advertisement_clicks', 1);
        $this->assertDatabaseHas('platform_advertisement_clicks', [
            'platform_advertisement_id' => 1,
        ]);
    }

    public function test_hidden_advertisement_cannot_record_a_click_or_redirect_to_whatsapp(): void
    {
        PlatformAdvertisement::query()->whereKey(1)->update([
            'image_path' => 'platform-advertisements/hidden.webp',
            'alt_text' => 'Hidden advertisement',
            'whatsapp_number' => '01012345678',
            'is_active' => false,
        ]);

        $this->post(route('platform-advertisements.contact', 1))->assertNotFound();

        $this->assertDatabaseCount('platform_advertisement_clicks', 0);
    }

    public function test_ad_performance_page_shows_each_advertisement_whatsapp_open_count(): void
    {
        PlatformAdvertisement::query()->whereKey(1)->update([
            'whatsapp_number' => '01012345678',
        ]);
        PlatformAdvertisement::query()->whereKey(4)->update([
            'whatsapp_number' => '01112345678',
        ]);
        PlatformAdvertisementClick::query()->create(['platform_advertisement_id' => 1]);
        PlatformAdvertisementClick::query()->create(['platform_advertisement_id' => 1]);
        PlatformAdvertisementClick::query()->create(['platform_advertisement_id' => 4]);

        $response = $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(PlatformAdvertisementPerformance::getUrl());

        $response->assertOk()
            ->assertSee('Advertisement performance')
            ->assertSee('Counts track clicks that open WhatsApp; WhatsApp does not report whether a visitor sent the pre-filled message.')
            ->assertSee('01012345678')
            ->assertSee('WhatsApp opens')
            ->assertSee('Search')
            ->assertSee('Placement')
            ->assertSee('Advertiser')
            ->assertSee('Status');

        $response->assertSeeInOrder([
            'Left',
            'Slot 1',
            '01112345678',
            '1',
            'Right',
            'Slot 1',
            '01012345678',
            '2',
        ]);
    }

    public function test_only_supervisors_can_manage_platform_advertisements(): void
    {
        $this->get('/supervisor/platform-advertisements')
            ->assertRedirect('/supervisor/login');
        $this->get(PlatformAdvertisementPerformance::getUrl())
            ->assertRedirect('/supervisor/login');

        $this->actingAs(User::factory()->create())
            ->get('/supervisor/platform-advertisements')
            ->assertRedirect('/supervisor/login');
        $this->get(PlatformAdvertisementPerformance::getUrl())
            ->assertRedirect('/supervisor/login');

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get('/supervisor/platform-advertisements')
            ->assertOk();
    }

    private function webpBytes(): string
    {
        $image = imagecreatetruecolor(300, 300);
        ob_start();
        imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        return is_string($content) ? $content : '';
    }
}
