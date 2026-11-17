<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Models\AuditLog;
use App\Models\DelaySetting;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Class EtaService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengimplementasikan kalkulasi keterlambatan deterministik dan transparan (Slide 08 & Slide 23).
 * 2. Membandingkan estimated arrival (ETA) dinamis terhadap expected arrival (rencana awal).
 * 3. Menghitung durasi keterlambatan dalam menit dan jam jika ETA > expected arrival.
 * 4. Membaca konfigurasi ambang batas (threshold) dari delay_settings berdasarkan kelompok pengujian
 *    (Group A: 12 jam, Group B: 18 jam, Group C: 24 jam).
 * 5. Mengklasifikasikan tingkat keparahan keterlambatan:
 *    - NONE: ETA <= expected arrival.
 *    - LOW: 0 - 6 jam keterlambatan (low_max_hours).
 *    - MEDIUM: > 6 - 24 jam keterlambatan (medium_max_hours).
 *    - HIGH: > 24 jam keterlambatan atau melampaui delay_threshold_hours kelompok.
 * 6. Menyusun string naratif delay_reason yang mencantumkan perbandingan nilai waktu acuan secara transparan.
 *
 * @package App\Services
 */
class EtaService
{
    /**
     * Calculate delay metrics deterministically based on baseline vs ETA and group settings.
     *
     * @param Shipment $shipment
     * @param \DateTimeInterface|string|null $newEta
     * @return array{is_delayed: bool, delay_duration_minutes: int, delay_severity: DelaySeverity, delay_reason: string}
     */
    public function evaluateDelay(Shipment $shipment, \DateTimeInterface|string|null $newEta = null): array
    {
        $estimatedArrival = $newEta ? Carbon::parse($newEta) : ($shipment->estimated_arrival ? Carbon::parse($shipment->estimated_arrival) : null);
        $expectedArrival = $shipment->expected_arrival ? Carbon::parse($shipment->expected_arrival) : null;

        if (! $estimatedArrival || ! $expectedArrival) {
            return [
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => DelaySeverity::NONE,
                'delay_reason' => 'Schedule timestamps incomplete; delay evaluation pending.',
            ];
        }

        // On-time check: ETA meets or precedes baseline expected arrival
        if ($estimatedArrival->lessThanOrEqualTo($expectedArrival)) {
            return [
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => DelaySeverity::NONE,
                'delay_reason' => 'On schedule. Estimated arrival (' . $estimatedArrival->format('d M Y, H:i') . ') precedes or meets baseline expected arrival (' . $expectedArrival->format('d M Y, H:i') . ').',
            ];
        }

        // Delayed: compute duration in minutes and hours
        $diffMinutes = (int) $expectedArrival->diffInMinutes($estimatedArrival);
        $diffHours = round($diffMinutes / 60, 2);

        // Fetch configured delay rule setting for this shipment
        $delaySetting = $shipment->delaySetting ?: DelaySetting::where('is_active', true)->first();
        $groupName = $delaySetting ? $delaySetting->group_name : 'Default Rule';
        $thresholdHours = $delaySetting ? (float) $delaySetting->delay_threshold_hours : 12.0;
        $lowMax = $delaySetting ? (float) $delaySetting->low_max_hours : 6.0;
        $mediumMax = $delaySetting ? (float) $delaySetting->medium_max_hours : 24.0;

        // Classify severity based on deterministic brackets (Slide 08)
        if ($diffHours <= $lowMax) {
            $severity = DelaySeverity::LOW;
        } elseif ($diffHours <= $mediumMax) {
            $severity = DelaySeverity::MEDIUM;
        } else {
            $severity = DelaySeverity::HIGH;
        }

        $thresholdStatus = $diffHours >= $thresholdHours
            ? "exceeds the {$groupName} threshold of {$thresholdHours}h"
            : "within {$groupName} threshold ({$thresholdHours}h)";

        $reason = sprintf(
            'Estimated arrival (%s) is delayed by %.1f hours (%d mins) beyond baseline (%s). Severity: %s (%s).',
            $estimatedArrival->format('d M Y, H:i'),
            $diffHours,
            $diffMinutes,
            $expectedArrival->format('d M Y, H:i'),
            $severity->value,
            $thresholdStatus
        );

        return [
            'is_delayed' => true,
            'delay_duration_minutes' => $diffMinutes,
            'delay_severity' => $severity,
            'delay_reason' => $reason,
        ];
    }

    /**
     * Update shipment ETA, execute deterministic delay evaluation, and notify stakeholders.
     *
     * @param Shipment $shipment
     * @param \DateTimeInterface|string $newEta
     * @param User $actor
     * @param string|null $customReason
     * @param int|null $delaySettingId
     * @return Shipment
     */
    public function updateEta(
        Shipment $shipment,
        \DateTimeInterface|string $newEta,
        User $actor,
        ?string $customReason = null,
        ?int $delaySettingId = null
    ): Shipment {
        return DB::transaction(function () use ($shipment, $newEta, $actor, $customReason, $delaySettingId) {
            $oldEta = $shipment->estimated_arrival;
            $oldIsDelayed = $shipment->is_delayed;
            $parsedEta = Carbon::parse($newEta);

            if ($delaySettingId) {
                $shipment->delay_setting_id = $delaySettingId;
            }

            // Run deterministic calculation engine
            $eval = $this->evaluateDelay($shipment, $parsedEta);

            $shipment->estimated_arrival = $parsedEta;
            $shipment->is_delayed = $eval['is_delayed'];
            $shipment->delay_duration_minutes = $eval['delay_duration_minutes'];
            $shipment->delay_severity = $eval['delay_severity'];
            $shipment->delay_reason = $customReason
                ? ($customReason . ' | ' . $eval['delay_reason'])
                : $eval['delay_reason'];
            $shipment->save();

            // Record audit log entry
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'UPDATE_ETA',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'old_values' => [
                    'estimated_arrival' => $oldEta?->toISOString(),
                    'is_delayed' => $oldIsDelayed,
                ],
                'new_values' => [
                    'estimated_arrival' => $parsedEta->toISOString(),
                    'is_delayed' => $shipment->is_delayed,
                    'delay_duration_minutes' => $shipment->delay_duration_minutes,
                    'delay_severity' => $shipment->delay_severity->value,
                    'delay_reason' => $shipment->delay_reason,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Dispatch customer warning notification if newly or increasingly delayed
            if ($shipment->is_delayed) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'DELAY_WARNING',
                    'title' => "Delay Alert: Shipment #{$shipment->shipment_number}",
                    'message' => "Updated ETA: " . $parsedEta->format('d M Y, H:i') . ". Duration: " . round($shipment->delay_duration_minutes / 60, 1) . " hours (" . $shipment->delay_severity->value . ").",
                    'is_read' => false,
                ]);
            }

            return $shipment->fresh(['delaySetting', 'origin', 'destination', 'carrier', 'customer']);
        });
    }
}
