<?php

namespace Tests\Feature;

use App\Actions\ModerateComment;
use App\Actions\RevokeUserStrike;
use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StrikesAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_a_comment_with_a_strike_creates_a_strike_and_notification(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
        $comment = Comment::factory()->for($post)->for($user)->create();

        app(ModerateComment::class)->remove($admin, $comment, 'Spam', true);

        $this->assertDatabaseHas('user_strikes', [
            'user_id' => $user->id,
            'comment_id' => $comment->id,
            'issued_by' => $admin->id,
            'reason' => 'Spam',
            'comment_body_snapshot' => $comment->body,
        ]);

        $notification = $user->fresh()->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('comment_removed_with_strike', $notification->data['kind']);
        $this->assertStringContainsString('هذا هو الإنذار رقم 1 من 3', __('ui.notification_strike_count', ['number' => 1, 'limit' => 3]));
    }

    public function test_removing_a_comment_without_a_strike_creates_no_strike(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
        $comment = Comment::factory()->for($post)->for($user)->create();

        app(ModerateComment::class)->remove($admin, $comment, 'Muted content', false);

        $this->assertDatabaseMissing('user_strikes', [
            'user_id' => $user->id,
            'comment_id' => $comment->id,
        ]);

        $this->assertSame(1, $user->fresh()->notifications()->count());
        $this->assertSame('comment_removed_without_strike', $user->fresh()->notifications()->first()->data['kind']);
    }

    public function test_revoke_lowers_the_active_count_and_notifies(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
        $comment = Comment::factory()->for($post)->for($user)->create();

        app(ModerateComment::class)->remove($admin, $comment, 'Spam', true);
        app(RevokeUserStrike::class)->handle($admin, $user, 'Appeal accepted');

        $this->assertSame(0, $user->fresh()->activeStrikes()->count());
        $this->assertDatabaseHas('user_strikes', [
            'user_id' => $user->id,
            'comment_id' => $comment->id,
            'revoke_reason' => 'Appeal accepted',
        ]);
        $this->assertContains('strike_revoked', $user->fresh()->notifications()->get()->pluck('data.kind')->all());
    }

    public function test_restoring_a_comment_can_revoke_its_tied_strike(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
        $comment = Comment::factory()->for($post)->for($user)->create([
            'status' => CommentStatus::Visible,
        ]);

        app(ModerateComment::class)->remove($admin, $comment, 'Spam', true);
        $comment->refresh();
        app(ModerateComment::class)->restore($admin, $comment, true);

        $this->assertSame(0, $user->fresh()->activeStrikes()->count());
        $this->assertNotNull($user->fresh()->strikes()->first()->revoked_at);
    }

    public function test_users_see_a_warning_banner_when_they_have_two_active_strikes(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($user)->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        foreach (range(1, 2) as $index) {
            $comment = Comment::factory()->for($post)->for($user)->create();
            app(ModerateComment::class)->remove($admin, $comment, "Strike {$index}", true);
        }

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(__('ui.strike_warning_banner'));
    }
}
