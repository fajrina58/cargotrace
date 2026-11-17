<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\AuditLog;
use App\Models\DelaySetting;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
     * Transition shipment status through validated lifecycle state machine.
     * Rule: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (Slide 06)
     *
     * @param Shipment $shipment
     * @param ShipmentStatus|string $targetStatus
     * @param User $actor
     * @param array $eventData
     * @return Shipment
     * @throws ValidationException
     */
    public function transitionStatus(Shipment $shipment, ShipmentStatus|string $targetStatus, User $actor, array $eventData = []): Shipment
    {
        if (is_string($targetStatus)) {
            $enumStatus = ShipmentStatus::tryFrom($targetStatus);
            if (! $enumStatus) {
                throw ValidationException::withMessages([
                    'status' => "The status '{$targetStatus}' is not a valid shipment status.",
                ]);
            }
            $targetStatus = $enumStatus;
        }

        // Terminal status check: DELIVERED cannot transition further
        if ($shipment->current_status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => "Shipment #{$shipment->shipment_number} has reached terminal status '{$shipment->current_status->value}' and cannot transition further.",
            ]);
        }

        // State machine transition validation
        if (! $shipment->current_status->canTransitionTo($targetStatus)) {
            throw ValidationException::withMessages([
                'status' => "Invalid status transition from '{$shipment->current_status->value}' to '{$targetStatus->value}'. Valid sequence is: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $targetStatus, $actor, $eventData) {
            $oldStatus = $shipment->current_status;

            // Update operational departure timestamp on PICKED_UP / IN_TRANSIT
            if (in_array($targetStatus, [ShipmentStatus::PICKED_UP, ShipmentStatus::IN_TRANSIT], true) && ! $shipment->actual_departure) {
                $shipment->actual_departure = ! empty($eventData['event_time']) ? $eventData['event_time'] : now();
            }

            // Update operational arrival timestamp on DELIVERED
            if ($targetStatus === ShipmentStatus::DELIVERED && ! $shipment->actual_arrival) {
                $shipment->actual_arrival = ! empty($eventData['event_time']) ? $eventData['event_time'] : now();
            }

            $shipment->current_status = $targetStatus;
            $shipment->save();

            // Default location resolution based on milestone status
            $locationId = $eventData['location_id'] ?? null;
            $locationName = $eventData['location_name'] ?? null;
            $latitude = $eventData['latitude'] ?? null;
            $longitude = $eventData['longitude'] ?? null;

            if (! $locationId && ! $locationName) {
                if ($targetStatus === ShipmentStatus::DELIVERED && $shipment->destination) {
                    $locationId = $shipment->destination_id;
                    $locationName = $shipment->destination->name;
                    $latitude = $shipment->destination->latitude;
                    $longitude = $shipment->destination->longitude;
                } elseif (($targetStatus === ShipmentStatus::PICKED_UP || $targetStatus === ShipmentStatus::BOOKED) && $shipment->origin) {
                    $locationId = $shipment->origin_id;
                    $locationName = $shipment->origin->name;
                    $latitude = $shipment->origin->latitude;
                    $longitude = $shipment->origin->longitude;
                }
            }

            // Append tracking event through TrackingService
            app(TrackingService::class)->recordEvent($shipment, [
                'location_id' => $locationId,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'event_type' => $targetStatus->value,
                'status' => $targetStatus->value,
                'event_time' => $eventData['event_time'] ?? now(),
                'description' => $eventData['description'] ?? "Shipment transitioned to {$targetStatus->value}.",
                'is_exception' => ! empty($eventData['is_exception']),
            ], $actor);

            // Record audit log for status transition
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'STATUS_TRANSITION',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'old_values' => ['current_status' => $oldStatus->value],
                'new_values' => [
                    'current_status' => $targetStatus->value,
                    'notes' => $eventData['description'] ?? null,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Dispatch customer in-app notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'STATUS_UPDATE',
                'title' => "Shipment #{$shipment->shipment_number}: {$targetStatus->value}",
                'message' => "Your shipment has progressed to {$targetStatus->value}." . (! empty($eventData['description']) ? " Notes: {$eventData['description']}" : ''),
                'is_read' => false,
            ]);

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent', 'trackingEvents']);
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

        // Search by shipment number or cargo type (Slide 10)
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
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

        // Date range filter on expected departure / arrival (Slide 10)
        if (! empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('expected_departure', '<=', $filters['date_to']);
        }

        // Server-side sorting
        $allowedSorts = ['created_at', 'expected_departure', 'expected_arrival', 'total_weight', 'total_volume'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir)->paginate($perPage);
    }
}
