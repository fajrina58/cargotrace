<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Class DashboardService
 *
 * Tanggung Jawab Arsitektur (Slide 10):
 * 1. Menghitung seluruh metrik operasional secara dinamis dari database (bukan angka statis).
 * 2. Menerapkan isolasi role: Customer hanya melihat statistik kargo miliknya,
 *    sedangkan Operator & Admin melihat KPI logistik global.
 * 3. Menghitung rate kritis: on-time delivery rate, delay rate, exception rate, dan average delay duration.
 * 4. Menyediakan distribusi data status dan carrier teragregasi untuk visualisasi Chart.js.
 */
class DashboardService
{
    /**
     * Get real-time operational dashboard metrics scoped by user authorization.
     *
     * @param User $user
     * @return array
     */
    public function getMetrics(User $user): array
    {
        $shipmentQuery = Shipment::query();

        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentQuery)->count();
        $inTransit = (clone $shipmentQuery)->where('current_status', ShipmentStatus::IN_TRANSIT)->count();
        $delivered = (clone $shipmentQuery)->where('current_status', ShipmentStatus::DELIVERED)->count();
        $delayed = (clone $shipmentQuery)->where('is_delayed', true)->count();
        $booked = (clone $shipmentQuery)->where('current_status', ShipmentStatus::BOOKED)->count();
        $created = (clone $shipmentQuery)->where('current_status', ShipmentStatus::CREATED)->count();

        // Calculate On-Time Delivery Rate
        $deliveredOnTime = (clone $shipmentQuery)
            ->where('current_status', ShipmentStatus::DELIVERED)
            ->where('is_delayed', false)
            ->count();
        $onTimeDeliveryRate = $delivered > 0 ? round(($deliveredOnTime / $delivered) * 100, 1) : 100.0;

        // Calculate Delay Rate & Average Delay Duration
        $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0.0;
        $avgDelayMinutes = (clone $shipmentQuery)->where('is_delayed', true)->avg('delay_duration_minutes') ?? 0;
        $avgDelayHours = round($avgDelayMinutes / 60, 1);

        // Exceptions Query Scoped
        $exceptionQuery = ShipmentException::query();
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        $totalExceptions = (clone $exceptionQuery)->count();
        $openExceptions = (clone $exceptionQuery)->where('status', '!=', ExceptionStatus::RESOLVED)->count();
        $resolvedExceptions = (clone $exceptionQuery)->where('status', ExceptionStatus::RESOLVED)->count();

        // Exception Rate (Percentage of shipments experiencing incidents)
        $shipmentsWithExceptions = (clone $shipmentQuery)->has('exceptions')->count();
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0.0;

        // Status Distribution for Chart.js
        $statusDistribution = [
            'CREATED' => $created,
            'BOOKED' => $booked,
            'PICKED_UP' => (clone $shipmentQuery)->where('current_status', ShipmentStatus::PICKED_UP)->count(),
            'IN_TRANSIT' => $inTransit,
            'DELIVERED' => $delivered,
        ];

        // Carrier Distribution for Chart.js
        $carrierDistribution = [];
        $carriers = Carrier::withCount(['shipments' => function ($q) use ($user) {
            if ($user->isCustomer()) {
                $q->where('customer_id', $user->id);
            }
        }])->get();

        foreach ($carriers as $carrier) {
            if ($carrier->shipments_count > 0 || ! $user->isCustomer()) {
                $carrierDistribution[$carrier->name] = $carrier->shipments_count;
            }
        }

        // Recent Shipments
        $recentShipments = (clone $shipmentQuery)
            ->with(['customer:id,name,email', 'carrier:id,name,code', 'origin:id,name,city', 'destination:id,name,city'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Recent Exceptions
        $recentExceptions = (clone $exceptionQuery)
            ->with(['shipment:id,shipment_number,customer_id'])
            ->orderBy('detected_at', 'desc')
            ->limit(5)
            ->get();

        return [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
            'total_exceptions' => $totalExceptions,
            'resolved_exceptions' => $resolvedExceptions,
            'on_time_delivery_rate' => $onTimeDeliveryRate,
            'delay_rate' => $delayRate,
            'exception_rate' => $exceptionRate,
            'avg_delay_hours' => $avgDelayHours,
            'status_distribution' => $statusDistribution,
            'carrier_distribution' => $carrierDistribution,
            'recent_shipments' => $recentShipments,
            'recent_exceptions' => $recentExceptions,
            'generated_at' => now()->toISOString(),
        ];
    }
}
