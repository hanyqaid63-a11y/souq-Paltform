<?php

namespace App\Actions;

use App\Enums\CommentStatus;
use App\Enums\ContentReportStatus;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ContentReportNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateContentReport
{
    public function handle(User $reporter, Post|Comment $reportable, string $reason): ContentReport
    {
        return DB::transaction(function () use ($reporter, $reportable, $reason): ContentReport {
            if ($reportable instanceof Post) {
                $target = Post::query()->with('user')->lockForUpdate()->findOrFail($reportable->getKey());
                abort_unless($target->status === PostStatus::Published && $target->published_at !== null, 404);
                $reportedContent = $target->caption;
            } else {
                $target = Comment::query()
                    ->with(['post', 'user'])
                    ->visibleInThread()
                    ->lockForUpdate()
                    ->findOrFail($reportable->getKey());
                Gate::forUser($reporter)->authorize('report', $target);
                abort_unless(
                    $target->status === CommentStatus::Visible
                        && $target->post?->status === PostStatus::Published
                        && $target->post->published_at !== null,
                    404,
                );
                $reportedContent = $target->body;
            }

            $pendingReport = ContentReport::query()
                ->where('reporter_id', $reporter->getKey())
                ->where('reportable_type', $target::class)
                ->where('reportable_id', $target->getKey())
                ->where('status', ContentReportStatus::Pending->value)
                ->first();

            if ($pendingReport instanceof ContentReport) {
                return $pendingReport;
            }

            $report = new ContentReport;
            $report->reporter_id = $reporter->getKey();
            $report->reported_user_id = $target->user?->getKey();
            $report->reported_user_name = $target->user?->name;
            $report->reportable_type = $target::class;
            $report->reportable_id = $target->getKey();
            $report->reported_content = $reportedContent;
            $report->reason = $reason;
            $report->status = ContentReportStatus::Pending;
            $report->save();
            $reporter->notify(new ContentReportNotification($report));

            return $report;
        });
    }
}
