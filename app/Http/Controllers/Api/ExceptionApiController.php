<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\StoreShipmentExceptionRequest;
use App\Http\Requests\Exception\UpdateShipmentExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExceptionApiController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * List all exceptions for a shipment (Slide 08 & Slide 12).
     * Enforces customer owner isolation (403 on another customer's shipment).
     */
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('viewExceptions', $shipment);

        $exceptions = $this->exceptionService->getExceptionsForShipment($shipment);

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'total_exceptions' => $exceptions->count(),
                'open_exceptions' => $exceptions->where('status.value', '!=', 'RESOLVED')->count(),
                'exceptions' => $exceptions,
            ],
        ], 200);
    }

    /**
     * Report an operational exception for a shipment (Slide 08 & Slide 12).
     * Authorized for Operators and Admins only.
     */
    public function store(StoreShipmentExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('reportException', $shipment);

        $exception = $this->exceptionService->reportException(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Operational exception reported successfully.',
            'data' => $exception,
        ], 201);
    }

    /**
     * Update/resolve an operational exception (Slide 08 & Slide 12).
     * Authorized for Operators and Admins only.
     */
    public function update(UpdateShipmentExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        Gate::authorize('update', $exception);

        $validated = $request->validated();
        $updated = $this->exceptionService->updateExceptionStatus(
            $exception,
            $validated['status'],
            $request->user(),
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => "Exception #{$exception->id} status updated to {$updated->status->value}.",
            'data' => $updated,
        ], 200);
    }
}
