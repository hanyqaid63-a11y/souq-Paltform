<?php

namespace App\Enums;

enum ContentReportAction: string
{
    case None = 'none';
    case RemoveContent = 'remove_content';
    case BlockAccount = 'block_account';
    case RemoveContentAndBlockAccount = 'remove_content_and_block_account';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No additional action',
            self::RemoveContent => 'Remove reported content',
            self::BlockAccount => 'Block content owner',
            self::RemoveContentAndBlockAccount => 'Remove content and block owner',
        };
    }

    public function notificationLabel(): string
    {
        return match ($this) {
            self::None => __('ui.report_action_none'),
            self::RemoveContent => __('ui.report_action_remove_content'),
            self::BlockAccount => __('ui.report_action_block_account'),
            self::RemoveContentAndBlockAccount => __('ui.report_action_remove_and_block'),
        };
    }
}
