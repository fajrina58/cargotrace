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
     * Strict sequential pipeline: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::CREATED => $next === self::BOOKED,
            self::BOOKED => $next === self::PICKED_UP,
            self::PICKED_UP => $next === self::IN_TRANSIT,
            self::IN_TRANSIT => $next === self::DELIVERED,
            self::DELIVERED => false, // Terminal status: cannot transition
        };
    }

    /**
     * Get the next allowed status in the lifecycle pipeline, or null if terminal.
     */
    public function nextStatus(): ?self
    {
        return match ($this) {
            self::CREATED => self::BOOKED,
            self::BOOKED => self::PICKED_UP,
            self::PICKED_UP => self::IN_TRANSIT,
            self::IN_TRANSIT => self::DELIVERED,
            self::DELIVERED => null,
        };
    }

    /**
     * Whether this status is a terminal state.
     */
    public function isTerminal(): bool
    {
        return $this === self::DELIVERED;
    }

    /**
     * Human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'Created',
            self::BOOKED => 'Booked',
            self::PICKED_UP => 'Picked Up',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERED => 'Delivered',
        };
    }

    /**
     * Lifecycle sequential step number (1 to 5).
     */
    public function stepNumber(): int
    {
        return match ($this) {
            self::CREATED => 1,
            self::BOOKED => 2,
            self::PICKED_UP => 3,
            self::IN_TRANSIT => 4,
            self::DELIVERED => 5,
        };
    }

    /**
     * Tailwind badge styling classes for UI components.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::CREATED => 'bg-gray-100 text-gray-800 border-gray-200',
            self::BOOKED => 'bg-purple-100 text-purple-800 border-purple-200',
            self::PICKED_UP => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::IN_TRANSIT => 'bg-blue-100 text-blue-800 border-blue-200',
            self::DELIVERED => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }
}


