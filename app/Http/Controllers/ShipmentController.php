<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $shipments = $this->shipmentService->getShipmentsForUser($request->user(), $request->all(), 10);
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        $customers = User::where('role', UserRole::CUSTOMER)->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $delaySettings = DelaySetting::where('is_active', true)->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations', 'delaySettings'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment #{$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'delaySetting',
            'items',
            'trackingEvents.creator',
            'exceptions',
        ]);

        return view('shipments.show', compact('shipment'));
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $delaySettings = DelaySetting::where('is_active', true)->get();

        return view('shipments.edit', compact('shipment', 'carriers', 'delaySettings'));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment #{$shipment->shipment_number} updated successfully.");
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, request()->user());

        return redirect()->route('shipments.index')
            ->with('success', "Shipment #{$shipment->shipment_number} soft-deleted successfully.");
    }
}
