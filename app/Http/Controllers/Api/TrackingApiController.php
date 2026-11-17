<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TrackingApiController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Get chronological tracking timeline for a shipment (Slide 07 & Slide 12).
     * Enforces customer isolation: customer can only view tracking of their own shipment.
     */
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('viewTracking', $shipment);

        $timeline = $this->trackingService->getTimeline($shipment);
        $currentLocation = $this->trackingService->getLatestLocation($shipment);

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status->value,
                'current_location' => $currentLocation ? [
                    'location_name' => $currentLocation->location_name,
                    'latitude' => $currentLocation->latitude,
                    'longitude' => $currentLocation->longitude,
                    'last_updated' => $currentLocation->event_time?->toISOString(),
                ] : null,
                'total_events' => $timeline->count(),
                'events' => $timeline,
            ],
        ], 200);
    }

    /**
     * Append a new tracking checkpoint event (Slide 07 & Slide 12).
     * Authorized for Operators and Admins only. Tracking events are strictly append-only.
     */
    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->recordEvent(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Tracking checkpoint recorded successfully.',
            'data' => $event,
        ], 201);
    }
}
