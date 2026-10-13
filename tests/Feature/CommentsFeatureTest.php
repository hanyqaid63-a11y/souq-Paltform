<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommentsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_comment_on_a_published_post_and_the_body_is_escaped(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->for(User::factory())->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($user)
            ->post('/posts/'.$post->id.'/comments', [
                'body' => '<script>alert(1)</script>',
                'status' => 'removed',
                'removed_by' => 999,
                'removed_at' => now()->toDateTimeString(),
                'removal_reason' => 'forged',
            ])
            ->assertRedirect('/posts/'.$post->id.'#comments');

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => '<script>alert(1)</script>',
            'status' => CommentStatus::Visible->value,
            'removed_by' => null,
            'removed_at' => null,
            'removal_reason' => null,
        ]);

        $this->get('/posts/'.$post->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_guest_is_redirected_to_login_and_returned_to_the_post(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create(['password' => 'CorrectHorse42!']);

        $this->post(route('posts.comments.store', $post), ['body' => 'Guest comment'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('posts.show', $post).'#comments');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
        ])->assertRedirect(route('posts.show', $post).'#comments');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_only_published_posts_accept_comments_or_show_the_detail_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([PostStatus::Pending, PostStatus::Rejected, PostStatus::Removed] as $status) {
            $post = Post::factory()->create(['status' => $status]);

            $this->post(route('posts.comments.store', $post), ['body' => 'Not allowed'])
                ->assertNotFound();
            $this->get(route('posts.show', $post))->assertNotFound();
        }

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_body_is_trimmed_and_control_characters_are_stripped(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('posts.comments.store', $post), ['body' => " \0\x01hello\tworld\r\nnext\x7f "])
            ->assertRedirect(route('posts.show', $post).'#comments');

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => "helloworld\nnext",
        ]);
    }

    public function test_comment_validation_rejects_blank_and_overlong_bodies(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => " \n "])
            ->assertSessionHasErrors(['body' => __('validation.comments.body_required')]);

        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => str_repeat('ا', 501)])
            ->assertSessionHasErrors(['body' => __('validation.comments.body_max', ['max' => 500])]);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_blocked_users_cannot_comment(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create(['blocked_at' => now()]);

        $this->actingAs($user)
            ->post(route('posts.comments.store', $post), ['body' => 'Blocked comment'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('ui.account_suspended')]);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_duplicate_comments_are_rejected_until_ten_minutes_have_passed(): void
    {
        $this->travelTo('2026-10-13 10:00:00');
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('posts.comments.store', $post), ['body' => 'Repeated text'])
            ->assertRedirect(route('posts.show', $post).'#comments');
        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Repeated text'])
            ->assertSessionHasErrors(['body' => __('ui.comment_duplicate')]);

        $this->travel(11)->minutes();
        $this->post(route('posts.comments.store', $post), ['body' => 'Repeated text'])
            ->assertRedirect(route('posts.show', $post).'#comments');

        $this->assertDatabaseCount('comments', 2);
    }

    public function test_daily_comment_limit_uses_cairo_midnight(): void
    {
        config(['souq.comments.per_day' => 2]);
        $this->travelTo('2026-10-13 20:59:00');
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('posts.comments.store', $post), ['body' => 'First'])
            ->assertRedirect(route('posts.show', $post).'#comments');
        $this->post(route('posts.comments.store', $post), ['body' => 'Second'])
            ->assertRedirect(route('posts.show', $post).'#comments');
        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Third'])
            ->assertSessionHasErrors(['body' => __('ui.comment_daily_limit', ['limit' => 2])]);

        $this->travelTo('2026-10-13 21:01:00');
        $this->post(route('posts.comments.store', $post), ['body' => 'New Cairo day'])
            ->assertRedirect(route('posts.show', $post).'#comments');

        $this->assertDatabaseCount('comments', 3);
    }

    public function test_comment_creation_is_throttled_to_five_per_user_per_minute(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('posts.comments.store', $post), ['body' => 'Comment '.$attempt])
                ->assertRedirect(route('posts.show', $post).'#comments');
        }

        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Sixth comment'])
            ->assertSessionHasErrors(['body' => __('ui.comment_rate_limited')]);

        $this->assertDatabaseCount('comments', 5);
    }

    public function test_author_and_post_owner_can_delete_but_other_users_cannot(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = $this->publishedPost($owner);
        $comment = Comment::factory()->for($post)->for($author)->create();

        $this->actingAs($otherUser)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();
        $this->assertModelExists($comment);

        $this->actingAs($author)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();
        $this->assertModelMissing($comment);

        $ownerComment = Comment::factory()->for($post)->for($author)->create();
        $this->actingAs($owner)
            ->delete(route('comments.destroy', $ownerComment))
            ->assertRedirect();
        $this->assertModelMissing($ownerComment);
    }

    public function test_guest_cannot_delete_a_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->delete(route('comments.destroy', $comment))->assertRedirect(route('login'));

        $this->assertModelExists($comment);
    }

    public function test_feed_counts_only_visible_comments_with_a_bounded_query_count(): void
    {
        $post = $this->publishedPost();
        Comment::factory()->for($post)->create();
        Comment::factory()->for($post)->create(['status' => CommentStatus::Removed]);

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('ui.post_comments', ['count' => 1]));

        $this->assertLessThanOrEqual(4, count($queries));
    }

    public function test_post_deletion_cascades_comments(): void
    {
        $post = $this->publishedPost();
        $comment = Comment::factory()->for($post)->create();

        $post->deleteOrFail();

        $this->assertModelMissing($comment);
    }

    public function test_comments_are_hidden_when_a_post_stops_being_published(): void
    {
        $post = $this->publishedPost();
        $comment = Comment::factory()->for($post)->create(['body' => 'Must no longer be public']);
        $post->status = PostStatus::Removed;
        $post->save();

        $this->get(route('posts.show', $post))->assertNotFound();
        $this->get(route('home'))->assertDontSee('Must no longer be public');

        $this->assertModelExists($comment);
    }

    public function test_public_comments_are_newest_first_and_paginated_twenty_per_page(): void
    {
        $post = $this->publishedPost();

        for ($index = 0; $index < 21; $index++) {
            Comment::factory()->for($post)->create([
                'body' => sprintf('Page comment %02d', $index),
                'created_at' => now()->subMinutes($index),
            ]);
        }

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSeeInOrder(['Page comment 00', 'Page comment 01'])
            ->assertDontSee('Page comment 20');

        $this->get(route('posts.show', ['post' => $post, 'page' => 2]))
            ->assertOk()
            ->assertSee('Page comment 20')
            ->assertDontSee('Page comment 00');
    }

    private function publishedPost(?User $owner = null): Post
    {
        return Post::factory()->for($owner ?? User::factory())->create([
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
    }
}
