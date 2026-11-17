<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="font-bold text-2xl font-mono text-gray-900 leading-tight">
                    {{ $shipment->shipment_number }}
                </h2>
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                    @if($shipment->current_status->value === 'DELIVERED') bg-green-100 text-green-800
                    @elseif($shipment->current_status->value === 'IN_TRANSIT') bg-blue-100 text-blue-800
                    @elseif($shipment->current_status->value === 'PICKED_UP') bg-indigo-100 text-indigo-800
                    @elseif($shipment->current_status->value === 'BOOKED') bg-purple-100 text-purple-800
                    @else bg-gray-100 text-gray-800 @endif">
                    {{ $shipment->current_status->value }}
                </span>
                @if ($shipment->is_delayed)
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                        Delayed (Severity: {{ $shipment->delay_severity->value }})
                    </span>
                @else
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-50 text-emerald-700">
                        On Schedule
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @can('update', $shipment)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                        Edit Shipment
                    </a>
                @endcan
                <a href="{{ route('shipments.index') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    &larr; Back to List
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-green-50 border-l-4 border-green-400 text-green-700 text-sm rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Delay Notice Banner (Deterministic Rule Output) -->
            @if ($shipment->is_delayed)
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-md">
                    <div class="flex">
                        <div class="flex-shrink-0 text-red-500 font-bold">&#9888;</div>
                        <div class="ml-3">
                            <h3 class="text-sm font-semibold text-red-800">Delay Warning Detected</h3>
                            <p class="text-xs text-red-700 mt-1">
                                Duration: <strong>{{ round($shipment->delay_duration_minutes / 60, 1) }} hours</strong> &bull;
                                Severity: <strong>{{ $shipment->delay_severity->value }}</strong> &bull;
                                Rule Reference: <strong>{{ $shipment->delaySetting?->group_name ?? 'Default Rule' }}</strong>
                            </p>
                            @if ($shipment->delay_reason)
                                <p class="text-xs text-red-600 mt-1 italic">{{ $shipment->delay_reason }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Shipment Overview Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Card 1: Route & Carrier -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-4">Route & Logistics</h3>
                    <div class="space-y-4">
                        <div>
                            <div class="text-xs text-gray-400">Carrier</div>
                            <div class="text-sm font-bold text-gray-900">{{ $shipment->carrier->name ?? '-' }} ({{ $shipment->carrier->code ?? '' }})</div>
                            <div class="text-xs text-indigo-600">{{ str_replace('_', ' ', $shipment->carrier->service_type ?? '') }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-400">Origin Facility</div>
                            <div class="text-sm font-semibold text-gray-900">{{ $shipment->origin->name ?? '-' }}</div>
                            <div class="text-xs text-gray-500">{{ $shipment->origin->city ?? '' }}, {{ $shipment->origin->country ?? '' }} ({{ $shipment->origin->code ?? '' }})</div>
                            <div class="text-xs font-mono text-gray-400 mt-0.5">{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-400">Destination Facility</div>
                            <div class="text-sm font-semibold text-gray-900">{{ $shipment->destination->name ?? '-' }}</div>
                            <div class="text-xs text-gray-500">{{ $shipment->destination->city ?? '' }}, {{ $shipment->destination->country ?? '' }} ({{ $shipment->destination->code ?? '' }})</div>
                            <div class="text-xs font-mono text-gray-400 mt-0.5">{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}</div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Cargo Specifications -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-4">Cargo Specifications</h3>
                    <div class="space-y-4">
                        <div>
                            <div class="text-xs text-gray-400">Commodity Type</div>
                            <div class="text-sm font-bold text-gray-900">{{ $shipment->cargo_type }}</div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="text-xs text-gray-400">Total Weight</div>
                                <div class="text-lg font-bold text-gray-800">{{ number_format($shipment->total_weight, 2) }} <span class="text-xs font-normal text-gray-500">KG</span></div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-400">Total Volume</div>
                                <div class="text-lg font-bold text-gray-800">{{ number_format($shipment->total_volume, 2) }} <span class="text-xs font-normal text-gray-500">CBM</span></div>
                            </div>
                        </div>

                        @if (! Auth::user()->isCustomer())
                            <div>
                                <div class="text-xs text-gray-400">Registered Customer (Consignee)</div>
                                <div class="text-sm font-semibold text-gray-900">{{ $shipment->customer->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $shipment->customer->email ?? '' }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Card 3: Schedules & Times -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-4">Milestone Schedules</h3>
                    <div class="space-y-4">
                        <div>
                            <div class="text-xs text-gray-400">Expected Departure</div>
                            <div class="text-sm font-semibold text-gray-900">{{ $shipment->expected_departure?->format('d M Y, H:i') }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-400">Expected Arrival (Baseline)</div>
                            <div class="text-sm font-semibold text-gray-900">{{ $shipment->expected_arrival?->format('d M Y, H:i') }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-400">Estimated Arrival (Current ETA)</div>
                            <div class="text-sm font-bold text-indigo-600">{{ $shipment->estimated_arrival?->format('d M Y, H:i') ?? '-' }}</div>
                        </div>

                        <div class="pt-2 border-t text-xs text-gray-400">
                            Registered on: {{ $shipment->created_at->format('d M Y, H:i') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manifest Cargo Items Table -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Cargo Items Manifest ({{ $shipment->items->count() }} items)</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Item Description</th>
                                <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                                <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">HS Code</th>
                                <th class="px-4 py-2.5 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-4 py-2.5 text-right text-xs font-medium text-gray-500 uppercase">Weight (kg)</th>
                                <th class="px-4 py-2.5 text-right text-xs font-medium text-gray-500 uppercase">Volume (cbm)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($shipment->items as $index => $item)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs text-gray-400">{{ $index + 1 }}</td>
                                    <td class="px-4 py-2.5 text-sm font-semibold text-gray-900">{{ $item->item_name }}</td>
                                    <td class="px-4 py-2.5 text-xs font-mono text-gray-600">{{ $item->sku ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-xs font-mono text-gray-600">{{ $item->hs_code ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-sm font-medium text-right text-gray-900">{{ number_format($item->quantity) }}</td>
                                    <td class="px-4 py-2.5 text-sm text-right text-gray-700">{{ number_format($item->weight, 2) }}</td>
                                    <td class="px-4 py-2.5 text-sm text-right text-gray-700">{{ $item->volume ? number_format($item->volume, 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">No items registered for this shipment.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Append-Only Tracking Events Timeline -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-900">Tracking Event Stream (Append-Only)</h3>
                    <span class="text-xs text-gray-400">Total Checkpoints: {{ $shipment->trackingEvents->count() }}</span>
                </div>

                <div class="space-y-4">
                    @forelse ($shipment->trackingEvents as $event)
                        <div class="flex items-start gap-4 p-4 rounded-lg {{ $event->is_exception ? 'bg-amber-50 border border-amber-200' : 'bg-gray-50/70 border border-gray-100' }}">
                            <div class="w-2.5 h-2.5 mt-1.5 rounded-full {{ $event->is_exception ? 'bg-amber-500' : 'bg-indigo-600' }}"></div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-bold text-gray-900">{{ $event->event_type }} &bull; {{ $event->location_name }}</span>
                                    <span class="text-xs text-gray-500 font-mono">{{ $event->event_time?->format('d M Y H:i:s') }}</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">{{ $event->description }}</p>
                                @if ($event->latitude && $event->longitude)
                                    <div class="text-xs font-mono text-gray-400 mt-1">Coords: {{ $event->latitude }}, {{ $event->longitude }}</div>
                                @endif
                                <div class="text-xs text-gray-400 mt-1">Logged by: {{ $event->creator->name ?? 'System' }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-sm text-gray-500 text-center py-6">No tracking events recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
