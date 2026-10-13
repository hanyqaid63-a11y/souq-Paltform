<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Filament\Resources\Posts\Pages\ViewPost;
use App\Filament\Resources\Posts\RelationManagers\CommentsRelationManager;
use App\Filament\Widgets\UserStatsOverview;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorCommentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_comment_resource_is_restricted_to_supervisors(): void
    {
        $comment = Comment::factory()->create();

        $this->get('/supervisor/comments')->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create())
            ->get('/supervisor/comments')
            ->assertRedirect('/supervisor/login');

        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')
            ->get('/supervisor/comments')
            ->assertOk()
            ->assertSee($comment->body)
            ->assertSee($comment->user->name);
    }

    public function test_admin_removal_requires_a_reason_and_restore_reverses_the_moderation(): void
    {
        $admin = Admin::factory()->create();
        $comment = Comment::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(ManageComments::class)
            ->callTableAction('remove', $comment)
            ->assertHasTableActionErrors(['reason' => 'required']);

        $this->assertSame(CommentStatus::Visible, $comment->fresh()->status);

        Livewire::actingAs($admin, 'admin')
            ->test(ManageComments::class)
            ->callTableAction('remove', $comment, ['reason' => 'Community standards'])
            ->assertHasNoTableActionErrors();

        $comment->refresh();
        $this->assertSame(CommentStatus::Removed, $comment->status);
        $this->assertSame($admin->getKey(), $comment->removed_by);
        $this->assertSame('Community standards', $comment->removal_reason);
        $this->assertNotNull($comment->removed_at);

        Livewire::actingAs($admin, 'admin')
            ->test(ManageComments::class)
            ->callTableAction('restore', $comment)
            ->assertHasNoTableActionErrors();

        $comment->refresh();
        $this->assertSame(CommentStatus::Visible, $comment->status);
        $this->assertNull($comment->removed_by);
        $this->assertNull($comment->removed_at);
        $this->assertNull($comment->removal_reason);
    }

    public function test_post_view_shows_all_comments_and_uses_the_same_remove_action(): void
    {
        $admin = Admin::factory()->create();
        $post = Post::factory()->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
        $visibleComment = Comment::factory()->for($post)->create(['body' => 'Visible in supervisor post']);
        $removedComment = Comment::factory()->for($post)->create([
            'body' => 'Removed in supervisor post',
            'status' => CommentStatus::Removed,
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/posts/'.$post->id)
            ->assertOk()
            ->assertSee('Comments');

        Livewire::actingAs($admin, 'admin')
            ->test(CommentsRelationManager::class, [
                'ownerRecord' => $post,
                'pageClass' => ViewPost::class,
            ])
            ->assertCanSeeTableRecords([$visibleComment, $removedComment])
            ->assertTableActionVisible('remove', $visibleComment)
            ->assertTableActionVisible('restore', $removedComment)
            ->callTableAction('restore', $removedComment)
            ->assertHasNoTableActionErrors()
            ->callTableAction('remove', $visibleComment, ['reason' => 'Reviewed on post page'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(CommentStatus::Removed, $visibleComment->fresh()->status);
    }

    public function test_dashboard_comment_stats_use_cairo_today_and_the_configured_seven_day_window(): void
    {
        config(['souq.comments.last_7_days' => 7]);
        $this->travelTo('2026-10-13 12:00:00');
        $post = Post::factory()->create();
        $user = User::factory()->create();

        Comment::factory()->count(2)->for($post)->for($user)->create([
            'created_at' => now()->subHour(),
        ]);
        Comment::factory()->for($post)->for($user)->create([
            'created_at' => now()->subDays(3),
        ]);
        Comment::factory()->for($post)->for($user)->create([
            'created_at' => now()->subDays(8),
        ]);

        $admin = Admin::factory()->create();
        Livewire::actingAs($admin, 'admin');

        Livewire::test(UserStatsOverview::class)
            ->assertSee('Comments today')
            ->assertSee('Comments, last 7 days');

        $stats = new class extends UserStatsOverview
        {
            /** @return array<int, mixed> */
            public function values(): array
            {
                return array_map(static fn ($stat): mixed => $stat->getValue(), $this->getStats());
            }
        };

        $values = $stats->values();
        $this->assertSame(2, (int) $values[9]);
        $this->assertSame(3, (int) $values[10]);
    }
}
