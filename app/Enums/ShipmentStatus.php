<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';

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
     * Check if status can transition to next status according to lifecycle rules.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::CREATED => $next === self::BOOKED,
            self::BOOKED => $next === self::PICKED_UP,
            self::PICKED_UP => $next === self::IN_TRANSIT,
            self::IN_TRANSIT => $next === self::DELIVERED,
            self::DELIVERED => false, // Terminal status: cannot transition backwards
        };
    }
}

