<x-app-layout>
    <!-- Leaflet & Chart.js Assets -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <div class="py-6 sm:py-8 min-h-screen bg-gradient-to-b from-[#EBF5FE] via-[#F4F9FF] to-[#EAF3FC] text-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- 1. Top Search & Profile Sub-Bar (Mockup Header) -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Search Bar Capsule -->
                <div class="w-full md:max-w-md">
                    <form action="{{ route('shipments.index') }}" method="GET" class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text"
                               name="search"
                               placeholder="{{ __('Search shipment, reference number...') }}"
                               class="w-full pl-10 pr-4 py-2 bg-white/90 backdrop-blur-md rounded-full text-xs sm:text-sm text-slate-800 placeholder-slate-400 border border-white/80 shadow-[0_4px_16px_rgba(8,123,250,0.06)] focus:outline-none focus:ring-2 focus:ring-[#087BFA]/20 focus:border-[#087BFA]">
                    </form>
                </div>

                <!-- Right Utility Actions -->
                <div class="flex items-center space-x-3 self-end md:self-auto">
                    <!-- Sun / Theme Toggle -->
                    <button type="button" aria-label="Theme mode" class="w-9 h-9 rounded-full bg-white/90 border border-slate-200/80 shadow-sm flex items-center justify-center text-slate-600 hover:text-[#087BFA] transition">
                        <svg class="w-4 h-4 text-[#009EFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </button>

                    <!-- Notifications Bell Pill -->
                    <a href="{{ route('notifications.index') }}" class="relative w-9 h-9 rounded-full bg-white/90 border border-slate-200/80 shadow-sm flex items-center justify-center text-slate-600 hover:text-[#087BFA] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @php
                            $unreadNav = Auth::user()->notifications()->where('is_read', false)->count();
                        @endphp
                        @if($unreadNav > 0)
                            <span class="absolute -top-1 -right-1 w-4 h-4 bg-rose-500 text-white rounded-full text-[9px] font-bold flex items-center justify-center animate-pulse">
                                {{ $unreadNav }}
                            </span>
                        @endif
                    </a>

                    <!-- User Quick Badge -->
                    <div class="flex items-center gap-2 pl-2">
                        <div class="w-8 h-8 rounded-full bg-[#10234D] text-white flex items-center justify-center font-bold text-xs shadow-sm">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <span class="text-xs font-bold text-[#10234D] hidden sm:inline">{{ Auth::user()->name }}</span>
                    </div>
                </div>
            </div>

            <!-- 2. Welcome Banner Row -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#10234D] tracking-tight">
                        {{ __('Welcome back') }}, {{ explode(' ', Auth::user()->name)[0] }}! <span class="inline-block animate-wave">&#128075;</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 font-medium">
                        {{ Auth::user()->isCustomer() ? __("Here's an overview of your active shipments today.") : __("Here's an overview of your global logistics operations today.") }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-white/80 backdrop-blur-md text-emerald-700 border border-emerald-200/80 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ __('Last updated') }}: {{ now()->format('d M Y &bull; H:i') }}</span>
                    </span>
                    <a href="{{ route('shipments.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] text-white text-xs font-bold shadow-[0_4px_14px_rgba(8,123,250,0.35)] hover:shadow-[0_6px_20px_rgba(8,123,250,0.45)] hover:-translate-y-0.5 transition">
                        <span>{{ __('View All Shipments') }} &rarr;</span>
                    </a>
                </div>
            </div>

            <!-- 3. Key Metrics Stat Cards (5 Cards in 1 Row on Desktop) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
                
                <!-- Card 1: Total Volume -->
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-2xl border border-white/90 shadow-[0_8px_20px_rgba(8,123,250,0.06)] hover:shadow-[0_12px_28px_rgba(8,123,250,0.12)] hover:-translate-y-0.5 transition duration-300 relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-xl bg-[#EAF5FF] border border-sky-100 flex items-center justify-center text-[#087BFA] font-bold text-lg shadow-sm">
                                <svg class="w-5 h-5 text-[#087BFA]" fill="currentColor" viewBox="0 0 20 20"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z"/><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                &uarr; 12%
                            </span>
                        </div>
                        <div class="mt-3">
                            <span class="text-xs font-semibold text-slate-500">{{ __('Total Shipments') }}</span>
                            <div class="text-2xl font-black text-[#10234D] mt-0.5">{{ number_format($metrics['total_shipments']) }}</div>
                        </div>
                    </div>
                    <!-- Mini Soft Decorative Wave -->
                    <div class="mt-3 -mx-4 -mb-4 opacity-50">
                        <svg viewBox="0 0 100 20" class="w-full h-4 text-[#087BFA]" fill="none" preserveAspectRatio="none"><path d="M0 10 Q 25 18 50 10 T 100 12 L 100 20 L 0 20 Z" fill="currentColor" fill-opacity="0.15"/><path d="M0 10 Q 25 18 50 10 T 100 12" stroke="currentColor" stroke-width="1.5"/></svg>
                    </div>
                </div>

                <!-- Card 2: In Transit -->
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-2xl border border-white/90 shadow-[0_8px_20px_rgba(8,123,250,0.06)] hover:shadow-[0_12px_28px_rgba(8,123,250,0.12)] hover:-translate-y-0.5 transition duration-300 relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-100 flex items-center justify-center text-[#009EFF] font-bold text-lg shadow-sm">
                                <svg class="w-5 h-5 text-[#009EFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                            </div>
                            <span class="text-[10px] font-bold text-sky-600 bg-sky-50 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                &uarr; 6%
                            </span>
                        </div>
                        <div class="mt-3">
                            <span class="text-xs font-semibold text-slate-500">{{ __('In Transit') }}</span>
                            <div class="text-2xl font-black text-[#009EFF] mt-0.5">{{ number_format($metrics['in_transit']) }}</div>
                        </div>
                    </div>
                    <!-- Mini Soft Decorative Wave -->
                    <div class="mt-3 -mx-4 -mb-4 opacity-50">
                        <svg viewBox="0 0 100 20" class="w-full h-4 text-[#009EFF]" fill="none" preserveAspectRatio="none"><path d="M0 12 Q 30 5 60 14 T 100 10 L 100 20 L 0 20 Z" fill="currentColor" fill-opacity="0.15"/><path d="M0 12 Q 30 5 60 14 T 100 10" stroke="currentColor" stroke-width="1.5"/></svg>
                    </div>
                </div>

                <!-- Card 3: Delivered -->
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-2xl border border-white/90 shadow-[0_8px_20px_rgba(8,123,250,0.06)] hover:shadow-[0_12px_28px_rgba(8,123,250,0.12)] hover:-translate-y-0.5 transition duration-300 relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-[#26C6A0] font-bold text-lg shadow-sm">
                                <svg class="w-5 h-5 text-[#26C6A0]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                &uarr; 20%
                            </span>
                        </div>
                        <div class="mt-3">
                            <span class="text-xs font-semibold text-slate-500">{{ __('Delivered') }}</span>
                            <div class="text-2xl font-black text-[#26C6A0] mt-0.5">{{ number_format($metrics['delivered']) }}</div>
                        </div>
                    </div>
                    <!-- Mini Soft Decorative Wave -->
                    <div class="mt-3 -mx-4 -mb-4 opacity-50">
                        <svg viewBox="0 0 100 20" class="w-full h-4 text-[#26C6A0]" fill="none" preserveAspectRatio="none"><path d="M0 8 Q 25 16 50 8 T 100 10 L 100 20 L 0 20 Z" fill="currentColor" fill-opacity="0.15"/><path d="M0 8 Q 25 16 50 8 T 100 10" stroke="currentColor" stroke-width="1.5"/></svg>
                    </div>
                </div>

                <!-- Card 4: Delayed -->
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-2xl border border-white/90 shadow-[0_8px_20px_rgba(8,123,250,0.06)] hover:shadow-[0_12px_28px_rgba(8,123,250,0.12)] hover:-translate-y-0.5 transition duration-300 relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-500 font-bold text-lg shadow-sm">
                                <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <span class="text-[10px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                &darr; {{ $metrics['delay_rate'] }}%
                            </span>
                        </div>
                        <div class="mt-3">
                            <span class="text-xs font-semibold text-slate-500">{{ __('Delayed') }}</span>
                            <div class="text-2xl font-black text-rose-600 mt-0.5">{{ number_format($metrics['delayed']) }}</div>
                        </div>
                    </div>
                    <!-- Mini Soft Decorative Wave -->
                    <div class="mt-3 -mx-4 -mb-4 opacity-50">
                        <svg viewBox="0 0 100 20" class="w-full h-4 text-rose-500" fill="none" preserveAspectRatio="none"><path d="M0 14 Q 35 6 70 14 T 100 10 L 100 20 L 0 20 Z" fill="currentColor" fill-opacity="0.15"/><path d="M0 14 Q 35 6 70 14 T 100 10" stroke="currentColor" stroke-width="1.5"/></svg>
                    </div>
                </div>

                <!-- Card 5: Open Incidents -->
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-2xl border border-white/90 shadow-[0_8px_20px_rgba(8,123,250,0.06)] hover:shadow-[0_12px_28px_rgba(8,123,250,0.12)] hover:-translate-y-0.5 transition duration-300 relative overflow-hidden flex flex-col justify-between col-span-2 sm:col-span-1">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-500 font-bold text-lg shadow-sm">
                                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                {{ $metrics['resolved_exceptions'] }} res.
                            </span>
                        </div>
                        <div class="mt-3">
                            <span class="text-xs font-semibold text-slate-500">{{ __('Open Incidents') }}</span>
                            <div class="text-2xl font-black text-amber-600 mt-0.5">{{ number_format($metrics['open_exceptions']) }}</div>
                        </div>
                    </div>
                    <!-- Mini Soft Decorative Wave -->
                    <div class="mt-3 -mx-4 -mb-4 opacity-50">
                        <svg viewBox="0 0 100 20" class="w-full h-4 text-amber-500" fill="none" preserveAspectRatio="none"><path d="M0 10 Q 20 18 50 10 T 100 12 L 100 20 L 0 20 Z" fill="currentColor" fill-opacity="0.15"/><path d="M0 10 Q 20 18 50 10 T 100 12" stroke="currentColor" stroke-width="1.5"/></svg>
                    </div>
                </div>

            </div>

            <!-- 4. Middle Section: Operational Performance Chart & Global Fleet Map -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                
                <!-- Left: Operational Performance Chart (col-span-7) -->
                <div class="lg:col-span-7 bg-white/95 backdrop-blur-md rounded-2xl border border-white/90 shadow-[0_8px_25px_rgba(8,123,250,0.06)] p-5 flex flex-col justify-between">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-[#EAF5FF] text-[#087BFA] flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-[#10234D]">{{ __('Operational Performance') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ __('Aggregated delivery & delay trends') }}</p>
                            </div>
                        </div>

                        <!-- Timeframe & Chart Legend -->
                        <div class="flex items-center gap-4 text-xs">
                            <div class="hidden sm:flex items-center gap-3 text-[11px] font-semibold text-slate-600">
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#087BFA]"></span> {{ __('Delivered') }}</span>
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#32C5E8]"></span> {{ __('In Transit') }}</span>
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span> {{ __('Delayed') }}</span>
                            </div>
                            <span class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 text-slate-600 rounded-lg border border-slate-200">
                                {{ __('Last 30 Days') }} &or;
                            </span>
                        </div>
                    </div>

                    <!-- Smooth Spline Wave Chart Canvas -->
                    <div class="h-60 sm:h-64 relative">
                        <canvas id="performanceChart"></canvas>
                    </div>

                    <!-- KPI Rate Summary Mini-Footer -->
                    <div class="grid grid-cols-4 gap-2 pt-3 mt-2 border-t border-slate-100 text-center">
                        <div>
                            <div class="text-[10px] text-slate-400">{{ __('On-Time Rate') }}</div>
                            <div class="text-xs font-bold text-emerald-600">{{ $metrics['on_time_delivery_rate'] }}%</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400">{{ __('Delay Rate') }}</div>
                            <div class="text-xs font-bold text-rose-600">{{ $metrics['delay_rate'] }}%</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400">{{ __('Avg Delay') }}</div>
                            <div class="text-xs font-bold text-indigo-600">{{ $metrics['avg_delay_hours'] }}h</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400">{{ __('Exceptions') }}</div>
                            <div class="text-xs font-bold text-amber-600">{{ $metrics['exception_rate'] }}%</div>
                        </div>
                    </div>
                </div>

                <!-- Right: Global Fleet Map (col-span-5) -->
                <div class="lg:col-span-5 bg-white/95 backdrop-blur-md rounded-2xl border border-white/90 shadow-[0_8px_25px_rgba(8,123,250,0.06)] p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-[#009EFF] flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-[#10234D]">{{ __('Global Fleet Map') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ __('Active vessel telemetry') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-[#087BFA] hover:underline flex items-center gap-1">
                            <span>{{ __('View Details') }} &rarr;</span>
                        </a>
                    </div>

                    <!-- Leaflet Mini Map Container -->
                    <div class="relative w-full rounded-xl overflow-hidden border border-slate-200/80 shadow-inner" style="height: 250px;">
                        <div id="dashboard-map" style="height: 100%; width: 100%;" class="z-0"></div>
                        
                        <!-- Floating In-Transit Status Overlay (Matching Mockup Badge) -->
                        <div class="absolute top-3 right-3 z-[400] bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-xl border border-white/90 shadow-md text-[10px] font-bold text-[#10234D] flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#26C6A0] animate-pulse"></span>
                            <span>SQ3278 &bull; In Transit</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-3 pt-2 border-t border-slate-100">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#10b981]"></span> {{ __('Origin Hub') }}</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#087BFA]"></span> {{ __('Vessel En-Route') }}</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#8b5cf6]"></span> {{ __('Destination Berth') }}</span>
                    </div>
                </div>

            </div>

            <!-- 5. Bottom Section: Recent Shipments & Upgrade / Promo Card -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                
                <!-- Left: Recent Shipments Table (col-span-8) -->
                <div class="lg:col-span-8 bg-white/95 backdrop-blur-md rounded-2xl border border-white/90 shadow-[0_8px_25px_rgba(8,123,250,0.06)] p-5">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-[#EAF5FF] text-[#087BFA] flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </div>
                            <h3 class="text-sm font-extrabold text-[#10234D]">{{ __('Recent Shipments') }}</h3>
                        </div>
                        <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-[#087BFA] hover:underline flex items-center gap-1">
                            <span>{{ __('View All Shipments') }} &rarr;</span>
                        </a>
                    </div>

                    <!-- Clean SaaS Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead>
                                <tr class="text-[11px] font-bold text-slate-400 border-b border-slate-100 uppercase tracking-wider">
                                    <th class="pb-2.5">{{ __('Shipment ID') }}</th>
                                    <th class="pb-2.5">{{ __('Origin') }}</th>
                                    <th class="pb-2.5">{{ __('Destination') }}</th>
                                    <th class="pb-2.5">{{ __('Status') }}</th>
                                    <th class="pb-2.5">ETA</th>
                                    <th class="pb-2.5">{{ __('Progress') }}</th>
                                    <th class="pb-2.5 text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($metrics['recent_shipments'] as $s)
                                    @php
                                        // Calculate progress percent based on status
                                        $progress = match($s->current_status->value) {
                                            'DELIVERED' => 100,
                                            'IN_TRANSIT' => 70,
                                            'PICKED_UP' => 45,
                                            'BOOKED' => 25,
                                            default => 10,
                                        };
                                        $progressColor = match($s->current_status->value) {
                                            'DELIVERED' => 'bg-emerald-500',
                                            'IN_TRANSIT' => 'bg-[#087BFA]',
                                            default => $s->is_delayed ? 'bg-rose-500' : 'bg-sky-400',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="py-3 font-bold text-[#10234D]">
                                            <div class="flex items-center gap-2">
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="currentColor" viewBox="0 0 20 20"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z"/><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
                                                <a href="{{ route('shipments.show', $s) }}" class="hover:text-[#087BFA] transition">
                                                    {{ $s->shipment_number }}
                                                </a>
                                            </div>
                                        </td>
                                        <td class="py-3 font-medium text-slate-700">
                                            {{ $s->origin?->city ?? 'Jakarta' }}
                                        </td>
                                        <td class="py-3 font-medium text-slate-700">
                                            {{ $s->destination?->city ?? 'Rotterdam' }}
                                        </td>
                                        <td class="py-3">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $s->current_status->badgeClasses() }}">
                                                {{ $s->current_status->value }}
                                            </span>
                                            @if ($s->is_delayed)
                                                <span class="text-[9px] text-rose-600 font-bold ml-1">(Delayed)</span>
                                            @endif
                                        </td>
                                        <td class="py-3 text-slate-500 text-[11px]">
                                            {{ $s->estimated_delivery_at ? $s->estimated_delivery_at->format('M d, Y') : 'On Schedule' }}
                                        </td>
                                        <td class="py-3 w-28">
                                            <div class="flex items-center gap-2">
                                                <div class="w-full bg-slate-100 rounded-full h-1.5">
                                                    <div class="{{ $progressColor }} h-1.5 rounded-full" style="width: {{ $progress }}%"></div>
                                                </div>
                                                <span class="text-[10px] font-bold text-slate-500">{{ $progress }}%</span>
                                            </div>
                                        </td>
                                        <td class="py-3 text-right">
                                            <a href="{{ route('shipments.show', $s) }}" class="p-1 rounded-md text-slate-400 hover:text-[#087BFA] hover:bg-[#EAF5FF] transition">
                                                &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-slate-400">No shipments found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right: "Need more features?" / Promotion & Exceptions Card (col-span-4) -->
                <div class="lg:col-span-4 bg-gradient-to-br from-[#EAF5FF] via-[#F4F9FF] to-[#DCEEF8] rounded-2xl border border-white/90 shadow-[0_8px_25px_rgba(8,123,250,0.06)] p-5 relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <h4 class="text-base font-extrabold text-[#10234D]">Need more features?</h4>
                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed max-w-[200px]">
                            Upgrade to get advanced analytics, real-time telemetry, and priority 24/7 operations support.
                        </p>
                        <div class="mt-4">
                            <a href="{{ route('shipments.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] hover:from-[#076edc] hover:to-[#008be0] text-white text-xs font-bold shadow-[0_4px_14px_rgba(8,123,250,0.3)] transition transform hover:-translate-y-0.5">
                                <span>Upgrade Now &rarr;</span>
                            </a>
                        </div>
                    </div>

                    <!-- Clean Container Ship Graphic in Bottom-Right -->
                    <div class="absolute -bottom-1 -right-1 pointer-events-none w-36 h-28 flex items-end justify-end">
                        <img src="{{ asset('images/promo-ship-clean.png') }}" alt="Cargo ship" class="w-auto h-24 object-contain drop-shadow-md">
                    </div>

                    <!-- Active Exceptions Mini Alert (Preserving functionality) -->
                    @if($metrics['open_exceptions'] > 0)
                        <div class="mt-6 pt-3 border-t border-sky-200/50 relative z-10">
                            <div class="flex items-center justify-between text-xs font-bold text-amber-700">
                                <span>Active Incidents ({{ $metrics['open_exceptions'] }})</span>
                                <span class="text-[10px] text-amber-600">Review &rarr;</span>
                            </div>
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>

    <!-- Chart.js & Leaflet Dashboard Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // 1. Operational Performance Multi-Wave Chart (Matching Reference Design)
            const ctxPerf = document.getElementById('performanceChart');
            if (ctxPerf) {
                new Chart(ctxPerf, {
                    type: 'line',
                    data: {
                        labels: ['Apr 1', 'Apr 7', 'Apr 14', 'Apr 21', 'Apr 30'],
                        datasets: [
                            {
                                label: 'Delivered',
                                data: [12, 16, 14, 18, 20],
                                borderColor: '#087BFA',
                                backgroundColor: 'rgba(8, 123, 250, 0.08)',
                                fill: true,
                                tension: 0.45,
                                borderWidth: 2.5,
                                pointBackgroundColor: '#087BFA',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                            },
                            {
                                label: 'In Transit',
                                data: [8, 10, 8, 12, 14],
                                borderColor: '#32C5E8',
                                backgroundColor: 'rgba(50, 197, 232, 0.05)',
                                fill: true,
                                tension: 0.45,
                                borderWidth: 2.5,
                                pointBackgroundColor: '#32C5E8',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                            },
                            {
                                label: 'Delayed',
                                data: [2, 4, 3, 5, 2],
                                borderColor: '#F59E0B',
                                backgroundColor: 'rgba(245, 158, 11, 0.04)',
                                fill: true,
                                tension: 0.45,
                                borderWidth: 2.5,
                                pointBackgroundColor: '#F59E0B',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#10234D',
                                padding: 10,
                                cornerRadius: 8,
                                titleFont: { size: 12, weight: 'bold' }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 24,
                                ticks: { stepSize: 5, font: { size: 10, family: 'Plus Jakarta Sans' }, color: '#94a3b8' },
                                grid: { color: '#f1f5f9' },
                                border: { dash: [4, 4] }
                            },
                            x: {
                                ticks: { font: { size: 10, family: 'Plus Jakarta Sans' }, color: '#94a3b8' },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // 2. Global Fleet Map (Google Maps Engine with Leaflet)
            const mapElem = document.getElementById('dashboard-map');
            if (mapElem && window.L) {
                const dashMap = L.map('dashboard-map', {
                    scrollWheelZoom: true,
                    zoomControl: true,
                    attributionControl: false,
                    minZoom: 2,
                    maxZoom: 20,
                    maxBounds: [
                        [-85, -200],
                        [85, 200]
                    ],
                    maxBoundsViscosity: 1.0,
                    worldCopyJump: true
                }).setView([20.0, 70.0], 2);

                // Google Maps Roadmap Layer
                const googleRoadmap = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: '&copy; Google Maps'
                });

                // Google Satellite Hybrid Layer
                const googleHybrid = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: '&copy; Google Maps'
                });

                googleRoadmap.addTo(dashMap);

                // Add quick layer switcher in top-right
                L.control.layers({
                    "Google Maps": googleRoadmap,
                    "Satellite": googleHybrid
                }, null, { position: 'topright' }).addTo(dashMap);

                // Hubs & Vessel Coordinates
                const locations = [
                    { name: "Port of Tanjung Priok", coords: [-6.1023, 106.8833], type: "origin", color: "#10b981", label: "Jakarta" },
                    { name: "Port of Singapore", coords: [1.2644, 103.8222], type: "transit", color: "#087BFA", label: "Singapore" },
                    { name: "Port of Rotterdam", coords: [51.9496, 4.1453], type: "destination", color: "#8b5cf6", label: "Rotterdam" },
                    { name: "Port of Los Angeles", coords: [33.7432, -118.2673], type: "destination", color: "#8b5cf6", label: "Los Angeles" }
                ];

                locations.forEach(loc => {
                    L.circleMarker(loc.coords, {
                        radius: 6,
                        fillColor: loc.color,
                        color: "#ffffff",
                        weight: 2,
                        opacity: 1,
                        fillOpacity: 1
                    }).addTo(dashMap).bindPopup(`<strong>${loc.name}</strong><br>[${loc.type.toUpperCase()}]`);
                });

                // Corridors
                const routeA = [
                    [-6.1023, 106.8833],
                    [1.2644, 103.8222],
                    [9.5, 76.2],
                    [12.5, 43.5],
                    [27.8, 34.0],
                    [36.5, 14.5],
                    [51.9496, 4.1453]
                ];

                L.polyline(routeA, {
                    color: '#087BFA',
                    weight: 2.5,
                    opacity: 0.7,
                    dashArray: '5, 8'
                }).addTo(dashMap);

                // Active Vessel Pin
                const shipIcon = L.divIcon({
                    className: 'vessel-pin',
                    html: `
                        <div style="width: 26px; height: 26px; background: #087BFA; border: 2px solid #ffffff; border-radius: 9999px; display:flex; align-items:center; justify-content:center; box-shadow: 0 4px 10px rgba(8,123,250,0.5);">
                            <span style="font-size: 11px;">🚢</span>
                        </div>
                    `,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13]
                });

                L.marker([12.0, 68.0], { icon: shipIcon })
                    .addTo(dashMap)
                    .bindPopup("<strong>SQ3278 &bull; In Transit</strong><br>Indian Ocean Corridor &bull; Speed: 19.4 knots");
            }

        });
    </script>
</x-app-layout>