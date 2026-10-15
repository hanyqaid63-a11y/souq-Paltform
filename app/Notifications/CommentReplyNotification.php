<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CommentReplyNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $commenterName,
        public string $replyBody,
        public string $parentCommentBody,
        public int $postId,
        public string $postCaption,
        public string $replyCreatedAt,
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
            'kind' => 'comment_reply',
            'commenter_name' => $this->commenterName,
            'reply_body' => $this->replyBody,
            'parent_comment_body' => $this->parentCommentBody,
            'post_id' => $this->postId,
            'post_caption' => $this->postCaption,
            'reply_created_at' => $this->replyCreatedAt,
        ];
    }
}
