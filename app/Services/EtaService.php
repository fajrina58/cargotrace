<?php

namespace App\Services;

use App\Models\Shipment;

/**
 * Class EtaService
 *
 * Tanggung Jawab Arsitektur:
 * 1. Mengimplementasikan kalkulasi keterlambatan deterministik dan transparan (bukan prediksi AI semu).
 * 2. Membandingkan estimated arrival (ETA) dinamis terhadap expected arrival (rencana awal).
 * 3. Menghitung durasi keterlambatan dalam menit/jam jika ETA > expected arrival.
 * 4. Membaca konfigurasi ambang batas (threshold) dari delay_settings berdasarkan kelompok pengujian
 *    (Group A: 12 jam, Group B: 18 jam, Group C: 24 jam).
 * 5. Mengklasifikasikan tingkat keparahan keterlambatan:
 *    - NONE: ETA <= expected arrival.
 *    - LOW: 0 - 6 jam keterlambatan (low_max_hours).
 *    - MEDIUM: > 6 - 24 jam keterlambatan (medium_max_hours).
 *    - HIGH: > 24 jam keterlambatan atau melampaui delay_threshold_hours kelompok.
 * 6. Menyusun string naratif delay_reason yang mencantumkan perbandingan nilai waktu acuan.
 *
 * @package App\Services
 */
class EtaService
{
    /**
     * Calculate and update delay status for a shipment deterministically.
     *
     * @param Shipment $shipment
     * @param \DateTimeInterface|null $newEta
     * @return array
     */
    public function evaluateDelay(Shipment $shipment, ?\DateTimeInterface $newEta = null): array
    {
        // TODO: Implementasi evaluasi aturan deterministik pada milestone P11
        return [
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => null,
        ];
    }
}

