<?php

namespace Tests\Feature;

use App\Actions\CreateContentReport;
use App\Actions\ReviewContentReport;
use App\Enums\CommentStatus;
use App\Enums\ContentReportAction;
use App\Enums\ContentReportStatus;
use App\Enums\PostStatus;
use App\Filament\Resources\ContentReports\Pages\ManageContentReports;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_authenticated_users_can_report_published_posts_and_visible_comments(): void
    {
        $reporter = User::factory()->create();
        $post = $this->publishedPost();
        $comment = Comment::factory()->for($post)->create(['body' => 'Reported comment']);

        $this->actingAs($reporter)
            ->post(route('posts.reports.store', $post), ['reason' => 'This post is misleading.'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', __('ui.report_submitted'));
        $this->actingAs($reporter)
            ->post(route('comments.reports.store', $comment), ['reason' => 'This comment is abusive.'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', __('ui.report_submitted'));

        $this->assertDatabaseHas('content_reports', [
            'reporter_id' => $reporter->id,
            'reportable_type' => Post::class,
            'reportable_id' => $post->id,
            'reported_user_id' => $post->user_id,
            'reported_user_name' => $post->user->name,
            'reported_content' => $post->caption,
            'reason' => 'This post is misleading.',
            'status' => ContentReportStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('content_reports', [
            'reporter_id' => $reporter->id,
            'reportable_type' => Comment::class,
            'reportable_id' => $comment->id,
            'reported_content' => 'Reported comment',
            'reason' => 'This comment is abusive.',
            'status' => ContentReportStatus::Pending->value,
        ]);
        $notifications = $reporter->fresh()->notifications;
        $this->assertCount(2, $notifications);
        $this->assertSame(
            ['content_report_submitted', 'content_report_submitted'],
            $notifications->pluck('data.kind')->all(),
        );
        $this->assertTrue($notifications->contains(
            fn ($notification): bool => $notification->data['reported_content'] === $post->caption
                && $notification->data['target_type'] === 'post',
        ));
    }

    public function test_comment_report_form_renders_post_method_and_correct_action(): void
    {
        $comment = Comment::factory()->for($this->publishedPost())->create();

        $this->actingAs(User::factory()->create())
            ->get(route('posts.show', $comment->post))
            ->assertOk()
            ->assertSee('method="POST" action="'.route('comments.reports.store', $comment).'"', false)
            ->assertSee('formmethod="POST"', false);
    }

    public function test_post_report_form_is_available_when_feed_comments_are_collapsed(): void
    {
        $post = $this->publishedPost();

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-comments-toggle', false)
            ->assertSee('data-inline-comments hidden', false)
            ->assertSee('class="overflow-visible rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]" data-post-card', false)
            ->assertSee('method="POST" action="'.route('posts.reports.store', $post).'"', false);
    }

    public function test_comment_owner_cannot_see_or_submit_a_report_for_their_own_comment(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()
            ->for($this->publishedPost())
            ->for($owner)
            ->create(['body' => 'My own comment']);

        $this->actingAs($owner)
            ->get(route('posts.show', $comment->post))
            ->assertOk()
            ->assertDontSee(route('comments.reports.store', $comment), false);

        $this->post(route('comments.reports.store', $comment), ['reason' => 'Self-report'])
            ->assertForbidden();

        $this->assertDatabaseCount('content_reports', 0);
    }

    public function test_report_reason_is_required_and_invalid_submission_creates_no_report(): void
    {
        $post = $this->publishedPost();

        $this->actingAs(User::factory()->create())
            ->post(route('posts.reports.store', $post), ['reason' => ''])
            ->assertRedirect()
            ->assertSessionHasErrors(['reason' => __('ui.report_reason_required')]);

        $this->assertDatabaseCount('content_reports', 0);
    }

    public function test_report_reason_cannot_exceed_two_thousand_characters(): void
    {
        $post = $this->publishedPost();

        $this->actingAs(User::factory()->create())
            ->post(route('posts.reports.store', $post), ['reason' => str_repeat('a', 2001)])
            ->assertRedirect()
            ->assertSessionHasErrors(['reason' => __('ui.report_reason_too_long')]);

        $this->assertDatabaseCount('content_reports', 0);
    }

    public function test_guests_cannot_submit_reports(): void
    {
        $post = $this->publishedPost();

        $this->post(route('posts.reports.store', $post), ['reason' => 'Review this'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('content_reports', 0);
    }

    public function test_non_published_posts_and_removed_comments_cannot_be_reported(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->create();
        $publishedPost = $this->publishedPost();
        $removedComment = Comment::factory()
            ->for($publishedPost)
            ->create(['status' => CommentStatus::Removed]);

        $this->actingAs($reporter)
            ->post(route('posts.reports.store', $post), ['reason' => 'Review this'])
            ->assertNotFound();
        $this->post(route('comments.reports.store', $removedComment), ['reason' => 'Review this'])
            ->assertNotFound();

        $this->assertDatabaseCount('content_reports', 0);
    }

    public function test_only_supervisors_can_access_the_report_queue(): void
    {
        $report = ContentReport::factory()->create();

        $this->get('/supervisor/content-reports')->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create())
            ->get('/supervisor/content-reports')
            ->assertRedirect('/supervisor/login');

        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')
            ->get('/supervisor/content-reports')
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee($report->reason);

        $this->get('/supervisor/content-reports/create')->assertNotFound();
        $this->get('/supervisor/content-reports/'.$report->id.'/edit')->assertNotFound();
    }

    public function test_report_queue_shows_report_details_and_the_reported_content_owner(): void
    {
        $owner = User::factory()->create([
            'name' => 'Reported account owner',
            'email' => 'owner@example.test',
            'phone' => '01012345678',
        ]);
        $reporter = User::factory()->create(['name' => 'Report author']);
        $post = $this->publishedPost($owner, 'A detailed reported post');
        $this->actingAs($reporter)
            ->post(route('posts.reports.store', $post), ['reason' => 'The listing is deceptive.']);
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get('/supervisor/content-reports')
            ->assertOk()
            ->assertSee('A detailed reported post')
            ->assertSee('The listing is deceptive.')
            ->assertSee('Report author')
            ->assertSee('Reported account owner')
            ->assertSee('owner@example.test')
            ->assertSee('01012345678');
    }

    public function test_supervisor_must_provide_a_note_to_accept_or_reject_a_report(): void
    {
        $admin = Admin::factory()->create();
        $report = ContentReport::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, ['decision' => ContentReportStatus::Accepted->value])
            ->assertHasTableActionErrors(['review_note' => 'required']);

        $this->assertSame(ContentReportStatus::Pending, $report->fresh()->status);
        $this->assertNull($report->fresh()->reviewed_by);
    }

    public function test_supervisor_can_accept_or_reject_reports_with_a_note(): void
    {
        $admin = Admin::factory()->create();
        $acceptedReport = ContentReport::factory()->create();
        $rejectedReport = ContentReport::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $acceptedReport, [
                'decision' => ContentReportStatus::Accepted->value,
                'review_note' => 'The report is valid.',
            ])
            ->assertHasNoTableActionErrors();
        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $rejectedReport, [
                'decision' => ContentReportStatus::Rejected->value,
                'review_note' => 'The report is not substantiated.',
            ])
            ->assertHasNoTableActionErrors();

        $acceptedReport->refresh();
        $this->assertSame(ContentReportStatus::Accepted, $acceptedReport->status);
        $this->assertSame($admin->id, $acceptedReport->reviewed_by);
        $this->assertSame('The report is valid.', $acceptedReport->review_note);
        $this->assertNotNull($acceptedReport->reviewed_at);

        $rejectedReport->refresh();
        $this->assertSame(ContentReportStatus::Rejected, $rejectedReport->status);
        $this->assertSame($admin->id, $rejectedReport->reviewed_by);
        $this->assertSame('The report is not substantiated.', $rejectedReport->review_note);
        $this->assertNotNull($rejectedReport->reviewed_at);

        $notification = $rejectedReport->reporter->fresh()
            ->notifications()
            ->where('data->kind', 'content_report_reviewed')
            ->latest()
            ->firstOrFail();
        $this->assertSame('content_report_reviewed', $notification->data['kind']);
        $this->assertSame(ContentReportStatus::Rejected->value, $notification->data['status']);
        $this->assertSame('The report is not substantiated.', $notification->data['review_note']);
    }

    public function test_supervisor_can_remove_reported_comment_and_choose_whether_to_issue_a_strike(): void
    {
        $admin = Admin::factory()->create();
        $reporter = User::factory()->create();
        $commenter = User::factory()->create();
        $comment = Comment::factory()->for($this->publishedPost())->for($commenter)->create();
        $report = app(CreateContentReport::class)->handle($reporter, $comment, 'Abusive comment');

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, [
                'decision' => ContentReportStatus::Accepted->value,
                'moderation_action' => ContentReportAction::RemoveContent->value,
                'issue_strike' => false,
                'review_note' => 'The comment violates the rules.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(CommentStatus::Removed, $comment->fresh()->status);
        $this->assertSame('The comment violates the rules.', $comment->fresh()->removal_reason);
        $this->assertDatabaseMissing('user_strikes', ['comment_id' => $comment->id]);
        $this->assertSame(
            ContentReportAction::RemoveContent->value,
            $report->fresh()->moderation_action,
        );
        $this->assertSame(
            'content_report_reviewed',
            $reporter->fresh()
                ->notifications()
                ->where('data->kind', 'content_report_reviewed')
                ->latest()
                ->firstOrFail()
                ->data['kind'],
        );
    }

    public function test_supervisor_can_remove_a_reported_comment_and_issue_a_strike(): void
    {
        $admin = Admin::factory()->create();
        $reporter = User::factory()->create();
        $commenter = User::factory()->create();
        $comment = Comment::factory()->for($this->publishedPost())->for($commenter)->create();
        $report = app(CreateContentReport::class)->handle($reporter, $comment, 'Harassment');

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, [
                'decision' => ContentReportStatus::Accepted->value,
                'moderation_action' => ContentReportAction::RemoveContent->value,
                'issue_strike' => true,
                'review_note' => 'Harassment was confirmed.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('user_strikes', [
            'user_id' => $commenter->id,
            'comment_id' => $comment->id,
            'issued_by' => $admin->id,
            'reason' => 'Harassment was confirmed.',
        ]);
    }

    public function test_supervisor_can_block_reported_account_using_the_existing_block_action(): void
    {
        $admin = Admin::factory()->create();
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $post = $this->publishedPost($owner);
        $report = app(CreateContentReport::class)->handle($reporter, $post, 'Fraudulent listing');

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, [
                'decision' => ContentReportStatus::Accepted->value,
                'moderation_action' => ContentReportAction::BlockAccount->value,
                'block_reason' => 'Repeated fraudulent listings',
                'review_note' => 'The report was verified.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertTrue($owner->fresh()->isBlocked());
        $this->assertSame('Repeated fraudulent listings', $owner->fresh()->blocked_reason);
        $this->assertDatabaseHas('user_moderation_logs', [
            'user_id' => $owner->id,
            'admin_id' => $admin->id,
            'action' => 'blocked',
            'reason' => 'Repeated fraudulent listings',
        ]);
    }

    public function test_report_action_block_requires_a_reason_and_keeps_report_pending(): void
    {
        $admin = Admin::factory()->create();
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $post = $this->publishedPost($owner);
        $report = app(CreateContentReport::class)->handle($reporter, $post, 'Fraudulent listing');

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, [
                'decision' => ContentReportStatus::Accepted->value,
                'moderation_action' => ContentReportAction::BlockAccount->value,
                'review_note' => 'The report was verified.',
            ])
            ->assertHasTableActionErrors(['block_reason' => 'required']);

        $this->assertFalse($owner->fresh()->isBlocked());
        $this->assertSame(ContentReportStatus::Pending, $report->fresh()->status);
        $this->assertDatabaseCount('user_moderation_logs', 0);
    }

    public function test_supervisor_can_remove_a_post_and_block_its_owner_from_one_report(): void
    {
        $admin = Admin::factory()->create();
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $post = $this->publishedPost($owner);
        $report = app(CreateContentReport::class)->handle($reporter, $post, 'Prohibited item');

        Livewire::actingAs($admin, 'admin')
            ->test(ManageContentReports::class)
            ->callTableAction('review', $report, [
                'decision' => ContentReportStatus::Accepted->value,
                'moderation_action' => ContentReportAction::RemoveContentAndBlockAccount->value,
                'block_reason' => 'Prohibited item sales',
                'review_note' => 'The content and account both violated policy.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(PostStatus::Removed, $post->fresh()->status);
        $this->assertSame('The content and account both violated policy.', $post->fresh()->rejection_reason);
        $this->assertTrue($owner->fresh()->isBlocked());
        $this->assertSame(
            ContentReportAction::RemoveContentAndBlockAccount->value,
            $report->fresh()->moderation_action,
        );
    }

    public function test_reporter_can_track_receipt_and_decision_from_notifications(): void
    {
        $reporter = User::factory()->create();
        $post = $this->publishedPost();
        $this->actingAs($reporter)
            ->post(route('posts.reports.store', $post), ['reason' => 'Please verify this listing.']);
        $report = ContentReport::query()->firstOrFail();

        $this->actingAs($reporter)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(__('ui.notification_report_received', ['id' => $report->id]))
            ->assertSee(__('ui.notification_report_status_pending'))
            ->assertSee('Please verify this listing.');

        $admin = Admin::factory()->create();
        app(ReviewContentReport::class)->handle(
            $admin,
            $report,
            ContentReportStatus::Accepted,
            'The report was confirmed.',
            ContentReportAction::None,
        );

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(__('ui.notification_report_reviewed', ['id' => $report->id]))
            ->assertSee(__('ui.notification_report_status_accepted'))
            ->assertSee('The report was confirmed.');
    }

    public function test_report_notification_escapes_reported_content_and_reason(): void
    {
        $reporter = User::factory()->create();
        $post = $this->publishedPost(caption: '<script>post-xss</script>');

        $this->actingAs($reporter)
            ->post(route('posts.reports.store', $post), [
                'reason' => '<script>reason-xss</script>',
            ]);

        $this->actingAs($reporter)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;post-xss&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;reason-xss&lt;/script&gt;', false)
            ->assertDontSee('<script>post-xss</script>', false)
            ->assertDontSee('<script>reason-xss</script>', false);
    }

    public function test_successful_report_submission_is_confirmed_on_the_home_page(): void
    {
        $post = $this->publishedPost();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('posts.reports.store', $post), ['reason' => 'Please review this.']);

        $response->assertRedirect(route('home'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('ui.report_submitted'));
    }

    private function publishedPost(?User $owner = null, string $caption = 'A published post'): Post
    {
        return Post::factory()->for($owner ?? User::factory())->create([
            'caption' => $caption,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);
    }
}
