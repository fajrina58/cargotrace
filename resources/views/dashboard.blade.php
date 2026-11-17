<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                    {{ Auth::user()->isCustomer() ? __('My Cargo Visibility Dashboard') : __('Global Logistics Operations Dashboard') }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">Real-time database aggregated metrics &bull; Slide 10 compliance</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="px-3 py-1 text-xs font-semibold rounded-full uppercase tracking-wider
                    @if(Auth::user()->isAdmin()) bg-red-100 text-red-800 border border-red-200
                    @elseif(Auth::user()->isOperator()) bg-blue-100 text-blue-800 border border-blue-200
                    @else bg-green-100 text-green-800 border border-green-200 @endif">
                    Role: {{ Auth::user()->role->value }}
                </span>
                <a href="{{ route('shipments.index') }}" class="inline-flex items-center px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded shadow-sm transition">
                    View All Shipments &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    <!-- Chart.js CDN for Milestone P13 (Slide 10) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- 1. Key Metrics Cards Grid (Slide 10) -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Total Shipments -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Volume</span>
                        <div class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center font-bold text-sm">&#128230;</div>
                    </div>
                    <div class="text-2xl font-black text-gray-900 mt-2">{{ number_format($metrics['total_shipments']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Cargo units registered</div>
                </div>

                <!-- In Transit -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">In Transit</span>
                        <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">&#9875;</div>
                    </div>
                    <div class="text-2xl font-black text-blue-900 mt-2">{{ number_format($metrics['in_transit']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Currently on route</div>
                </div>

                <!-- Delivered -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Delivered</span>
                        <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">&#10003;</div>
                    </div>
                    <div class="text-2xl font-black text-emerald-900 mt-2">{{ number_format($metrics['delivered']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Arrivals completed</div>
                </div>

                <!-- Delayed -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-red-600 uppercase tracking-wider">Delayed</span>
                        <div class="w-8 h-8 rounded-full bg-red-50 text-red-600 flex items-center justify-center font-bold text-sm">&#9888;</div>
                    </div>
                    <div class="text-2xl font-black text-red-900 mt-2">{{ number_format($metrics['delayed']) }}</div>
                    <div class="text-[11px] text-red-600 mt-1">Rate: {{ $metrics['delay_rate'] }}%</div>
                </div>

                <!-- Open Exceptions -->
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200 col-span-2 lg:col-span-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-600 uppercase tracking-wider">Open Incidents</span>
                        <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm">&#9881;</div>
                    </div>
                    <div class="text-2xl font-black text-amber-900 mt-2">{{ number_format($metrics['open_exceptions']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ $metrics['resolved_exceptions'] }} resolved</div>
                </div>
            </div>

            <!-- 2. Performance KPI Rates Banner (Slide 10 & Slide 23) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Operational Efficiency & KPI Rates</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-6 text-center sm:text-left">
                    <div>
                        <div class="text-xs text-gray-500">On-Time Delivery Rate</div>
                        <div class="text-xl font-black text-emerald-700 mt-1">{{ $metrics['on_time_delivery_rate'] }}%</div>
                        <div class="w-full bg-gray-100 rounded-full h-2 mt-2">
                            <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $metrics['on_time_delivery_rate'] }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500">Delay Incident Rate</div>
                        <div class="text-xl font-black text-red-700 mt-1">{{ $metrics['delay_rate'] }}%</div>
                        <div class="w-full bg-gray-100 rounded-full h-2 mt-2">
                            <div class="bg-red-500 h-2 rounded-full" style="width: {{ $metrics['delay_rate'] }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500">Average Delay Duration</div>
                        <div class="text-xl font-black text-indigo-700 mt-1">{{ $metrics['avg_delay_hours'] }} <span class="text-xs font-normal text-gray-500">Hours</span></div>
                        <div class="text-[10px] text-gray-400 mt-2">Per delayed consignment</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500">Exception Encounter Rate</div>
                        <div class="text-xl font-black text-amber-700 mt-1">{{ $metrics['exception_rate'] }}%</div>
                        <div class="w-full bg-gray-100 rounded-full h-2 mt-2">
                            <div class="bg-amber-500 h-2 rounded-full" style="width: {{ $metrics['exception_rate'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Visual Charts Section (Chart.js &bull; Slide 10) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Chart 1: Status Distribution -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">Shipment Status Distribution</h4>
                            <p class="text-xs text-gray-500">Progression across the 5 lifecycle milestones.</p>
                        </div>
                    </div>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <!-- Chart 2: Carrier Distribution -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">Consignments by Carrier</h4>
                            <p class="text-xs text-gray-500">Logistics operator payload breakdown.</p>
                        </div>
                    </div>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="carrierChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 4. Recent Activity Lists (Shipments & Incidents) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Shipments -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
                        <h4 class="text-sm font-bold text-gray-900">Recent Consignments</h4>
                        <a href="{{ route('shipments.index') }}" class="text-xs text-indigo-600 hover:underline font-semibold">View all &rarr;</a>
                    </div>
                    <div class="divide-y divide-gray-100 text-xs">
                        @forelse ($metrics['recent_shipments'] as $s)
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div>
                                    <a href="{{ route('shipments.show', $s) }}" class="font-bold text-indigo-600 hover:underline">
                                        {{ $s->shipment_number }}
                                    </a>
                                    <div class="text-gray-500 text-[11px] mt-0.5">
                                        {{ $s->origin?->city }} &rarr; {{ $s->destination?->city }} ({{ $s->carrier?->name }})
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $s->current_status->badgeClasses() }}">
                                        {{ $s->current_status->value }}
                                    </span>
                                    @if ($s->is_delayed)
                                        <div class="text-[10px] text-red-600 font-bold mt-0.5">Delayed ({{ $s->delay_severity->value }})</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-gray-500">No shipments found.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Recent Exceptions -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
                        <h4 class="text-sm font-bold text-gray-900">Active Operational Exceptions</h4>
                        <span class="text-xs text-gray-400 font-mono">{{ $metrics['open_exceptions'] }} Open</span>
                    </div>
                    <div class="divide-y divide-gray-100 text-xs">
                        @forelse ($metrics['recent_exceptions'] as $ex)
                            <div class="py-3 flex items-start justify-between gap-3">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 text-[9px] font-bold rounded {{ $ex->severity->badgeClasses() }}">
                                            {{ $ex->severity->value }}
                                        </span>
                                        <span class="font-bold text-gray-900">{{ $ex->title }}</span>
                                    </div>
                                    <div class="text-[11px] text-gray-500">
                                        Shipment: <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="text-indigo-600 hover:underline">#{{ $ex->shipment?->shipment_number }}</a> &bull; {{ $ex->detected_at?->diffForHumans() }}
                                    </div>
                                </div>
                                <div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ex->status->badgeClasses() }}">
                                        {{ $ex->status->value }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-gray-500">No active exceptions reported. All clear!</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js Render Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const statusDist = @json($metrics['status_distribution']);
            const carrierDist = @json($metrics['carrier_distribution']);

            // 1. Status Doughnut Chart
            const ctxStatus = document.getElementById('statusChart');
            if (ctxStatus) {
                new Chart(ctxStatus, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(statusDist),
                        datasets: [{
                            data: Object.values(statusDist),
                            backgroundColor: [
                                '#9ca3af', // CREATED (gray)
                                '#a855f7', // BOOKED (purple)
                                '#6366f1', // PICKED_UP (indigo)
                                '#3b82f6', // IN_TRANSIT (blue)
                                '#10b981', // DELIVERED (emerald)
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            // 2. Carrier Bar Chart
            const ctxCarrier = document.getElementById('carrierChart');
            if (ctxCarrier) {
                new Chart(ctxCarrier, {
                    type: 'bar',
                    data: {
                        labels: Object.keys(carrierDist),
                        datasets: [{
                            label: 'Consignments',
                            data: Object.values(carrierDist),
                            backgroundColor: '#4f46e5',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { size: 10 } }
                            },
                            x: {
                                ticks: { font: { size: 10 } }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
