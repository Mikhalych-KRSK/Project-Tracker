<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectStatus: string
{
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Активный',
            self::COMPLETED => 'Завершенный',
            self::ARCHIVED => 'Архивированный',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isCompleted(): bool
    {
        return $this === self::COMPLETED;
    }

    public function isArchived(): bool
    {
        return $this === self::ARCHIVED;
    }
}
