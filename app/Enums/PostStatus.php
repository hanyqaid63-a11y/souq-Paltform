<?php

namespace App\Enums;

enum PostStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Published => 'Published',
            self::Rejected => 'Rejected',
            self::Removed => 'Removed',
        };
    }
}
