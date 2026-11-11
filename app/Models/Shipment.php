<?php

namespace App\Models;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'delay_setting_id',
        'cargo_type',
        'total_weight',
        'total_volume',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'actual_arrival',
        'current_status',
        'is_delayed',
        'delay_duration_minutes',
        'delay_severity',
        'delay_reason',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => ShipmentStatus::class,
            'delay_severity' => DelaySeverity::class,
            'is_delayed' => 'boolean',
            'delay_duration_minutes' => 'integer',
            'total_weight' => 'decimal:2',
            'total_volume' => 'decimal:2',
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_departure' => 'datetime',
            'actual_arrival' => 'datetime',
        ];
    }

    /**
     * Customer who owns this shipment.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Assigned carrier logistics operator.
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    /**
     * Origin dispatch location.
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    /**
     * Final destination location.
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    /**
     * Delay rule / setting group applied to this shipment.
     */
    public function delaySetting(): BelongsTo
    {
        return $this->belongsTo(DelaySetting::class, 'delay_setting_id');
    }

    /**
     * Cargo commodity items inside this shipment.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id');
    }

    /**
     * Chronological tracking checkpoints.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'shipment_id')->orderBy('event_time', 'asc');
    }

    /**
     * Latest valid tracking event (current position).
     */
    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class, 'shipment_id')->latestOfMany('event_time');
    }

    /**
     * Exceptions and incidents occurred for this shipment.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id');
    }

    /**
     * Notifications related to this shipment.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'shipment_id');
    }
}

