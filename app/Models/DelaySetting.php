<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DelaySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_name',
        'delay_threshold_hours',
        'low_max_hours',
        'medium_max_hours',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'delay_threshold_hours' => 'integer',
            'low_max_hours' => 'decimal:2',
            'medium_max_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Shipments referencing this delay setting.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'delay_setting_id');
    }

    /**
     * Alias for low_threshold_hours compatibility with ERD.
     */
    protected function lowThresholdHours(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->low_max_hours,
            set: fn ($value) => ['low_max_hours' => $value],
        );
    }

    /**
     * Alias for medium_threshold_hours compatibility with ERD.
     */
    protected function mediumThresholdHours(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->medium_max_hours,
            set: fn ($value) => ['medium_max_hours' => $value],
        );
    }
}

