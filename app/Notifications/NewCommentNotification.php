<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewCommentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $commentBody,
        public string $commenterName,
        public int $postId,
        public string $postCaption,
        public string $commentCreatedAt,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'comment_added',
            'comment_body' => $this->commentBody,
            'commenter_name' => $this->commenterName,
            'post_id' => $this->postId,
            'post_caption' => $this->postCaption,
            'comment_created_at' => $this->commentCreatedAt,
        ];
    }
}
