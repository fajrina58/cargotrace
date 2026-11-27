<?php

namespace App\Http\Controllers\Api;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\TransitionStatusRequest;
use App\Http\Requests\Shipment\UpdateEtaRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\External\WeatherService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * Get paginated shipments list scoped by user role and filters.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 15), 50);
        $shipments = $this->shipmentService->getShipmentsForUser($request->user(), $request->all(), $perPage);

        return response()->json([
            'success' => true,
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
            ],
        ], 200);
    }

    /**
     * Create a new shipment (Operator or Admin).
     */
    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    /**
     * Get shipment details (Enforces Customer owner isolation).
     */
    public function show(Request $request, Shipment $shipment): JsonResponse
    {
        $shipment->load([
            'customer:id,name,email,phone',
            'carrier:id,name,code,service_type',
            'origin:id,name,code,city,country,latitude,longitude',
            'destination:id,name,code,city,country,latitude,longitude',
            'delaySetting:id,group_name,delay_threshold_hours',
            'items',
            'trackingEvents',
            'exceptions',
        ]);

        if (! $request->user()->can('view', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: You do not have permission to view this shipment.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $shipment,
        ], 200);
    }

    /**
     * Update shipment details (Operator or Admin).
     */
    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        $updated = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    /**
     * Transition shipment status through lifecycle state machine (Slide 06).
     * Enforces transition sequence: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED.
     */
    public function transition(TransitionStatusRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('transitionStatus', $shipment);

        $validated = $request->validated();
        $targetStatus = ShipmentStatus::from($validated['status']);

        $updated = $this->shipmentService->transitionStatus(
            $shipment,
            $targetStatus,
            $request->user(),
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => "Shipment status transitioned to {$targetStatus->value} successfully.",
            'data' => $updated,
        ], 200);
    }

    /**
     * Update shipment estimated arrival (ETA) and trigger deterministic delay calculation (Slide 08).
     */
    public function updateEta(UpdateEtaRequest $request, Shipment $shipment, EtaService $etaService): JsonResponse
    {
        Gate::authorize('updateEta', $shipment);

        $validated = $request->validated();
        $updated = $etaService->updateEta(
            $shipment,
            $validated['estimated_arrival'],
            $request->user(),
            $validated['reason'] ?? null,
            $validated['delay_setting_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Shipment ETA updated and delay status evaluated successfully.',
            'data' => $updated,
        ], 200);
    }

    /**
     * Get structured map data and route coordinates for Leaflet.js (Slide 09).
     */
    public function mapData(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['origin', 'destination', 'trackingEvents']);

        $routeCoordinates = [];
        if ($shipment->origin && $shipment->origin->latitude !== null && $shipment->origin->longitude !== null) {
            $routeCoordinates[] = [(float) $shipment->origin->latitude, (float) $shipment->origin->longitude];
        }

        $checkpoints = [];
        foreach ($shipment->trackingEvents as $event) {
            if ($event->latitude !== null && $event->longitude !== null) {
                $coord = [(float) $event->latitude, (float) $event->longitude];
                $routeCoordinates[] = $coord;
                $checkpoints[] = [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'status' => $event->status,
                    'location_name' => $event->location_name,
                    'latitude' => (float) $event->latitude,
                    'longitude' => (float) $event->longitude,
                    'event_time' => $event->event_time?->toISOString(),
                    'description' => $event->description,
                    'is_exception' => (bool) $event->is_exception,
                ];
            }
        }

        if ($shipment->destination && $shipment->destination->latitude !== null && $shipment->destination->longitude !== null) {
            $routeCoordinates[] = [(float) $shipment->destination->latitude, (float) $shipment->destination->longitude];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'origin' => $shipment->origin ? [
                    'name' => $shipment->origin->name,
                    'city' => $shipment->origin->city,
                    'country' => $shipment->origin->country,
                    'latitude' => (float) $shipment->origin->latitude,
                    'longitude' => (float) $shipment->origin->longitude,
                ] : null,
                'destination' => $shipment->destination ? [
                    'name' => $shipment->destination->name,
                    'city' => $shipment->destination->city,
                    'country' => $shipment->destination->country,
                    'latitude' => (float) $shipment->destination->latitude,
                    'longitude' => (float) $shipment->destination->longitude,
                ] : null,
                'checkpoints' => $checkpoints,
                'route_coordinates' => $routeCoordinates,
                'tile_layer' => [
                    'url' => 'https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                    'subdomains' => ['mt0', 'mt1', 'mt2', 'mt3'],
                    'max_zoom' => 20,
                    'attribution' => '© Google Maps',
                ],
            ],
        ], 200);
    }

    /**
     * Get live environmental weather context for shipment locations (Slide 09).
     */
    public function weather(Request $request, Shipment $shipment, WeatherService $weatherService): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $weather = $weatherService->getWeatherForShipment($shipment);

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'weather' => $weather,
            ],
        ], 200);
    }

    /**
     * Soft delete shipment (Admin only).
     */
    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        if (! $request->user()->can('delete', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only administrators can delete shipments.',
            ], 403);
        }

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment soft-deleted successfully.',
        ], 200);
    }
}
