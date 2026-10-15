<?php

namespace Tests\Feature;

use App\Filament\Resources\SiteBrandings\Pages\EditSiteBranding;
use App\Models\Admin;
use App\Models\SiteBranding;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteBrandingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_public_brand_mark_uses_the_uploaded_logo_on_the_feed_and_auth_pages(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('site-brandings/market-logo.webp', $this->webpBytes());
        SiteBranding::query()->whereKey(1)->update([
            'logo_path' => 'site-brandings/market-logo.webp',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('/storage/site-brandings/market-logo.webp')
            ->assertSee('aria-label="سوق"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/storage/site-brandings/market-logo.webp');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('/storage/site-brandings/market-logo.webp');
    }

    public function test_public_brand_mark_falls_back_to_text_when_no_logo_is_configured(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="سوق"', false)
            ->assertSee('سوق');
    }

    public function test_supervisor_can_upload_and_replace_the_site_logo(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $oldPath = 'site-brandings/old-logo.webp';
        Storage::disk('public')->put($oldPath, $this->webpBytes());
        SiteBranding::query()->whereKey(1)->update(['logo_path' => $oldPath]);

        Livewire::actingAs($admin, 'admin')
            ->test(EditSiteBranding::class, ['record' => 1])
            ->set('data.logo_path', [])
            ->set('data.logo_path', UploadedFile::fake()->image('new-logo.png', 400, 400))
            ->call('save')
            ->assertHasNoFormErrors();

        $logo = SiteBranding::query()->findOrFail(1);
        $this->assertNotSame($oldPath, $logo->logo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($logo->logo_path);
    }

    public function test_supervisor_cannot_upload_an_unsupported_logo_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(EditSiteBranding::class, ['record' => 1])
            ->set('data.logo_path', UploadedFile::fake()->createWithContent('logo.svg', '<svg></svg>'))
            ->call('save')
            ->assertHasFormErrors(['logo_path']);

        $this->assertNull(SiteBranding::query()->findOrFail(1)->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles('site-brandings'));
    }

    public function test_only_supervisors_can_manage_the_site_logo(): void
    {
        $this->get('/supervisor/site-brandings')
            ->assertRedirect('/supervisor/login');

        $this->actingAs(User::factory()->create())
            ->get('/supervisor/site-brandings')
            ->assertRedirect('/supervisor/login');

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get('/supervisor/site-brandings')
            ->assertOk()
            ->assertSee('Site logo');

        $this->get('/supervisor/site-brandings/create')->assertNotFound();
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
