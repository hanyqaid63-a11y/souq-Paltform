<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\Admin;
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
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');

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

    public function test_commenting_notifies_the_post_owner_with_the_comment_and_commenter_name(): void
    {
        $this->travelTo('2026-10-15 15:00:00');
        $owner = User::factory()->create();
        $commenter = User::factory()->create(['name' => '<i>Commenter</i>']);
        $post = $this->publishedPost($owner);
        $post->update(['caption' => 'Post being discussed']);
        $admins = Admin::factory()->count(2)->create();
        $body = '<b>Comment content</b>';

        $this->actingAs($commenter)
            ->postJson(route('posts.comments.store', $post), ['body' => $body])
            ->assertOk()
            ->assertJsonPath('count', 1);

        $notification = $owner->fresh()->notifications()->firstOrFail();
        $this->assertSame('comment_added', $notification->data['kind']);
        $this->assertSame($body, $notification->data['comment_body']);
        $this->assertSame('<i>Commenter</i>', $notification->data['commenter_name']);
        $this->assertSame($post->id, $notification->data['post_id']);
        $this->assertSame('Post being discussed', $notification->data['post_caption']);
        $this->assertSame('2026-10-15T15:00:00+00:00', $notification->data['comment_created_at']);
        $this->assertSame(0, $commenter->fresh()->notifications()->count());

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('علق &lt;i&gt;Commenter&lt;/i&gt; على منشورك:', false)
            ->assertSee(route('posts.show', $post).'#comments', false)
            ->assertSee('Post being discussed')
            ->assertSee('&lt;b&gt;Comment content&lt;/b&gt;', false)
            ->assertSee('التاريخ والوقت: 2026-10-15 18:00')
            ->assertDontSee('<b>Comment content</b>', false);

        foreach ($admins as $admin) {
            $adminNotification = $admin->fresh()->notifications()->firstOrFail();
            $this->assertSame('New comment on a post', $adminNotification->data['title']);
            $this->assertStringContainsString('Commenter: <i>Commenter</i>', $adminNotification->data['body']);
            $this->assertStringContainsString('Post #'.$post->id.': Post being discussed', $adminNotification->data['body']);
            $this->assertStringContainsString('Comment: '.$body, $adminNotification->data['body']);
            $this->assertStringContainsString('Date: Oct 15, 2026 18:00', $adminNotification->data['body']);
        }
    }

    public function test_reply_is_added_under_comment_and_notifies_its_author(): void
    {
        $this->travelTo('2026-10-15 15:00:00');
        $postOwner = User::factory()->create();
        $commentAuthor = User::factory()->create(['name' => 'Original commenter']);
        $replier = User::factory()->create(['name' => '<b>Replier</b>']);
        $post = $this->publishedPost($postOwner);
        $parent = Comment::factory()->for($post)->for($commentAuthor)->create([
            'body' => 'Original comment',
        ]);

        $response = $this->actingAs($replier)
            ->postJson(route('comments.replies.store', $parent), [
                'body' => '<i>Reply body</i>',
            ]);

        $response->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('reply_count', 1);
        $this->assertStringContainsString('data-comment-parent-id="'.$parent->id.'"', $response->json('html'));
        $this->assertStringContainsString('&lt;i&gt;Reply body&lt;/i&gt;', $response->json('html'));
        $this->assertDatabaseHas('comments', [
            'parent_id' => $parent->id,
            'post_id' => $post->id,
            'user_id' => $replier->id,
            'body' => '<i>Reply body</i>',
            'status' => CommentStatus::Visible->value,
        ]);

        $notification = $commentAuthor->fresh()->notifications()->firstOrFail();
        $this->assertSame('comment_reply', $notification->data['kind']);
        $this->assertSame('<b>Replier</b>', $notification->data['commenter_name']);
        $this->assertSame('<i>Reply body</i>', $notification->data['reply_body']);
        $this->assertSame('Original comment', $notification->data['parent_comment_body']);
        $this->assertSame($post->id, $notification->data['post_id']);
        $this->assertSame('2026-10-15T15:00:00+00:00', $notification->data['reply_created_at']);
        $this->assertSame(0, $postOwner->fresh()->notifications()->count());
        $this->assertSame(0, $replier->fresh()->notifications()->count());

        $this->actingAs($commentAuthor)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('رد &lt;b&gt;Replier&lt;/b&gt; على تعليقك:', false)
            ->assertSee(route('posts.show', $post).'#comments', false)
            ->assertSee('Original comment')
            ->assertSee('&lt;i&gt;Reply body&lt;/i&gt;', false)
            ->assertSee('التاريخ والوقت: 2026-10-15 18:00');

        $this->get(route('posts.comments.index', $post), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Original comment')
                && str_contains($html, '&lt;i&gt;Reply body&lt;/i&gt;'));

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Original comment')
            ->assertSee('&lt;i&gt;Reply body&lt;/i&gt;', false)
            ->assertSee(route('comments.replies.store', $parent), false);
    }

    public function test_replies_require_a_visible_top_level_comment_and_authentication(): void
    {
        $post = $this->publishedPost();
        $parent = Comment::factory()->for($post)->create();
        $reply = Comment::factory()->for($post)->create(['parent_id' => $parent->id]);
        $removedParent = Comment::factory()->for($post)->create([
            'status' => CommentStatus::Removed,
        ]);
        $user = User::factory()->create();

        $this->postJson(route('comments.replies.store', $parent), ['body' => 'Guest reply'])
            ->assertUnauthorized();

        $this->actingAs($user)
            ->postJson(route('comments.replies.store', $reply), ['body' => 'Nested reply'])
            ->assertNotFound();
        $this->postJson(route('comments.replies.store', $removedParent), ['body' => 'Hidden reply'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 3);
    }

    public function test_replying_to_own_comment_does_not_send_a_notification_to_the_author(): void
    {
        $author = User::factory()->create();
        $post = $this->publishedPost();
        $parent = Comment::factory()->for($post)->for($author)->create();

        $this->actingAs($author)
            ->postJson(route('comments.replies.store', $parent), ['body' => 'Self reply'])
            ->assertOk();

        $this->assertSame(0, $author->fresh()->notifications()->count());
    }

    public function test_post_owner_does_not_get_a_notification_for_their_own_comment(): void
    {
        $owner = User::factory()->create();
        $post = $this->publishedPost($owner);
        $admin = Admin::factory()->create();

        $this->actingAs($owner)
            ->postJson(route('posts.comments.store', $post), ['body' => 'My own comment'])
            ->assertOk();

        $this->assertSame(0, $owner->fresh()->notifications()->count());
        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_json_comment_creation_returns_an_escaped_server_rendered_fragment_and_count(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/posts/'.$post->id.'/comments', ['body' => '<script>alert(1)</script>']);

        $response->assertOk()->assertJsonPath('count', 1);
        $this->assertStringContainsString('&lt;script&gt;', $response->json('html'));
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->json('html'));
        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => '<script>alert(1)</script>',
            'status' => CommentStatus::Visible->value,
        ]);
    }

    public function test_json_creation_rejects_guests_and_invalid_bodies_with_arabic_responses(): void
    {
        $owner = User::factory()->create();
        $post = $this->publishedPost($owner);

        $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'Guest'])
            ->assertUnauthorized()
            ->assertJsonPath('message', __('ui.login_to_comment'));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->postJson('/posts/'.$post->id.'/comments', ['body' => " \n "])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', __('validation.comments.body_required'));

        $this->assertDatabaseCount('comments', 0);
        $this->assertSame(0, $owner->fresh()->notifications()->count());
    }

    public function test_guest_comment_login_link_sets_a_feed_return_target_for_a_published_post(): void
    {
        $post = $this->publishedPost();

        $this->get(route('login', ['comment_post' => $post->id]))
            ->assertOk()
            ->assertSessionHas('url.intended', route('home').'#post-'.$post->id.'-comments');
    }

    public function test_json_creation_preserves_blocked_duplicate_daily_and_throttle_rules(): void
    {
        config(['souq.comments.per_day' => 2]);
        $post = $this->publishedPost();
        $blockedUser = User::factory()->create(['blocked_at' => now()]);

        $this->actingAs($blockedUser)
            ->postJson('/posts/'.$post->id.'/comments', ['body' => 'Blocked'])
            ->assertForbidden()
            ->assertJsonPath('message', __('ui.account_suspended'));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->postJson('/posts/'.$post->id.'/comments', ['body' => 'Repeat'])
            ->assertOk();
        $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'Repeat'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', __('ui.comment_duplicate'));
        $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'Second'])
            ->assertOk();
        $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'Third'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', __('ui.comment_daily_limit', ['limit' => 2]));
    }

    public function test_json_throttle_returns_a_localized_429_response(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'JSON '.$attempt])->assertOk();
        }

        $this->postJson('/posts/'.$post->id.'/comments', ['body' => 'JSON six'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', __('ui.comment_rate_limited'));
    }

    public function test_normal_comment_validation_redirects_to_the_feed_card_anchor(): void
    {
        $post = $this->publishedPost();

        $this->actingAs(User::factory()->create())
            ->post(route('posts.comments.store', $post), ['body' => ' '])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments')
            ->assertSessionHasErrors(['body']);
    }

    public function test_json_comment_deletion_obeys_author_and_post_owner_policy(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $other = User::factory()->create();
        $post = $this->publishedPost($owner);
        $comment = Comment::factory()->for($post)->for($author)->create();

        $this->actingAs($other)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertForbidden();
        $this->assertModelExists($comment);

        $this->actingAs($owner)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertForbidden();
        $this->assertModelExists($comment);

        $this->actingAs($author)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertOk()
            ->assertJsonPath('deleted', true)
            ->assertJsonPath('count', 0);
        $this->assertModelMissing($comment);
    }

    public function test_comment_author_can_edit_their_comment_but_other_users_cannot(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = $this->publishedPost($owner);
        $comment = Comment::factory()->for($post)->for($author)->create([
            'body' => 'Original comment',
        ]);

        $this->get(route('posts.comments.index', $post))
            ->assertOk()
            ->assertDontSee('data-comment-update-form', false)
            ->assertDontSee('data-comment-delete-form', false);
        $this->actingAs($author)
            ->get(route('posts.comments.index', $post))
            ->assertOk()
            ->assertSee('data-comment-update-form', false)
            ->assertSee('data-comment-delete-form', false);

        $this->actingAs($owner)
            ->putJson(route('comments.update', $comment), ['body' => 'Owner edit'])
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->putJson(route('comments.update', $comment), ['body' => 'Other edit'])
            ->assertForbidden();
        $this->assertSame('Original comment', $comment->fresh()->body);

        $response = $this->actingAs($author)
            ->putJson(route('comments.update', $comment), ['body' => '<script>Edited</script>']);

        $response->assertOk()->assertJsonPath('count', 1);
        $this->assertStringContainsString('&lt;script&gt;Edited&lt;/script&gt;', $response->json('html'));
        $this->assertStringNotContainsString('<script>Edited</script>', $response->json('html'));
        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'body' => '<script>Edited</script>',
        ]);
    }

    public function test_guest_cannot_update_a_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->putJson(route('comments.update', $comment), ['body' => 'Attempted edit'])
            ->assertUnauthorized();

        $this->assertModelExists($comment);
    }

    public function test_author_can_update_a_comment_without_javascript(): void
    {
        $author = User::factory()->create();
        $post = $this->publishedPost();
        $comment = Comment::factory()->for($post)->for($author)->create();

        $this->actingAs($author)
            ->put(route('comments.update', $comment), ['body' => 'Updated without JavaScript'])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments')
            ->assertSessionHas('status', __('ui.comment_updated'));

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'body' => 'Updated without JavaScript',
        ]);
    }

    public function test_blocked_user_cannot_edit_their_own_comment(): void
    {
        $author = User::factory()->create(['blocked_at' => now()]);
        $comment = Comment::factory()->for($this->publishedPost())->for($author)->create();

        $this->actingAs($author)
            ->putJson(route('comments.update', $comment), ['body' => 'Attempted edit'])
            ->assertForbidden();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'body' => $comment->body,
        ]);
    }

    public function test_author_cannot_edit_a_removed_comment(): void
    {
        $author = User::factory()->create();
        $comment = Comment::factory()
            ->for($this->publishedPost())
            ->for($author)
            ->create(['status' => CommentStatus::Removed]);

        $this->actingAs($author)
            ->putJson(route('comments.update', $comment), ['body' => 'Attempted edit'])
            ->assertForbidden();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'body' => $comment->body,
            'status' => CommentStatus::Removed->value,
        ]);
    }

    public function test_feed_card_has_the_contact_comment_and_empty_action_slots(): void
    {
        $post = $this->publishedPost();
        Comment::factory()->for($post)->create();

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('aria-label="'.__('ui.contact_via_whatsapp').'"', false)
            ->assertSee('title="'.__('ui.contact_via_whatsapp').'"', false)
            ->assertSee('formtarget="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('data-comments-toggle', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="post-'.$post->id.'-comments"', false)
            ->assertSee('<span data-comment-count>1</span>', false)
            ->assertDontSee('data-action="like"', false)
            ->assertDontSee('data-action="share"', false)
            ->assertDontSee(__('ui.contact_click_recorded_note'));
    }

    public function test_comment_fragment_returns_five_then_ten_visible_comments(): void
    {
        $post = $this->publishedPost();

        for ($index = 0; $index < 17; $index++) {
            Comment::factory()->for($post)->create([
                'body' => sprintf('Fragment comment %02d', $index),
                'created_at' => now()->subMinutes($index),
            ]);
        }
        Comment::factory()->for($post)->create([
            'body' => 'Removed fragment comment',
            'status' => CommentStatus::Removed,
        ]);

        $firstPage = $this->getJson('/posts/'.$post->id.'/comments?page=1')
            ->assertOk()
            ->assertJsonPath('page', 1)
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_page', 2);
        $firstHtml = $firstPage->json('html');
        $this->assertStringContainsString('Fragment comment 00', $firstHtml);
        $this->assertStringContainsString('Fragment comment 04', $firstHtml);
        $this->assertStringNotContainsString('Fragment comment 05', $firstHtml);
        $this->assertStringNotContainsString('Removed fragment comment', $firstHtml);

        $secondPage = $this->getJson('/posts/'.$post->id.'/comments?page=2')
            ->assertOk()
            ->assertJsonPath('page', 2)
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_page', 3);
        $secondHtml = $secondPage->json('html');
        $this->assertStringContainsString('Fragment comment 05', $secondHtml);
        $this->assertStringContainsString('Fragment comment 14', $secondHtml);
        $this->assertStringNotContainsString('Fragment comment 15', $secondHtml);

        $thirdPage = $this->getJson('/posts/'.$post->id.'/comments?page=3')
            ->assertOk()
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('next_page', null);
        $this->assertStringContainsString('Fragment comment 16', $thirdPage->json('html'));

        $this->get('/posts/'.$post->id.'/comments?page=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('data-comment-fragment', false);
    }

    public function test_fragment_query_count_is_bounded_by_the_requested_page(): void
    {
        $post = $this->publishedPost();
        Comment::factory()->count(40)->for($post)->create();

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->getJson('/posts/'.$post->id.'/comments?page=1')
            ->assertOk()
            ->assertJsonPath('has_more', true);

        $this->assertLessThanOrEqual(4, count($queries));
    }

    public function test_guest_is_redirected_to_login_and_returned_to_the_post(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create(['password' => 'CorrectHorse42!']);

        $this->post(route('posts.comments.store', $post), ['body' => 'Guest comment'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('home').'#post-'.$post->id.'-comments');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectHorse42!',
        ])->assertRedirect(route('home').'#post-'.$post->id.'-comments');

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
            $this->getJson('/posts/'.$post->id.'/comments')->assertNotFound();
        }

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_body_is_trimmed_and_control_characters_are_stripped(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('posts.comments.store', $post), ['body' => " \0\x01hello\tworld\r\nnext\x7f "])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');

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
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');
        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Repeated text'])
            ->assertSessionHasErrors(['body' => __('ui.comment_duplicate')]);

        $this->travel(11)->minutes();
        $this->post(route('posts.comments.store', $post), ['body' => 'Repeated text'])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');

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
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');
        $this->post(route('posts.comments.store', $post), ['body' => 'Second'])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');
        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Third'])
            ->assertSessionHasErrors(['body' => __('ui.comment_daily_limit', ['limit' => 2])]);

        $this->travelTo('2026-10-13 21:01:00');
        $this->post(route('posts.comments.store', $post), ['body' => 'New Cairo day'])
            ->assertRedirect(route('home').'#post-'.$post->id.'-comments');

        $this->assertDatabaseCount('comments', 3);
    }

    public function test_comment_creation_is_throttled_to_five_per_user_per_minute(): void
    {
        $post = $this->publishedPost();
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('posts.comments.store', $post), ['body' => 'Comment '.$attempt])
                ->assertRedirect(route('home').'#post-'.$post->id.'-comments');
        }

        $this->from(route('posts.show', $post))
            ->post(route('posts.comments.store', $post), ['body' => 'Sixth comment'])
            ->assertSessionHasErrors(['body' => __('ui.comment_rate_limited')]);

        $this->assertDatabaseCount('comments', 5);
    }

    public function test_author_can_delete_but_post_owner_and_other_users_cannot(): void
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
            ->assertForbidden();
        $this->assertModelExists($ownerComment);
    }

    public function test_guest_cannot_delete_a_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->deleteJson(route('comments.destroy', $comment))->assertUnauthorized();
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

        $this->assertLessThanOrEqual(6, count($queries));
    }

    public function test_feed_query_count_stays_bounded_with_many_posts_and_comments(): void
    {
        for ($postIndex = 0; $postIndex < 20; $postIndex++) {
            $post = $this->publishedPost();
            Comment::factory()->count(8)->for($post)->create();
        }

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->get(route('home'))->assertOk();

        $this->assertLessThanOrEqual(6, count($queries));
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
