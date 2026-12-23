<?php

namespace Tests\Feature;

use App\Actions\ReviewPost;
use App\Enums\PostStatus;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Widgets\UserStatsOverview;
use App\Models\Admin;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorPostReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_only_an_admin_can_open_the_posts_list_and_the_resource_is_view_only(): void
    {
        $this->get('/supervisor/posts')->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create())
            ->get('/supervisor/posts')
            ->assertRedirect('/supervisor/login');

        $admin = Admin::factory()->create();
        $post = Post::factory()->for(User::factory()->create())->create();

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/posts')
            ->assertOk()
            ->assertSee('Posts')
            ->assertSee(substr($post->caption, 0, 30));

        $this->get('/supervisor/posts/create')->assertNotFound();
        $this->get('/supervisor/posts/'.$post->id.'/edit')->assertNotFound();
    }

    public function test_posts_list_shows_published_posts_newest_first_without_review_actions(): void
    {
        $author = User::factory()->create();
        $olderPost = Post::factory()->for($author)->create([
            'status' => PostStatus::Published,
            'published_at' => now()->subDay(),
            'created_at' => now()->subDay(),
        ]);
        $newerPost = Post::factory()->for($author)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(ListPosts::class)
            ->assertCanSeeTableRecords([$newerPost, $olderPost], inOrder: true)
            ->assertTableActionDoesNotExist('approve')
            ->assertTableActionDoesNotExist('reject')
            ->assertTableActionVisible('remove', $newerPost);
    }

    public function test_admin_can_remove_a_published_post_with_a_reason(): void
    {
        $admin = Admin::factory()->create();
        $post = Post::factory()->for(User::factory()->create())->create([
            'status' => PostStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($admin, 'admin');
        Livewire::test(ListPosts::class)
            ->callTableAction('remove', $post, ['reason' => 'Policy violation'])
            ->assertHasNoTableActionErrors();

        $post->refresh();
        $this->assertSame(PostStatus::Removed, $post->status);
        $this->assertSame('Policy violation', $post->rejection_reason);
        $this->assertSame($admin->getKey(), $post->reviewed_by);
        $this->assertNotNull($post->published_at);
    }

    public function test_review_rejects_missing_reasons_and_rechecks_invalid_transitions(): void
    {
        $admin = Admin::factory()->create();
        $post = Post::factory()->for(User::factory()->create())->create();

        try {
            app(ReviewPost::class)->handle($admin, $post, PostStatus::Rejected);
            $this->fail('A rejection without a reason should fail validation.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                __('validation.posts.reason_required'),
                $exception->errors()['reason'][0],
            );
        }

        $post->status = PostStatus::Published;
        $post->save();

        $this->expectException(AuthorizationException::class);
        app(ReviewPost::class)->handle($admin, $post, PostStatus::Rejected, 'No longer pending');
    }

    public function test_admin_image_view_uses_authorized_route_and_caption_is_escaped(): void
    {
        Storage::fake('posts_private');
        $admin = Admin::factory()->create();
        $post = Post::factory()->for(User::factory()->create())->create([
            'caption' => '<script>alert(1)</script>',
        ]);
        $imagePath = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        Storage::disk('posts_private')->put($imagePath, $this->webpBytes());
        $image = $post->images()->create([
            'path' => $imagePath,
            'width' => 400,
            'height' => 400,
            'size_bytes' => 1200,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/posts/'.$post->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee(route('supervisor.posts.images.show', $image));

        $this->get(route('supervisor.posts.images.show', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_pending_posts_are_not_counted_in_the_navigation_or_dashboard(): void
    {
        Post::factory()->for(User::factory()->create())->create();

        $this->assertNull(PostResource::getNavigationBadge());

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(UserStatsOverview::class)
            ->assertDontSee('Posts awaiting review');
    }

    private function webpBytes(): string
    {
        $image = imagecreatetruecolor(400, 400);
        ob_start();
        imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        return is_string($content) ? $content : '';
    }
}
