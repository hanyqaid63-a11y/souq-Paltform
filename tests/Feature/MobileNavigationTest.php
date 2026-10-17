<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_mobile_navigation_for_home_login_and_registration(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="التنقل الرئيسي"', false)
            ->assertSee('md:hidden', false)
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee('class="hidden md:inline-flex rounded-full border', false)
            ->assertSee('class="hidden md:inline-flex rounded-full bg-', false);
    }

    public function test_authenticated_user_sees_mobile_navigation_for_core_sections(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('home'))
            ->assertSee(route('my-posts'))
            ->assertSee(route('posts.create'))
            ->assertSee(route('notifications.index'))
            ->assertSee('class="relative hidden size-10 shrink-0 items-center justify-center rounded-full border', false)
            ->assertSee('md:inline-flex', false)
            ->assertSee(route('profile'))
            ->assertSee('data-account-menu="mobile"', false)
            ->assertSee('class="absolute bottom-full end-2 z-[60] mb-2 w-48', false)
            ->assertSee('data-account-menu="desktop"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee(__('ui.logout'))
            ->assertSee('aria-current="page"', false);
    }
}
