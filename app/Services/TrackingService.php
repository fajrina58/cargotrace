<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;

/**
 * Class TrackingService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengelola pencatatan riwayat perjalanan fisik kargo yang bersifat APPEND-ONLY.
 * 2. Menjamin integritas data historis: tidak boleh ada operasi UPDATE atau DELETE pada tracking_events.
 * 3. Memvalidasi urutan kronologis kejadian (event_time) agar konsisten dengan lifecycle pengiriman.
 * 4. Menyimpan koordinat geografis presisi tinggi (DECIMAL 10,7) untuk plotting rute pada Leaflet.js.
 * 5. Menandai penanda khusus checkpoint insiden (is_exception = true) jika checkpoint memuat anomali.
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
        // TODO: Implementasi penambahan event kronologis pada milestone P10
        return new TrackingEvent();
    }

    /**
     * Retrieve chronological tracking timeline for a shipment.
     *
     * @param Shipment $shipment
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTimeline(Shipment $shipment)
    {
        // TODO: Implementasi query kronologis pada milestone P10
        return $shipment->trackingEvents()->orderBy('event_time', 'asc')->get();
    }
}

