<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\AuditLog;
use App\Models\DelaySetting;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    /**
     * Generate a unique shipment tracking number (e.g. CTG-2026-00001).
     */
    public function generateShipmentNumber(): string
    {
        $year = date('Y');
        $prefix = "CTG-{$year}-";

        do {
            $randomNumber = str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $shipmentNumber = $prefix . $randomNumber;
        } while (Shipment::withTrashed()->where('shipment_number', $shipmentNumber)->exists());

        return $shipmentNumber;
    }

    /**
     * Create a new shipment with cargo items, initial tracking event, and audit log.
     *
     * @param array $data
     * @param User $creator
     * @return Shipment
     */
    public function createShipment(array $data, User $creator): Shipment
    {
        return DB::transaction(function () use ($data, $creator) {
            $shipmentNumber = $this->generateShipmentNumber();

            // Default to active delay setting if not specified
            $delaySettingId = $data['delay_setting_id'] ?? DelaySetting::where('is_active', true)->value('id');

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'delay_setting_id' => $delaySettingId,
                'cargo_type' => $data['cargo_type'],
                'total_weight' => $data['total_weight'],
                'total_volume' => $data['total_volume'],
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'estimated_arrival' => $data['estimated_arrival'] ?? $data['expected_arrival'],
                'current_status' => ShipmentStatus::CREATED,
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
            ]);

            // Create shipment items
            if (! empty($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    $shipment->items()->create([
                        'item_name' => $itemData['item_name'],
                        'quantity' => $itemData['quantity'],
                        'weight' => $itemData['weight'],
                        'volume' => $itemData['volume'] ?? null,
                        'sku' => $itemData['sku'] ?? null,
                        'hs_code' => $itemData['hs_code'] ?? null,
                    ]);
                }
            }

            // Create initial append-only tracking event
            $origin = $shipment->origin;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $shipment->origin_id,
                'event_type' => 'CREATED',
                'status' => ShipmentStatus::CREATED->value,
                'location_name' => $origin ? $origin->name : 'Origin Facility',
                'latitude' => $origin ? $origin->latitude : null,
                'longitude' => $origin ? $origin->longitude : null,
                'event_time' => now(),
                'description' => 'Shipment created and registered in the CargoTrace system.',
                'is_exception' => false,
                'created_by' => $creator->id,
            ]);

            // Record audit log
            AuditLog::create([
                'user_id' => $creator->id,
                'action' => 'CREATE',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'old_values' => null,
                'new_values' => $shipment->toArray(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Update shipment details and record audit log.
     *
     * @param Shipment $shipment
     * @param array $data
     * @param User $actor
     * @return Shipment
     */
    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->only([
                'carrier_id', 'cargo_type', 'total_weight', 'total_volume',
                'expected_departure', 'expected_arrival', 'estimated_arrival', 'delay_setting_id'
            ]);

            $shipment->update($data);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'UPDATE',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'old_values' => $oldValues,
                'new_values' => $shipment->getChanges(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Soft delete shipment and record audit log.
     *
     * @param Shipment $shipment
     * @param User $actor
     * @return bool
     */
    public function deleteShipment(Shipment $shipment, User $actor): bool
    {
        return DB::transaction(function () use ($shipment, $actor) {
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'DELETE',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'old_values' => $shipment->toArray(),
                'new_values' => null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return (bool) $shipment->delete();
        });
    }

    /**
     * Get paginated shipments list scoped by user role and filters.
     *
     * @param User $user
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getShipmentsForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent']);

        // Enforce role isolation: Customer sees ONLY their shipments
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Search by shipment number
        if (! empty($filters['search'])) {
            $query->where('shipment_number', 'like', '%' . trim($filters['search']) . '%');
        }

        // Filter by status
        if (! empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        // Filter by carrier
        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        // Filter by origin location
        if (! empty($filters['origin_id'])) {
            $query->where('origin_id', $filters['origin_id']);
        }

        // Filter by destination location
        if (! empty($filters['destination_id'])) {
            $query->where('destination_id', $filters['destination_id']);
        }

        // Filter by delayed status
        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', (bool) $filters['is_delayed']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
