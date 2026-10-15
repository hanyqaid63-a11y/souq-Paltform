<?php

namespace App\Actions;

use App\Enums\ContentReportAction;
use App\Enums\ContentReportStatus;
use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ContentReportNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReviewContentReport
{
    public function __construct(
        private BlockUser $blockUser,
        private ModerateComment $moderateComment,
        private ReviewPost $reviewPost,
    ) {}

    public function handle(
        Admin $admin,
        ContentReport $report,
        ContentReportStatus $decision,
        string $note,
        ContentReportAction $moderationAction = ContentReportAction::None,
        bool $issueStrike = true,
        ?string $blockReason = null,
    ): ContentReport {
        if ($decision === ContentReportStatus::Pending) {
            throw ValidationException::withMessages([
                'decision' => 'Select an accepted or rejected decision.',
            ]);
        }

        if ($decision === ContentReportStatus::Rejected && $moderationAction !== ContentReportAction::None) {
            throw ValidationException::withMessages([
                'moderation_action' => 'A rejected report cannot apply a moderation action.',
            ]);
        }

        $note = Validator::make(
            ['review_note' => trim($note)],
            ['review_note' => ['required', 'string', 'max:2000']],
        )->validate()['review_note'];

        return DB::transaction(function () use (
            $admin,
            $report,
            $decision,
            $note,
            $moderationAction,
            $issueStrike,
            $blockReason,
        ): ContentReport {
            $lockedReport = ContentReport::query()
                ->lockForUpdate()
                ->findOrFail($report->getKey());

            abort_unless($lockedReport->status === ContentReportStatus::Pending, 409);

            $lockedReport->load(['reportable', 'reportedUser']);

            if (in_array($moderationAction, [
                ContentReportAction::RemoveContent,
                ContentReportAction::RemoveContentAndBlockAccount,
            ], true)) {
                $this->removeReportedContent($admin, $lockedReport, $note, $issueStrike);
            }

            if (in_array($moderationAction, [
                ContentReportAction::BlockAccount,
                ContentReportAction::RemoveContentAndBlockAccount,
            ], true)) {
                $reportedUser = $lockedReport->reportedUser;

                if (! $reportedUser instanceof User) {
                    throw ValidationException::withMessages([
                        'moderation_action' => 'The reported account is no longer available.',
                    ]);
                }

                $this->blockUser->handle($admin, $reportedUser, (string) $blockReason);
            }

            $lockedReport->status = $decision;
            $lockedReport->reviewed_by = $admin->getKey();
            $lockedReport->reviewed_at = now();
            $lockedReport->review_note = $note;
            $lockedReport->moderation_action = $moderationAction->value;
            $lockedReport->save();
            $lockedReport->reporter?->notify(new ContentReportNotification($lockedReport, reviewed: true));

            return $lockedReport;
        });
    }

    private function removeReportedContent(
        Admin $admin,
        ContentReport $report,
        string $reason,
        bool $issueStrike,
    ): void {
        if ($report->reportable instanceof Comment) {
            $this->moderateComment->remove($admin, $report->reportable, $reason, $issueStrike);

            return;
        }

        if ($report->reportable instanceof Post) {
            $this->reviewPost->handle($admin, $report->reportable, PostStatus::Removed, $reason);

            return;
        }

        throw ValidationException::withMessages([
            'moderation_action' => 'The reported content is no longer available.',
        ]);
    }
}
