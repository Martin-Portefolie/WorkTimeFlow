<?php

namespace App\Enum;

enum TodoStatus: string
{
    case BACKLOG = 'backlog';
    case PREPARING = 'preparing';
    case PENDING = 'pending';
    case IN_PROGRESS = 'in progress';
    case REVIEW = 'review';
    case REVIEWING = 'reviewing';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';

    public const ACTIVE = [self::PREPARING, self::IN_PROGRESS, self::REVIEWING];

    public function isActive(): bool
    {
        return in_array($this, self::ACTIVE, true);
    }

    public static function getStatusOptions(): array
    {
        return self::cases();
    }

    // Get human-readable labels
    public function getLabel(): string
    {
        return match ($this) {
            self::BACKLOG => 'Backlog',
            self::PREPARING => 'Preparing',
            self::PENDING => 'Pending',
            self::IN_PROGRESS => 'In Progress',
            self::REVIEW => 'Review',
            self::REVIEWING => 'Review in progress',
            self::PAUSED => 'Paused',
            self::COMPLETED => 'Completed',
        };
    }
}
