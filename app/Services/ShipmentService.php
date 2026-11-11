<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;

/**
 * Class ShipmentService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengelola pembuatan, pembacaan, pembaruan, dan soft delete data shipment kargo.
 * 2. Menghasilkan nomor pelacakan unik terstandarisasi (contoh: CTG-YYYYMMDD-XXXX).
 * 3. Menegakkan aturan transisi status siklus hidup kargo (Shipment Lifecycle State Machine):
 *    CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED.
 * 4. Mencegah status terminal DELIVERED diubah kembali ke status sebelumnya tanpa prosedur khusus.
 * 5. Mengorkestrasi database transaction (DB::transaction) saat status berubah,
 *    memicu pencatatan tracking_events otomatis dan pencatatan audit_logs.
 * 6. Mengisolasi scoping kueri customer sehingga customer hanya dapat mengakses kargo miliknya.
 *
 * @package App\Services
 */
class ShipmentService
{
    /**
     * Create a new shipment along with cargo items.
     *
     * @param array $data
     * @param User $creator
     * @return Shipment
     */
    public function createShipment(array $data, User $creator): Shipment
    {
        // TODO: Implementasi logika bisnis pada milestone P9
        return new Shipment();
    }

    /**
     * Transition shipment status following strict business rules.
     *
     * @param Shipment $shipment
     * @param ShipmentStatus $newStatus
     * @param User $actor
     * @param array $metadata
     * @return Shipment
     */
    public function transitionStatus(Shipment $shipment, ShipmentStatus $newStatus, User $actor, array $metadata = []): Shipment
    {
        // TODO: Implementasi validasi transisi status pada milestone P10
        return $shipment;
    }
}

