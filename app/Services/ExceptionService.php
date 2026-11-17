<?php

namespace App\Services;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class ExceptionService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengelola penanganan gangguan/anomali operasional kargo (Shipment Exceptions) (Slide 08 & Slide 23).
 * 2. Memvalidasi 6 jenis exception wajib:
 *    CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE.
 * 3. Menegakkan siklus hidup exception: OPEN -> INVESTIGATING -> RESOLVED.
 * 4. Menyimpan stempel waktu deteksi awal (detected_at) dan waktu penyelesaian resmi (resolved_at).
 * 5. Menghubungkan exception dengan tracking event pemicu (append-only) bertanda is_exception = true.
 * 6. Mencatat operator penanggung jawab resolusi (resolved_by) dan catatan mitigasi (resolution_notes).
 * 7. Memicu notifikasi prioritas tinggi kepada customer terkait kendala muatan mereka.
 *
 * @package App\Services
 */
class ExceptionService
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Report a new operational incident/exception for a shipment.
     *
     * @param Shipment $shipment
     * @param array $data
     * @param User $reporter
     * @return ShipmentException
     */
    public function reportException(Shipment $shipment, array $data, User $reporter): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $reporter) {
            $type = is_string($data['exception_type']) ? ExceptionType::from($data['exception_type']) : $data['exception_type'];
            $severity = is_string($data['severity']) ? ExceptionSeverity::from($data['severity']) : $data['severity'];

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'tracking_event_id' => $data['tracking_event_id'] ?? null,
                'exception_type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
                'resolved_at' => null,
                'resolved_by' => null,
                'resolution_notes' => null,
            ]);

            // Append tracking event if not explicitly provided
            if (empty($data['tracking_event_id'])) {
                $event = $this->trackingService->recordEvent($shipment, [
                    'event_type' => 'EXCEPTION_' . $type->value,
                    'status' => $shipment->current_status->value,
                    'location_name' => $data['location_name'] ?? ($shipment->latestTrackingEvent?->location_name ?? 'Transit Waypoint'),
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'event_time' => $exception->detected_at,
                    'description' => "Incident logged: [{$type->label()}] {$exception->title} - {$exception->description}",
                    'is_exception' => true,
                ], $reporter);

                $exception->tracking_event_id = $event->id;
                $exception->save();
            }

            // Record audit log
            AuditLog::create([
                'user_id' => $reporter->id,
                'action' => 'REPORT_EXCEPTION',
                'auditable_type' => ShipmentException::class,
                'auditable_id' => $exception->id,
                'old_values' => null,
                'new_values' => $exception->toArray(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Dispatch customer in-app notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'EXCEPTION_ALERT',
                'title' => "Incident Alert: Shipment #{$shipment->shipment_number}",
                'message' => "An operational incident ({$type->label()}, Severity: {$severity->value}) was reported: {$exception->title}.",
                'is_read' => false,
            ]);

            return $exception->fresh(['shipment', 'trackingEvent', 'resolver']);
        });
    }

    /**
     * Advance exception lifecycle (OPEN -> INVESTIGATING -> RESOLVED).
     *
     * @param ShipmentException $exception
     * @param ExceptionStatus|string $status
     * @param User $actor
     * @param array $data
     * @return ShipmentException
     * @throws ValidationException
     */
    public function updateExceptionStatus(
        ShipmentException $exception,
        ExceptionStatus|string $status,
        User $actor,
        array $data = []
    ): ShipmentException {
        if (is_string($status)) {
            $status = ExceptionStatus::from($status);
        }

        // Check if already resolved
        if ($exception->status === ExceptionStatus::RESOLVED) {
            throw ValidationException::withMessages([
                'status' => "Exception #{$exception->id} has already been resolved and cannot be modified.",
            ]);
        }

        // Validate state transition
        if (! $exception->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Invalid transition from {$exception->status->value} to {$status->value}.",
            ]);
        }

        if ($status === ExceptionStatus::RESOLVED && empty($data['resolution_notes'])) {
            throw ValidationException::withMessages([
                'resolution_notes' => 'Resolution notes are mandatory when marking an incident as RESOLVED.',
            ]);
        }

        return DB::transaction(function () use ($exception, $status, $actor, $data) {
            $oldStatus = $exception->status;

            $exception->status = $status;

            if ($status === ExceptionStatus::RESOLVED) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
                $exception->resolution_notes = $data['resolution_notes'];
            }

            $exception->save();

            // Record audit log
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => $status === ExceptionStatus::RESOLVED ? 'RESOLVE_EXCEPTION' : 'UPDATE_EXCEPTION_STATUS',
                'auditable_type' => ShipmentException::class,
                'auditable_id' => $exception->id,
                'old_values' => ['status' => $oldStatus->value],
                'new_values' => [
                    'status' => $status->value,
                    'resolution_notes' => $exception->resolution_notes,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Dispatch customer notification upon incident resolution
            if ($status === ExceptionStatus::RESOLVED) {
                Notification::create([
                    'user_id' => $exception->shipment->customer_id,
                    'shipment_id' => $exception->shipment_id,
                    'type' => 'EXCEPTION_RESOLVED',
                    'title' => "Incident Resolved: Shipment #{$exception->shipment->shipment_number}",
                    'message' => "Incident '{$exception->title}' has been resolved. Note: {$exception->resolution_notes}",
                    'is_read' => false,
                ]);
            }

            return $exception->fresh(['shipment', 'trackingEvent', 'resolver']);
        });
    }

    /**
     * Retrieve all exceptions for a shipment ordered by detection timestamp.
     *
     * @param Shipment $shipment
     * @return Collection
     */
    public function getExceptionsForShipment(Shipment $shipment): Collection
    {
        return $shipment->exceptions()
            ->with(['resolver:id,name,email,role', 'trackingEvent'])
            ->orderBy('detected_at', 'desc')
            ->get();
    }
}
