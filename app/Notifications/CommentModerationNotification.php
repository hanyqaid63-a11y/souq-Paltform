<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CommentModerationNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $kind,
        public ?string $excerpt = null,
        public ?string $reason = null,
        public ?int $strikeNumber = null,
        public ?int $strikeLimit = null,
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
            'kind' => $this->kind,
            'comment_excerpt' => $this->excerpt,
            'reason' => $this->reason,
            'strike_number' => $this->strikeNumber,
            'strike_limit' => $this->strikeLimit,
            'message' => match ($this->kind) {
                'comment_removed_without_strike' => __('ui.notification_comment_removed_no_strike'),
                'strike_revoked' => __('ui.notification_strike_revoked'),
                default => __('ui.notification_generic'),
            },
        ];
    }
}
