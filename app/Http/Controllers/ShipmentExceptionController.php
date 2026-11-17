<?php

namespace App\Http\Controllers;

use App\Http\Requests\Exception\StoreShipmentExceptionRequest;
use App\Http\Requests\Exception\UpdateShipmentExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ShipmentExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Report an operational exception/incident for a shipment.
     */
    public function store(StoreShipmentExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('reportException', $shipment);

        $this->exceptionService->reportException(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Operational incident logged and customer notified.');
    }

    /**
     * Update exception status / record resolution notes.
     */
    public function update(UpdateShipmentExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        Gate::authorize('update', $exception);

        $validated = $request->validated();

        $this->exceptionService->updateExceptionStatus(
            $exception,
            $validated['status'],
            $request->user(),
            $validated
        );

        return redirect()->route('shipments.show', $exception->shipment_id)
            ->with('success', "Incident #{$exception->id} status updated to {$validated['status']}.");
    }
}
