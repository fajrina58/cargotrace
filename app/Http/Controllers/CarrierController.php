<?php

namespace App\Http\Controllers;

use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Http\Requests\Carrier\UpdateCarrierRequest;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Carrier::class);

        $carriers = Carrier::orderBy('name')->paginate(10);
        return view('carriers.index', compact('carriers'));
    }

    public function create(): View
    {
        Gate::authorize('create', Carrier::class);

        return view('carriers.create');
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        Gate::authorize('create', Carrier::class);

        $carrier = Carrier::create($request->validated());

        return redirect()->route('carriers.index')
            ->with('success', "Carrier '{$carrier->name}' created successfully.");
    }

    public function show(Carrier $carrier): View
    {
        Gate::authorize('view', $carrier);

        return view('carriers.show', compact('carrier'));
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('update', $carrier);

        return view('carriers.edit', compact('carrier'));
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        Gate::authorize('update', $carrier);

        $carrier->update($request->validated());

        return redirect()->route('carriers.index')
            ->with('success', "Carrier '{$carrier->name}' updated successfully.");
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        Gate::authorize('delete', $carrier);

        $carrier->delete();

        return redirect()->route('carriers.index')
            ->with('success', "Carrier '{$carrier->name}' removed successfully.");
    }
}
