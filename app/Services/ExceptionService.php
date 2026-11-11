<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

/**
 * Class ExceptionService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengelola penanganan gangguan/anomali operasional kargo (Shipment Exceptions).
 * 2. Memvalidasi 6 jenis exception wajib:
 *    CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE.
 * 3. Menegakkan siklus hidup exception: OPEN -> INVESTIGATING -> RESOLVED.
 * 4. Menyimpan stempel waktu deteksi awal (detected_at) dan waktu penyelesaian resmi (resolved_at).
 * 5. Menghubungkan exception dengan tracking event pemicu (jika ada).
 * 6. Mencatat operator penanggung jawab resolusi (resolved_by) dan catatan mitigasi (resolution_notes).
 * 7. Memicu notifikasi prioritas tinggi kepada customer terkait kendala muatan mereka.
 *
 * @package App\Services
 */
class ExceptionService
{
    /**
     * Report a new operational exception for a shipment.
     *
     * @param Shipment $shipment
     * @param ExceptionType $type
     * @param array $details
     * @param User $reporter
     * @return ShipmentException
     */
    public function reportException(Shipment $shipment, ExceptionType $type, array $details, User $reporter): ShipmentException
    {
        // TODO: Implementasi pelaporan exception pada milestone P11
        return new ShipmentException();
    }

    /**
     * Resolve an open exception with resolution notes.
     *
     * @param ShipmentException $exception
     * @param string $resolutionNotes
     * @param User $resolver
     * @return ShipmentException
     */
    public function resolveException(ShipmentException $exception, string $resolutionNotes, User $resolver): ShipmentException
    {
        // TODO: Implementasi penyelesaian exception pada milestone P11
        return $exception;
    }
}

