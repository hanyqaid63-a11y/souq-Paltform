<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Filament\Resources\PostContactClicks\Pages\ManagePostContactClicks;
use App\Filament\Resources\PostContactClicks\PostContactClickResource;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Widgets\UserStatsOverview;
use App\Models\Admin;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorContactLeadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_only_admins_can_view_contact_leads_and_the_resource_is_read_only(): void
    {
        $publisher = User::factory()->create();
        $clicker = User::factory()->create([
            'name' => 'Supervisor Visible Clicker',
            'email' => 'visible-clicker@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
        ]);
        $post = $this->publishedPost($publisher, 'Supervisor lead post');
        $this->contactClick($post, $clicker, $publisher);
        $route = route('filament.supervisor.resources.contact-leads.index');

        $this->get($route)->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create())
            ->get($route)
            ->assertRedirect('/supervisor/login');

        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')
            ->get($route)
            ->assertOk()
            ->assertSee('Contact leads')
            ->assertSee('Supervisor Visible Clicker')
            ->assertSee('visible-clicker@example.test')
            ->assertSee('01012345678')
            ->assertSee('Supervisor lead post');

        $this->get('/supervisor/contact-leads/create')->assertNotFound();
        $this->get('/supervisor/contact-leads/'.$clicker->id.'/edit')->assertNotFound();
        $this->assertFalse(PostContactClickResource::canCreate());
        $this->assertFalse(PostContactClickResource::canDeleteAny());

        Livewire::actingAs($admin, 'admin')
            ->test(ManagePostContactClicks::class)
            ->assertTableFilterExists('created_at')
            ->assertTableFilterExists('publisher_id')
            ->assertTableFilterExists('clicker_id')
            ->assertTableFilterExists('post_id');
    }

    public function test_post_resource_displays_total_and_unique_contact_aggregates(): void
    {
        $publisher = User::factory()->create();
        $firstClicker = User::factory()->create();
        $secondClicker = User::factory()->create();
        $post = $this->publishedPost($publisher, 'Post with contact counts');
        $this->contactClick($post, $firstClicker, $publisher);
        $this->contactClick($post, $firstClicker, $publisher);
        $this->contactClick($post, $secondClicker, $publisher);

        $record = PostResource::getEloquentQuery()->whereKey($post->id)->firstOrFail();

        $this->assertSame(3, (int) $record->contact_clicks_count);
        $this->assertSame(2, (int) $record->unique_contact_users_count);

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(ListPosts::class)
            ->assertSee('Contact clicks')
            ->assertSee('Unique interested users')
            ->assertSee('3')
            ->assertSee('2');
    }

    public function test_dashboard_aggregates_contact_clicks_and_unique_users_in_configured_windows(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 13)->setTime(15, 0));
        $publisher = User::factory()->create();
        $todayClicker = User::factory()->create();
        $recentClicker = User::factory()->create();
        $oldClicker = User::factory()->create();
        $post = $this->publishedPost($publisher, 'Dashboard contact stats');
        $this->contactClick($post, $todayClicker, $publisher, now()->subHours(2));
        $this->contactClick($post, $todayClicker, $publisher, now()->subHour());
        $this->contactClick($post, $recentClicker, $publisher, now()->subDays(3));
        $this->contactClick($post, $oldClicker, $publisher, now()->subDays(8));

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(UserStatsOverview::class)
            ->assertSee('Contact clicks today')
            ->assertSee('Unique users who tried to contact (last 7 days)');

        $stats = new class extends UserStatsOverview
        {
            /**
             * @return array<int, mixed>
             */
            public function values(): array
            {
                return array_map(
                    static fn ($stat): mixed => $stat->getValue(),
                    $this->getStats(),
                );
            }
        };

        $values = $stats->values();
        $this->assertSame(2, (int) $values[7]);
        $this->assertSame(2, (int) $values[8]);
    }

    private function publishedPost(User $publisher, string $caption): Post
    {
        return Post::factory()->for($publisher)->create([
            'caption' => $caption,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
    }

    private function contactClick(
        Post $post,
        User $clicker,
        User $publisher,
        ?\DateTimeInterface $createdAt = null,
    ): PostContactClick {
        return PostContactClick::query()->create([
            'post_id' => $post->id,
            'clicker_id' => $clicker->id,
            'publisher_id' => $publisher->id,
            'created_at' => $createdAt ?? now(),
        ]);
    }
}
