<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Низкий',
            self::MEDIUM => 'Средний',
            self::HIGH => 'Высокий',
        };
    }

    public function isLow(): bool
    {
        return $this === self::LOW;
    }

    public function isMedium(): bool
    {
        return $this === self::MEDIUM;
    }

    public function isHigh(): bool
    {
        return $this === self::HIGH;
    }
}
