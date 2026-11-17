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
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border {{ $shipment->delay_severity->badgeClasses() }}">
                        Delayed (Severity: {{ $shipment->delay_severity->value }})
                    </span>
                @else
                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        On Schedule
                    </span>
                @endif
                <span class="px-2.5 py-0.5 text-xs rounded bg-gray-100 text-gray-700 font-mono border">
                    Rule: {{ $shipment->delaySetting?->group_name ?? 'Group A' }} ({{ $shipment->delaySetting?->delay_threshold_hours ?? 12 }}h)
                </span>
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

            <!-- Delay Notice Banner (Slide 08 & Slide 23 Deterministic Delay Engine) -->
            @if ($shipment->is_delayed)
                <div class="bg-red-50 border-l-4 border-red-500 p-5 rounded-lg shadow-sm">
                    <div class="flex items-start">
                        <div class="flex-shrink-0 text-red-600 font-bold text-xl mr-3">&#9888;</div>
                        <div class="flex-1">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-red-900">Deterministic Delay Warning Detected</h3>
                                <span class="px-2.5 py-0.5 text-xs font-bold rounded {{ $shipment->delay_severity->badgeClasses() }}">
                                    Severity: {{ $shipment->delay_severity->value }}
                                </span>
                            </div>
                            <div class="text-xs text-red-800 mt-1">
                                Duration: <strong>{{ round($shipment->delay_duration_minutes / 60, 1) }} hours ({{ $shipment->delay_duration_minutes }} mins)</strong> &bull;
                                Active Group Scenario: <strong>{{ $shipment->delaySetting?->group_name ?? 'Group A' }}</strong> (Threshold: <strong>{{ $shipment->delaySetting?->delay_threshold_hours ?? 12 }} hours</strong>)
                            </div>
                            @if ($shipment->delay_reason)
                                <div class="text-xs font-mono text-red-700 bg-red-100/70 p-2 rounded mt-2 border border-red-200">
                                    {{ $shipment->delay_reason }}
                                </div>
                            @endif
                        </div>
                    </div>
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

            <!-- 2. Operator & Admin Control Panel (Slide 06, 07, 08) -->
            @can('transitionStatus', $shipment)
                <div class="bg-indigo-50/70 border border-indigo-100 p-6 rounded-lg shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4 pb-4 border-b border-indigo-100">
                        <div>
                            <h3 class="text-sm font-bold text-indigo-950 flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                Logistics Operator Action Hub
                            </h3>
                            <p class="text-xs text-indigo-700 mt-0.5">Control lifecycle transitions, log in-transit checkpoints, or update dynamic ETA and scenario rules.</p>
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

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Box 1: Status Transition Form -->
                        @if ($nextStatus)
                            <div class="bg-white p-5 rounded-md border border-indigo-200/80 shadow-sm flex flex-col justify-between">
                                <div>
                                    <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">1. Advance Lifecycle</h4>
                                    <form action="{{ route('shipments.transition', $shipment) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $nextStatus->value }}">

                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Target Status</label>
                                            <div class="px-3 py-2 bg-indigo-50 text-indigo-900 font-bold text-xs rounded border border-indigo-200">
                                                {{ $shipment->current_status->value }} &rarr; {{ $nextStatus->value }}
                                            </div>
                                        </div>

                                        <div>
                                            <label for="trans_location_id" class="block text-xs font-medium text-gray-700 mb-1">Facility / Location</label>
                                            <select id="trans_location_id" name="location_id" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="">-- Default ({{ $nextStatus === \App\Enums\ShipmentStatus::DELIVERED ? $shipment->destination?->name : $shipment->origin?->name }}) --</option>
                                                @foreach ($locations as $loc)
                                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="trans_description" class="block text-xs font-medium text-gray-700 mb-1">Operational Notes</label>
                                            <input type="text" id="trans_description" name="description" placeholder="e.g. Cleared export gate and loaded." class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                        </div>

                                        <div class="pt-2">
                                            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded shadow uppercase tracking-wider transition">
                                                Advance to {{ $nextStatus->value }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @else
                            <div class="bg-white p-5 rounded-md border border-gray-200 shadow-sm flex flex-col justify-center items-center text-center">
                                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-lg mb-2">&#10003;</div>
                                <h4 class="text-xs font-bold text-gray-900">Shipment Fully Delivered</h4>
                                <p class="text-[11px] text-gray-500 mt-1">Terminal lifecycle reached (<code>DELIVERED</code>).</p>
                            </div>
                        @endif

                        <!-- Box 2: Append In-Transit Checkpoint -->
                        <div class="bg-white p-5 rounded-md border border-indigo-200/80 shadow-sm">
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">2. Append Checkpoint</h4>
                            <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="space-y-3">
                                @csrf
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="cp_event_type" class="block text-[11px] font-medium text-gray-700 mb-1">Type *</label>
                                        <select id="cp_event_type" name="event_type" required class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="CHECKPOINT">CHECKPOINT</option>
                                            <option value="WAYPOINT_PASS">WAYPOINT_PASS</option>
                                            <option value="PORT_BERTH">PORT_BERTH</option>
                                            <option value="CUSTOMS_CHECK">CUSTOMS_CHECK</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="cp_event_time" class="block text-[11px] font-medium text-gray-700 mb-1">Time *</label>
                                        <input type="datetime-local" id="cp_event_time" name="event_time" required value="{{ date('Y-m-d\TH:i') }}" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="cp_location_name" class="block text-[11px] font-medium text-gray-700 mb-1">Location Name *</label>
                                    <input type="text" id="cp_location_name" name="location_name" required placeholder="e.g. Strait Waypoint #2" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="cp_latitude" class="block text-[11px] font-medium text-gray-700 mb-1">Latitude</label>
                                        <input type="number" step="0.0000001" id="cp_latitude" name="latitude" placeholder="e.g. 1.2902" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="cp_longitude" class="block text-[11px] font-medium text-gray-700 mb-1">Longitude</label>
                                        <input type="number" step="0.0000001" id="cp_longitude" name="longitude" placeholder="e.g. 103.8519" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="cp_description" class="block text-[11px] font-medium text-gray-700 mb-1">Details</label>
                                    <input type="text" id="cp_description" name="description" placeholder="Vessel sailing at normal speed." class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div class="pt-2">
                                    <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white font-bold text-xs rounded shadow uppercase tracking-wider transition">
                                        Append Checkpoint
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Box 3: Update ETA & Scenario Rule (Slide 08 & Slide 23) -->
                        <div class="bg-white p-5 rounded-md border border-indigo-200/80 shadow-sm">
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">3. Update ETA & Rule Group</h4>
                            <form action="{{ route('shipments.eta.update', $shipment) }}" method="POST" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="eta_estimated_arrival" class="block text-[11px] font-medium text-gray-700 mb-1">Estimated Arrival (ETA) *</label>
                                    <input type="datetime-local" id="eta_estimated_arrival" name="estimated_arrival" required value="{{ $shipment->estimated_arrival?->format('Y-m-d\TH:i') }}" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label for="eta_delay_setting_id" class="block text-[11px] font-medium text-gray-700 mb-1">Group Rule Scenario</label>
                                    <select id="eta_delay_setting_id" name="delay_setting_id" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach ($delaySettings as $ds)
                                            <option value="{{ $ds->id }}" {{ $shipment->delay_setting_id === $ds->id ? 'selected' : '' }}>
                                                {{ $ds->group_name }} ({{ $ds->delay_threshold_hours }}h Threshold)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="eta_reason" class="block text-[11px] font-medium text-gray-700 mb-1">Delay Cause / Operational Reason</label>
                                    <input type="text" id="eta_reason" name="reason" placeholder="e.g. Typhoon avoidance route adjustment" class="w-full text-xs rounded border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                </div>

                                <div class="pt-2">
                                    <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded shadow uppercase tracking-wider transition">
                                        Recalculate ETA & Delay
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endcan

            <!-- 3. Operational Exception Management Section (Slide 08 & Slide 23) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Operational Exceptions & Incidents (Slide 08)
                        </h3>
                        <p class="text-xs text-gray-500">End-to-end incident tracking (OPEN &rarr; INVESTIGATING &rarr; RESOLVED) across 6 mandatory logistics exception types.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                            {{ $shipment->exceptions->where('status.value', '!=', 'RESOLVED')->count() }} Open / Active
                        </span>
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">
                            {{ $shipment->exceptions->where('status.value', 'RESOLVED')->count() }} Resolved
                        </span>
                    </div>
                </div>

                <!-- Exceptions List -->
                <div class="space-y-4 mb-6">
                    @forelse ($shipment->exceptions as $exception)
                        <div class="p-4 rounded-lg border {{ $exception->status->value === 'RESOLVED' ? 'bg-gray-50 border-gray-200' : 'bg-red-50/50 border-red-200' }}">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded {{ $exception->severity->badgeClasses() }}">
                                        {{ $exception->severity->value }}
                                    </span>
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded {{ $exception->status->badgeClasses() }}">
                                        {{ $exception->status->value }}
                                    </span>
                                    <span class="text-xs font-mono font-semibold px-2 py-0.5 rounded bg-gray-100 text-gray-800">
                                        {{ $exception->exception_type->label() }}
                                    </span>
                                    <h4 class="text-sm font-bold text-gray-900">{{ $exception->title }}</h4>
                                </div>
                                <span class="text-xs text-gray-500 font-mono">
                                    Detected: {{ $exception->detected_at?->format('d M Y, H:i') }}
                                </span>
                            </div>

                            <p class="text-xs text-gray-700 leading-relaxed mb-3">{{ $exception->description }}</p>

                            @if ($exception->status->value === 'RESOLVED')
                                <div class="p-3 bg-emerald-50 rounded border border-emerald-200 text-xs text-emerald-900">
                                    <div class="font-bold flex items-center gap-1">
                                        <span>&#10003;</span> Resolved at {{ $exception->resolved_at?->format('d M Y, H:i') }} by {{ $exception->resolver->name ?? 'System' }}
                                    </div>
                                    <p class="mt-1 text-emerald-800">{{ $exception->resolution_notes }}</p>
                                </div>
                            @else
                                <!-- Action Buttons for Operator to Advance Exception Lifecycle -->
                                @can('update', $exception)
                                    <div class="pt-3 border-t border-red-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="text-[11px] text-gray-500">
                                            Status: <strong>{{ $exception->status->value }}</strong>. Advance incident investigation or record resolution.
                                        </div>

                                        <div class="flex items-center gap-2">
                                            @if ($exception->status->value === 'OPEN')
                                                <form action="{{ route('exceptions.update', $exception) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="INVESTIGATING">
                                                    <button type="submit" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-semibold text-xs rounded transition shadow-sm">
                                                        Mark Investigating
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- Modal/Inline Resolution Form -->
                                            <form action="{{ route('exceptions.update', $exception) }}" method="POST" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="RESOLVED">
                                                <input type="text" name="resolution_notes" required placeholder="Mitigation notes..." class="text-xs py-1 px-2.5 rounded border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 w-48 sm:w-64">
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded transition shadow-sm whitespace-nowrap">
                                                    Resolve
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-6 text-xs text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-200">
                            No operational exceptions registered for this shipment. All clear.
                        </div>
                    @endforelse
                </div>

                <!-- Report New Exception Form (Operator/Admin) -->
                @can('reportException', $shipment)
                    <div class="p-5 rounded-lg border border-gray-200 bg-gray-50/70">
                        <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">Report New Operational Exception</h4>
                        <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="ex_type" class="block text-[11px] font-medium text-gray-700 mb-1">Exception Type *</label>
                                    <select id="ex_type" name="exception_type" required class="w-full text-xs rounded border-gray-300 focus:border-red-500 focus:ring-red-500">
                                        <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Customs / Inspection)</option>
                                        <option value="WEATHER_DELAY">WEATHER_DELAY (Typhoon / Storm)</option>
                                        <option value="PORT_CONGESTION">PORT_CONGESTION (Berth Queuing)</option>
                                        <option value="DAMAGED">DAMAGED (Cargo Damage / Spoilage)</option>
                                        <option value="MISROUTED">MISROUTED (Wrong Hub Dispatch)</option>
                                        <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Manifest / HS Mismatch)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="ex_severity" class="block text-[11px] font-medium text-gray-700 mb-1">Severity Level *</label>
                                    <select id="ex_severity" name="severity" required class="w-full text-xs rounded border-gray-300 focus:border-red-500 focus:ring-red-500">
                                        <option value="LOW">LOW (0 - 6 Hours Impact)</option>
                                        <option value="MEDIUM">MEDIUM (6 - 24 Hours Impact)</option>
                                        <option value="HIGH">HIGH (> 24 Hours Major Disruption)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="ex_title" class="block text-[11px] font-medium text-gray-700 mb-1">Incident Headline *</label>
                                    <input type="text" id="ex_title" name="title" required placeholder="e.g. Customs physical inspection required" class="w-full text-xs rounded border-gray-300 focus:border-red-500 focus:ring-red-500">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="ex_desc" class="block text-[11px] font-medium text-gray-700 mb-1">Detailed Description *</label>
                                    <textarea id="ex_desc" name="description" rows="2" required placeholder="Describe the incident chronology and impact..." class="w-full text-xs rounded border-gray-300 focus:border-red-500 focus:ring-red-500"></textarea>
                                </div>
                                <div>
                                    <label for="ex_location_name" class="block text-[11px] font-medium text-gray-700 mb-1">Incident Location Facility (Optional)</label>
                                    <input type="text" id="ex_location_name" name="location_name" placeholder="e.g. Tanjung Priok Inspection Yard" class="w-full text-xs rounded border-gray-300 focus:border-red-500 focus:ring-red-500">
                                    <div class="pt-2 text-right">
                                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded shadow uppercase tracking-wider transition">
                                            Log Operational Exception
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>

            <!-- 4. Overview Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Current Location -->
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

                <!-- Route & Carrier -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Carrier & Route</h4>
                    <div class="text-base font-bold text-gray-900">{{ $shipment->carrier->name ?? '-' }}</div>
                    <div class="text-xs text-indigo-600 font-semibold">{{ $shipment->carrier->code ?? '' }} &bull; {{ str_replace('_', ' ', $shipment->carrier->service_type ?? '') }}</div>
                    <div class="text-[11px] text-gray-500 mt-2">
                        From: <strong>{{ $shipment->origin?->name }}</strong> &rarr; To: <strong>{{ $shipment->destination?->name }}</strong>
                    </div>
                </div>

                <!-- Schedule & Actuals -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Milestone Schedules</h4>
                    <div class="text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Baseline Expected:</span>
                            <span class="font-semibold text-gray-800">{{ $shipment->expected_arrival?->format('d M Y, H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Dynamic ETA:</span>
                            <span class="font-bold {{ $shipment->is_delayed ? 'text-red-600' : 'text-indigo-600' }}">
                                {{ $shipment->estimated_arrival?->format('d M Y, H:i') ?? '-' }}
                            </span>
                        </div>
                        <div class="flex justify-between pt-1 border-t">
                            <span class="text-gray-500">Actual Arrival:</span>
                            <span class="font-semibold text-gray-800">{{ $shipment->actual_arrival ? $shipment->actual_arrival->format('d M Y, H:i') : 'In progress' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Chronological Tracking Timeline (Slide 07) -->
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
                            <div class="absolute -left-6 sm:-left-8 w-6 sm:w-8 flex items-center justify-center">
                                @if ($event->is_exception)
                                    <div class="w-5 h-5 rounded-full bg-red-600 text-white flex items-center justify-center font-bold text-xs shadow ring-4 ring-red-100">!</div>
                                @else
                                    <div class="w-3.5 h-3.5 rounded-full bg-indigo-600 shadow ring-4 ring-indigo-50"></div>
                                @endif
                            </div>

                            <div class="flex-1 p-4 rounded-lg border {{ $event->is_exception ? 'bg-red-50/70 border-red-300' : 'bg-gray-50/80 border-gray-200' }}">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded {{ $event->is_exception ? 'bg-red-200 text-red-900' : 'bg-gray-200 text-gray-800' }}">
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

                                <div class="flex flex-wrap items-center gap-4 text-[11px] text-gray-400 mt-2 pt-2 border-t {{ $event->is_exception ? 'border-red-200' : 'border-gray-200' }}">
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

            <!-- 6. Manifest Cargo Items Table -->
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
