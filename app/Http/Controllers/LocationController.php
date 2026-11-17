<?php

namespace App\Http\Controllers;

use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Location::class);

        $locations = Location::orderBy('name')->paginate(10);
        return view('locations.index', compact('locations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Location::class);

        return view('locations.create');
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Location::class);

        $location = Location::create($request->validated());

        return redirect()->route('locations.index')
            ->with('success', "Location '{$location->name}' added successfully.");
    }

    public function show(Location $location): View
    {
        Gate::authorize('view', $location);

        return view('locations.show', compact('location'));
    }

    public function edit(Location $location): View
    {
        Gate::authorize('update', $location);

        return view('locations.edit', compact('location'));
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        Gate::authorize('update', $location);

        $location->update($request->validated());

        return redirect()->route('locations.index')
            ->with('success', "Location '{$location->name}' updated successfully.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        $location->delete();

        return redirect()->route('locations.index')
            ->with('success', "Location '{$location->name}' removed successfully.");
    }
}
