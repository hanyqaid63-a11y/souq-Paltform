<?php

namespace Tests\Feature;

use App\Models\SiteBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_exposes_installable_arabic_app_metadata_and_fallback_icon(): void
    {
        $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->assertJsonPath('name', 'سوق')
            ->assertJsonPath('lang', 'ar')
            ->assertJsonPath('dir', 'rtl')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', '/')
            ->assertJsonPath('icons.0.src', asset('pwa-icon.svg'))
            ->assertJsonPath('icons.0.sizes', '192x192 512x512')
            ->assertJsonPath('icons.0.type', 'image/svg+xml');
    }

    public function test_manifest_uses_the_current_uploaded_site_logo_for_the_app_icon(): void
    {
        SiteBranding::query()->whereKey(1)->update([
            'logo_path' => 'site-brandings/current-logo.png',
        ]);

        $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertJsonPath('icons.0.src', url('/storage/site-brandings/current-logo.png'))
            ->assertJsonPath('icons.0.type', 'image/png');
    }

    public function test_public_pages_link_the_manifest_and_offer_install_instructions(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('rel="manifest" href="'.route('pwa.manifest').'"', false)
            ->assertSee('data-install-app', false)
            ->assertSee(__('ui.install_app'))
            ->assertSee(__('ui.install_app_android'))
            ->assertSee(__('ui.install_app_iphone'))
            ->assertSee(__('ui.install_app_desktop'));
    }
}
