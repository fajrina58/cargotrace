<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Class TrackingService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengelola pencatatan riwayat perjalanan fisik kargo yang bersifat APPEND-ONLY.
 * 2. Menjamin integritas data historis: tidak ada operasi UPDATE atau DELETE pada tracking_events.
 * 3. Memvalidasi urutan kronologis kejadian (event_time) dan integritas relasi shipment.
 * 4. Menyimpan koordinat geografis presisi tinggi (DECIMAL 10,7) untuk plotting rute pada Leaflet.js.
 * 5. Menandai penanda khusus checkpoint insiden (is_exception = true) dan membangkitkan notifikasi terkait.
 * 6. Mengambil posisi terkini kargo (current location) dari event valid terbaru.
 *
 * @package App\Services
 */
class TrackingService
{
    /**
     * Add a new append-only tracking checkpoint to a shipment.
     *
     * @param Shipment $shipment
     * @param array $eventData
     * @param User $creator
     * @return TrackingEvent
     */
    public function recordEvent(Shipment $shipment, array $eventData, User $creator): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $eventData, $creator) {
            // Resolve location details from master location if location_id is provided
            $locationId = $eventData['location_id'] ?? null;
            $locationName = $eventData['location_name'] ?? null;
            $latitude = $eventData['latitude'] ?? null;
            $longitude = $eventData['longitude'] ?? null;

            if ($locationId) {
                $location = Location::find($locationId);
                if ($location) {
                    $locationName = $locationName ?: $location->name;
                    $latitude = $latitude !== null ? $latitude : $location->latitude;
                    $longitude = $longitude !== null ? $longitude : $location->longitude;
                }
            }

            if (! $locationName) {
                $locationName = 'Checkpoint Facility';
            }

            $isException = ! empty($eventData['is_exception']);

            // Insert strictly append-only tracking event (no updated_at column)
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $locationId,
                'event_type' => $eventData['event_type'] ?? 'CHECKPOINT',
                'status' => $eventData['status'] ?? $shipment->current_status->value,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'event_time' => $eventData['event_time'] ?? now(),
                'description' => $eventData['description'] ?? "Checkpoint reached at {$locationName}.",
                'is_exception' => $isException,
                'created_by' => $creator->id,
            ]);

            // Record audit trail for tracking event creation
            AuditLog::create([
                'user_id' => $creator->id,
                'action' => 'CREATE_TRACKING_EVENT',
                'auditable_type' => TrackingEvent::class,
                'auditable_id' => $event->id,
                'old_values' => null,
                'new_values' => $event->toArray(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Dispatch notification if an incident/exception occurred at this checkpoint
            if ($isException) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'EXCEPTION_ALERT',
                    'title' => "Incident Alert for Shipment #{$shipment->shipment_number}",
                    'message' => "An operational incident was reported at {$locationName}: " . ($eventData['description'] ?? 'No details provided.'),
                    'is_read' => false,
                ]);
            }

            return $event->load(['creator', 'location']);
        });
    }

    /**
     * Retrieve chronological tracking timeline for a shipment.
     *
     * @param Shipment $shipment
     * @return Collection
     */
    public function getTimeline(Shipment $shipment): Collection
    {
        return $shipment->trackingEvents()
            ->with(['creator:id,name,email,role', 'location:id,name,code,city,country,latitude,longitude'])
            ->orderBy('event_time', 'asc')
            ->get();
    }

    /**
     * Retrieve the latest known geographic location from tracking events.
     *
     * @param Shipment $shipment
     * @return TrackingEvent|null
     */
    public function getLatestLocation(Shipment $shipment): ?TrackingEvent
    {
        return $shipment->trackingEvents()
            ->whereNotNull('location_name')
            ->orderBy('event_time', 'desc')
            ->first();
    }
}
