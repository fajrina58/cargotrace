<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3 flex-wrap">
                <h2 class="font-bold text-2xl font-mono text-gray-900 leading-tight">
                    {{ $shipment->shipment_number }}
                </h2>
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border {{ $shipment->current_status->badgeClasses() }}">
                    {{ $shipment->current_status->label() }}
                </span>
                @if ($shipment->is_delayed)
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 border border-red-200">
                        Delayed ({{ $shipment->delay_severity->value }})
                    </span>
                @else
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        On Schedule
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @can('update', $shipment)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 shadow-sm">
                        Edit Shipment
                    </a>
                @endcan
                <a href="{{ route('shipments.index') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 shadow-sm">
                    &larr; Back to List
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm rounded shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-800 text-sm rounded shadow-sm">
                    <div class="font-semibold mb-1">Action Error:</div>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 1. Interactive Lifecycle Stepper (Slide 06) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-6">Shipment Lifecycle Pipeline</h3>
                @php
                    $steps = [
                        ['status' => \App\Enums\ShipmentStatus::CREATED, 'num' => 1, 'name' => 'Created'],
                        ['status' => \App\Enums\ShipmentStatus::BOOKED, 'num' => 2, 'name' => 'Booked'],
                        ['status' => \App\Enums\ShipmentStatus::PICKED_UP, 'num' => 3, 'name' => 'Picked Up'],
                        ['status' => \App\Enums\ShipmentStatus::IN_TRANSIT, 'num' => 4, 'name' => 'In Transit'],
                        ['status' => \App\Enums\ShipmentStatus::DELIVERED, 'num' => 5, 'name' => 'Delivered'],
                    ];
                    $currentStepNum = $shipment->current_status->stepNumber();
                @endphp

                <div class="relative">
                    <!-- Connecting Bar -->
                    <div class="hidden sm:block absolute top-5 left-10 right-10 h-0.5 bg-gray-200 -z-0">
                        <div class="h-full bg-indigo-600 transition-all duration-500" style="width: {{ (($currentStepNum - 1) / 4) * 100 }}%"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-4 relative z-10">
                        @foreach ($steps as $s)
                            @php
                                $isCompleted = $currentStepNum > $s['num'];
                                $isCurrent = $currentStepNum === $s['num'];
                            @endphp
                            <div class="flex sm:flex-col items-center gap-3 sm:gap-2 text-left sm:text-center">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm shadow-sm transition-all
                                    @if($isCompleted) bg-emerald-600 text-white ring-4 ring-emerald-50
                                    @elseif($isCurrent) bg-indigo-600 text-white ring-4 ring-indigo-100 animate-pulse
                                    @else bg-gray-100 text-gray-400 border border-gray-300 @endif">
                                    @if($isCompleted)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $s['num'] }}
                                    @endif
                                </div>
                                <div>
                                    <div class="text-xs font-bold @if($isCurrent) text-indigo-700 @elseif($isCompleted) text-emerald-700 @else text-gray-500 @endif">
                                        {{ $s['name'] }}
                                    </div>
                                    <div class="text-[10px] text-gray-400">
                                        @if($isCurrent) Current Status @elseif($isCompleted) Completed @else Pending @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 2. Operator & Admin Control Panel (Slide 06 & 07) -->
            @can('transitionStatus', $shipment)
                <div class="bg-indigo-50/70 border border-indigo-100 p-6 rounded-lg shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4 pb-4 border-b border-indigo-100">
                        <div>
                            <h3 class="text-sm font-bold text-indigo-950 flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                Logistics Operator Action Hub
                            </h3>
                            <p class="text-xs text-indigo-700 mt-0.5">Control the status transition state machine or log an append-only in-transit checkpoint.</p>
                        </div>

                        @if ($nextStatus)
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-indigo-800 font-medium">Next permitted status:</span>
                                <span class="px-2.5 py-1 text-xs font-bold rounded bg-indigo-600 text-white shadow-sm">
                                    {{ $nextStatus->value }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Left: Status Transition Form -->
                        @if ($nextStatus)
                            <div class="bg-white p-5 rounded-md border border-indigo-200/80 shadow-sm">
                                <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">1. Advance Lifecycle Status</h4>
                                <form action="{{ route('shipments.transition', $shipment) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $nextStatus->value }}">

                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Target Status</label>
                                        <div class="px-3 py-2 bg-indigo-50 text-indigo-900 font-bold text-sm rounded border border-indigo-200">
                                            {{ $shipment->current_status->value }} &rarr; {{ $nextStatus->value }}
                                        </div>
                                    </div>

                                    <div>
                                        <label for="trans_location_id" class="block text-xs font-medium text-gray-700 mb-1">Facility / Location (Optional)</label>
                                        <select id="trans_location_id" name="location_id" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">-- Use Default Facility ({{ $nextStatus === \App\Enums\ShipmentStatus::DELIVERED ? $shipment->destination?->name : $shipment->origin?->name }}) --</option>
                                            @foreach ($locations as $loc)
                                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="trans_description" class="block text-xs font-medium text-gray-700 mb-1">Transition Operational Notes</label>
                                        <input type="text" id="trans_description" name="description" placeholder="e.g. Cleared export gate and loaded into linehaul container." class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>

                                    <div class="pt-2">
                                        <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-md shadow uppercase tracking-wider transition">
                                            Confirm Transition to {{ $nextStatus->value }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="bg-white p-5 rounded-md border border-gray-200 shadow-sm flex flex-col justify-center items-center text-center">
                                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xl mb-2">&#10003;</div>
                                <h4 class="text-sm font-bold text-gray-900">Shipment Fully Delivered</h4>
                                <p class="text-xs text-gray-500 mt-1 max-w-sm">This shipment has reached its terminal lifecycle status (<code>DELIVERED</code>). Further status changes are locked by business rules.</p>
                            </div>
                        @endif

                        <!-- Right: Add Checkpoint Form (Append-Only) -->
                        <div class="bg-white p-5 rounded-md border border-indigo-200/80 shadow-sm">
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">2. Append In-Transit Checkpoint</h4>
                            <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="space-y-3">
                                @csrf
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="cp_event_type" class="block text-xs font-medium text-gray-700 mb-1">Event Type *</label>
                                        <select id="cp_event_type" name="event_type" required class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="CHECKPOINT">CHECKPOINT</option>
                                            <option value="CUSTOMS_INSPECTION">CUSTOMS_INSPECTION</option>
                                            <option value="WAYPOINT_PASS">WAYPOINT_PASS</option>
                                            <option value="PORT_BERTH">PORT_BERTH</option>
                                            <option value="REST_STOP">REST_STOP</option>
                                            <option value="WEATHER_WAIT">WEATHER_WAIT</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="cp_event_time" class="block text-xs font-medium text-gray-700 mb-1">Event Time *</label>
                                        <input type="datetime-local" id="cp_event_time" name="event_time" required value="{{ date('Y-m-d\TH:i') }}" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="cp_location_name" class="block text-xs font-medium text-gray-700 mb-1">Checkpoint Location Name *</label>
                                    <input type="text" id="cp_location_name" name="location_name" required placeholder="e.g. Singapore Strait Waypoint #3 / Port Klang Berth" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="cp_latitude" class="block text-xs font-medium text-gray-700 mb-1">Latitude (Dec 10,7)</label>
                                        <input type="number" step="0.0000001" id="cp_latitude" name="latitude" placeholder="e.g. 1.2902700" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="cp_longitude" class="block text-xs font-medium text-gray-700 mb-1">Longitude (Dec 10,7)</label>
                                        <input type="number" step="0.0000001" id="cp_longitude" name="longitude" placeholder="e.g. 103.8519590" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="cp_description" class="block text-xs font-medium text-gray-700 mb-1">Checkpoint Observation / Details</label>
                                    <input type="text" id="cp_description" name="description" placeholder="e.g. Vessel passed checkpoint at 18 knots under clear sea conditions." class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div class="flex items-center gap-2 pt-1">
                                    <input type="checkbox" id="cp_is_exception" name="is_exception" value="1" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                    <label for="cp_is_exception" class="text-xs text-amber-800 font-semibold cursor-pointer">
                                        Flag this checkpoint as an Operational Exception (Incident / Delay Anomaly)
                                    </label>
                                </div>

                                <div class="pt-2">
                                    <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2.5 bg-gray-800 hover:bg-gray-900 text-white font-bold text-xs rounded-md shadow uppercase tracking-wider transition">
                                        Append Checkpoint to Stream
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endcan

            <!-- 3. Current Location Summary & Delay Notice Banner -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Latest Geographic Checkpoint -->
                @php
                    $latestEvent = $shipment->trackingEvents->last();
                @endphp
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Current Position</h4>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            LIVE
                        </span>
                    </div>
                    <div class="text-base font-bold text-gray-900">
                        {{ $latestEvent ? $latestEvent->location_name : ($shipment->origin?->name ?? 'Origin Facility') }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        @if ($latestEvent && $latestEvent->latitude && $latestEvent->longitude)
                            <span class="font-mono">{{ $latestEvent->latitude }}, {{ $latestEvent->longitude }}</span>
                        @else
                            Coordinates not logged for current checkpoint
                        @endif
                    </div>
                    <div class="text-[11px] text-gray-400 mt-2">
                        Last ping: {{ $latestEvent ? $latestEvent->event_time?->format('d M Y, H:i') : $shipment->created_at->format('d M Y, H:i') }}
                    </div>
                </div>

                <!-- Carrier Info -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Assigned Carrier</h4>
                    <div class="text-base font-bold text-gray-900">{{ $shipment->carrier->name ?? '-' }}</div>
                    <div class="text-xs text-indigo-600 font-semibold">{{ $shipment->carrier->code ?? '' }} &bull; {{ str_replace('_', ' ', $shipment->carrier->service_type ?? '') }}</div>
                    <div class="text-[11px] text-gray-400 mt-2">Consignee: {{ $shipment->customer->name ?? '-' }}</div>
                </div>

                <!-- Schedule & Timestamps -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Schedule & Actuals</h4>
                    <div class="text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Departed:</span>
                            <span class="font-semibold text-gray-800">{{ $shipment->actual_departure ? $shipment->actual_departure->format('d M Y, H:i') : 'Pending departure' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Arrived:</span>
                            <span class="font-semibold text-gray-800">{{ $shipment->actual_arrival ? $shipment->actual_arrival->format('d M Y, H:i') : ($shipment->estimated_arrival?->format('d M Y, H:i') ?? '-') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Chronological Tracking Timeline (Slide 07) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex items-center justify-between mb-6 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Historical Tracking Stream</h3>
                        <p class="text-xs text-gray-500">Strictly append-only checkpoint trail in chronological order.</p>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-mono font-semibold bg-gray-100 text-gray-700 rounded-full">
                        {{ $shipment->trackingEvents->count() }} Checkpoints
                    </span>
                </div>

                <div class="relative pl-6 sm:pl-8 space-y-6 before:absolute before:left-3 sm:before:left-4 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200">
                    @forelse ($shipment->trackingEvents as $index => $event)
                        <div class="relative flex items-start gap-4">
                            <!-- Timeline Dot Icon -->
                            <div class="absolute -left-6 sm:-left-8 w-6 sm:w-8 flex items-center justify-center">
                                @if ($event->is_exception)
                                    <div class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center font-bold text-xs shadow ring-4 ring-amber-100">!</div>
                                @else
                                    <div class="w-3.5 h-3.5 rounded-full bg-indigo-600 shadow ring-4 ring-indigo-50"></div>
                                @endif
                            </div>

                            <!-- Checkpoint Card -->
                            <div class="flex-1 p-4 rounded-lg border {{ $event->is_exception ? 'bg-amber-50/70 border-amber-300' : 'bg-gray-50/80 border-gray-200' }}">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded {{ $event->is_exception ? 'bg-amber-200 text-amber-900' : 'bg-gray-200 text-gray-800' }}">
                                            {{ $event->event_type }}
                                        </span>
                                        <span class="text-sm font-bold text-gray-900">{{ $event->location_name }}</span>
                                        @if ($event->is_exception)
                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-red-600 text-white">Exception</span>
                                        @endif
                                    </div>
                                    <span class="text-xs font-mono text-gray-500">
                                        {{ $event->event_time?->format('d M Y, H:i:s') }}
                                    </span>
                                </div>

                                <p class="text-xs text-gray-700 mt-1 leading-relaxed">{{ $event->description }}</p>

                                <div class="flex flex-wrap items-center gap-4 text-[11px] text-gray-400 mt-2 pt-2 border-t {{ $event->is_exception ? 'border-amber-200' : 'border-gray-200' }}">
                                    @if ($event->latitude && $event->longitude)
                                        <span class="font-mono">Lat: {{ $event->latitude }}, Lon: {{ $event->longitude }}</span>
                                    @endif
                                    <span>Status: <strong>{{ $event->status }}</strong></span>
                                    <span>Logged by: <strong>{{ $event->creator->name ?? 'System' }}</strong></span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6 text-sm text-gray-500">
                            No tracking checkpoints registered yet.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 5. Manifest Cargo Items Table -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-sm font-bold text-gray-900 mb-4">Cargo Items Manifest ({{ $shipment->items->count() }} items)</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500 uppercase">#</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500 uppercase">Item Description</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500 uppercase">SKU</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500 uppercase">HS Code</th>
                                <th class="px-4 py-2.5 text-right font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-4 py-2.5 text-right font-medium text-gray-500 uppercase">Weight (kg)</th>
                                <th class="px-4 py-2.5 text-right font-medium text-gray-500 uppercase">Volume (cbm)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($shipment->items as $index => $item)
                                <tr>
                                    <td class="px-4 py-2 text-gray-400">{{ $index + 1 }}</td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">{{ $item->item_name }}</td>
                                    <td class="px-4 py-2 font-mono text-gray-600">{{ $item->sku ?? '-' }}</td>
                                    <td class="px-4 py-2 font-mono text-gray-600">{{ $item->hs_code ?? '-' }}</td>
                                    <td class="px-4 py-2 font-medium text-right text-gray-900">{{ number_format($item->quantity) }}</td>
                                    <td class="px-4 py-2 text-right text-gray-700">{{ number_format($item->weight, 2) }}</td>
                                    <td class="px-4 py-2 text-right text-gray-700">{{ $item->volume ? number_format($item->volume, 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-4 text-center text-gray-500">No items listed.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
