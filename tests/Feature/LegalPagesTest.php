<?php

namespace Tests\Feature;

use App\Actions\UpdateLegalPage;
use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Models\Admin;
use App\Models\LegalPage;
use App\Models\User;
use App\Support\LegalPages;
use Database\Seeders\LegalPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_pages_render_and_unpublished_pages_return_not_found(): void
    {
        $this->seed(LegalPageSeeder::class);

        $this->get(route('legal.terms'))->assertNotFound();
        $this->get(route('legal.privacy'))->assertNotFound();

        LegalPage::query()->where('slug', 'terms')->update([
            'is_published' => true,
            'published_at' => now(),
        ]);
        app(LegalPages::class)->forget('terms');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('الشروط والأحكام')
            ->assertSee('name="robots" content="index"', false)
            ->assertSee('محتويات الصفحة');
    }

    public function test_unsafe_stored_html_is_sanitized_before_public_output(): void
    {
        $page = LegalPage::query()->create([
            'slug' => 'terms',
            'title' => 'الشروط',
            'content' => '<h2>قسم</h2><img src="x" onerror="alert(1)"><script>alert(2)</script><p>آمن</p><a href="javascript:alert(3)" onclick="alert(4)">محظور</a><a href="/privacy">رابط آمن</a>',
            'version' => 1,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('آمن')
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('onerror', false)
            ->assertDontSee('alert(2)', false)
            ->assertDontSee('javascript:', false)
            ->assertSee('href="/privacy" rel="noopener noreferrer"', false);
    }

    public function test_only_admin_guard_can_open_legal_page_resource(): void
    {
        $this->seed(LegalPageSeeder::class);
        $page = LegalPage::query()->where('slug', 'terms')->firstOrFail();

        $this->get('/supervisor/legal-pages')->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create(), 'web')
            ->get('/supervisor/legal-pages/'.$page->id.'/edit')
            ->assertRedirect('/supervisor/login');

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/legal-pages/'.$page->id.'/edit')
            ->assertOk();

        Livewire::actingAs($admin, 'admin')
            ->test(EditLegalPage::class, ['record' => $page->getKey()])
            ->fillForm([
                'title' => 'شروط محدثة من لوحة المشرف',
                'content' => '<h2>تحديث</h2><p>محتوى الصفحة.</p>',
                'is_published' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('legal_pages', [
            'id' => $page->id,
            'title' => 'شروط محدثة من لوحة المشرف',
            'version' => 2,
            'updated_by_admin_id' => $admin->id,
        ]);
    }

    public function test_update_action_bumps_version_once_creates_revision_and_invalidates_cache(): void
    {
        $this->seed(LegalPageSeeder::class);
        $page = LegalPage::query()->where('slug', 'terms')->firstOrFail();
        $admin = Admin::factory()->create();
        $cachedPage = app(LegalPages::class)->published('terms');
        $this->assertNull($cachedPage);

        $action = app(UpdateLegalPage::class);
        $updated = $action->handle($page, [
            'title' => 'الشروط المحدثة',
            'content' => '<h2 onclick="alert(1)">عنوان جديد</h2><script>alert(2)</script><p>محتوى آمن.</p>',
            'is_published' => true,
        ], $admin);

        $this->assertSame(2, $updated->version);
        $this->assertSame(1, $updated->revisions()->count());
        $this->assertStringNotContainsString('<script', $updated->content);
        $this->assertStringNotContainsString('onclick', $updated->content);
        $this->assertSame(2, app(LegalPages::class)->published('terms')?->version);

        $action->handle($updated, [
            'title' => 'الشروط المحدثة',
            'content' => '<h2 onclick="alert(1)">عنوان جديد</h2><script>alert(2)</script><p>محتوى آمن.</p>',
            'is_published' => true,
        ], $admin);

        $this->assertSame(2, $updated->fresh()->version);
        $this->assertSame(1, $updated->revisions()->count());
    }

    public function test_legacy_incompatible_cache_value_is_not_deserialized(): void
    {
        LegalPage::query()->create([
            'slug' => 'terms',
            'title' => 'الشروط',
            'content' => '<p>محتوى قانوني.</p>',
            'version' => 1,
            'is_published' => true,
            'published_at' => now(),
        ]);

        Cache::put('legal-page:terms', new \stdClass, now()->addHour());

        $this->assertSame('الشروط', app(LegalPages::class)->published('terms')?->title);
        $this->get(route('register'))->assertOk();
    }

    public function test_registration_requires_consent_and_records_accepted_versions(): void
    {
        $this->seed(LegalPageSeeder::class);
        LegalPage::query()->where('slug', 'terms')->update([
            'is_published' => true,
            'published_at' => now(),
            'version' => 3,
        ]);
        LegalPage::query()->where('slug', 'privacy')->update([
            'is_published' => true,
            'published_at' => now(),
            'version' => 2,
        ]);

        $registration = [
            'name' => 'مستخدم جديد',
            'email' => 'legal-consent@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'password' => 'CorrectHorse42!',
            'password_confirmation' => 'CorrectHorse42!',
        ];

        $this->from(route('register'))
            ->post(route('register'), $registration)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['terms_consent']);

        $this->post(route('register'), [...$registration, 'terms_consent' => '1'])
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', $registration['email'])->firstOrFail();
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(3, $user->terms_version);
        $this->assertSame(2, $user->privacy_version);
    }

    public function test_registration_is_stopped_until_both_pages_are_published(): void
    {
        $this->seed(LegalPageSeeder::class);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('التسجيل متوقف مؤقتًا')
            ->assertDontSee('name="terms_consent"', false);

        $this->post(route('register'), [
            'name' => 'مستخدم جديد',
            'email' => 'unavailable-registration@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
            'password' => 'CorrectHorse42!',
            'password_confirmation' => 'CorrectHorse42!',
            'terms_consent' => '1',
        ])->assertRedirect(route('register'));

        $this->assertDatabaseMissing('users', ['email' => 'unavailable-registration@example.test']);
    }

    public function test_reacceptance_flag_redirects_users_with_outdated_accepted_versions(): void
    {
        $this->seed(LegalPageSeeder::class);
        LegalPage::query()->where('slug', 'terms')->update(['is_published' => true, 'version' => 2]);
        LegalPage::query()->where('slug', 'privacy')->update(['is_published' => true, 'version' => 2]);
        app(LegalPages::class)->forget('terms');
        app(LegalPages::class)->forget('privacy');

        $user = User::factory()->create([
            'terms_accepted_at' => now(),
            'terms_version' => 1,
            'privacy_version' => 2,
        ]);
        config(['souq.legal.require_reacceptance' => true]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('legal.consent.show'));

        $this->actingAs($user)
            ->post(route('legal.consent.store'), ['terms_consent' => '1'])
            ->assertRedirect(route('home'));

        $this->assertSame(2, $user->fresh()->terms_version);
    }
}
