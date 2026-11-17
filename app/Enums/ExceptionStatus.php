<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    /**
     * Get all enum string values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Tailwind CSS badge styling classes.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::OPEN => 'bg-red-100 text-red-800 border-red-200',
            self::INVESTIGATING => 'bg-amber-100 text-amber-800 border-amber-200',
            self::RESOLVED => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }

    /**
     * Check if status can transition to target status.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::OPEN => in_array($next, [self::INVESTIGATING, self::RESOLVED], true),
            self::INVESTIGATING => $next === self::RESOLVED,
            self::RESOLVED => false, // Terminal
        };
    }
}


