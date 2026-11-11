<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrackingEvent extends Model
{
    use HasFactory;

    /**
     * Disable updated_at since tracking events are append-only.
     */
    const UPDATED_AT = null;

    protected $fillable = [
        'shipment_id',
        'location_id',
        'event_type',
        'status',
        'location_name',
        'latitude',
        'longitude',
        'event_time',
        'description',
        'is_exception',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'event_time' => 'datetime',
            'is_exception' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Parent shipment.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    /**
     * Master location reference (if available).
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * User/operator who logged this event.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Exceptions triggered from this tracking event.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'tracking_event_id');
    }
}

