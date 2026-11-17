<?php

namespace App\Enums;

enum ExceptionSeverity: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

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
            self::LOW => 'bg-blue-100 text-blue-800 border-blue-200',
            self::MEDIUM => 'bg-amber-100 text-amber-800 border-amber-200',
            self::HIGH => 'bg-red-100 text-red-800 border-red-200',
        };
    }
}


