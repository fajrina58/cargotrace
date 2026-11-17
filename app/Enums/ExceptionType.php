<?php

namespace App\Enums;

enum ExceptionType: string
{
    case CUSTOMS_HOLD = 'CUSTOMS_HOLD';
    case WEATHER_DELAY = 'WEATHER_DELAY';
    case PORT_CONGESTION = 'PORT_CONGESTION';
    case DAMAGED = 'DAMAGED';
    case MISROUTED = 'MISROUTED';
    case DOCUMENTATION_ISSUE = 'DOCUMENTATION_ISSUE';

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
     * Human-readable label for UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::CUSTOMS_HOLD => 'Customs Hold',
            self::WEATHER_DELAY => 'Weather Delay',
            self::PORT_CONGESTION => 'Port Congestion',
            self::DAMAGED => 'Cargo Damaged',
            self::MISROUTED => 'Misrouted Cargo',
            self::DOCUMENTATION_ISSUE => 'Documentation Issue',
        };
    }
}


