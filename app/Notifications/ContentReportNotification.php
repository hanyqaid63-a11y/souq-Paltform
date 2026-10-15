<?php

namespace App\Notifications;

use App\Enums\ContentReportAction;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentReportNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ContentReport $report,
        public bool $reviewed = false,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => $this->reviewed ? 'content_report_reviewed' : 'content_report_submitted',
            'report_id' => $this->report->getKey(),
            'target_type' => match ($this->report->reportable_type) {
                Post::class => 'post',
                Comment::class => 'comment',
                default => 'content',
            },
            'reported_content' => $this->report->reported_content,
            'reason' => $this->report->reason,
            'status' => $this->report->status->value,
            'review_note' => $this->report->review_note,
            'moderation_action' => $this->report->moderation_action,
            'moderation_action_label' => ContentReportAction::tryFrom($this->report->moderation_action ?? '')?->notificationLabel(),
            'message' => $this->reviewed
                ? __('ui.notification_report_reviewed', ['id' => $this->report->getKey()])
                : __('ui.notification_report_received', ['id' => $this->report->getKey()]),
        ];
    }
}
