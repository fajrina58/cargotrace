<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="CargoTrace — Global Shipment Visibility & Tracking Platform. Monitor end-to-end cargo milestones, route timelines, and real-time operational exceptions.">

        <title>CargoTrace • Global Shipment Visibility & Tracking Platform</title>

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

        <!-- Leaflet Assets (Slide 09) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            body {
                font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
            .leaflet-popup-content-wrapper {
                border-radius: 16px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            }
        </style>
    </head>
    <body class="bg-gradient-to-b from-[#EFF8FF] via-[#F4F9FF] to-white min-h-screen text-slate-800 antialiased flex flex-col justify-between selection:bg-sky-500 selection:text-white">

        <!-- Top Header & Navigation Bar -->
        <header class="w-full bg-white/70 backdrop-blur-md sticky top-0 z-40 border-b border-sky-100/60 shadow-[0_2px_15px_-3px_rgba(0,120,255,0.04)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-3">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="CargoTrace Logo" class="w-9 h-9 object-contain">
                    <div class="flex items-baseline space-x-2">
                        <span class="text-xl font-extrabold text-[#0B1B3D] tracking-tight">Cargo<span class="text-[#00A3FF]">Trace</span></span>
                        <span class="text-sky-300 font-bold">&bull;</span>
                        <span class="hidden sm:inline-block text-xs md:text-sm font-medium text-slate-500">Global Shipment Visibility</span>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-600">
                    <a href="#features" class="hover:text-sky-600 transition">Features</a>
                    <a href="#live-map" class="hover:text-sky-600 transition flex items-center gap-1.5">
                        <span>Live Radar Map</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    </a>
                    <a href="#api" class="hover:text-sky-600 transition">API & Docs</a>
                    <a href="#about" class="hover:text-sky-600 transition">About Platform</a>
                </nav>

                <!-- Auth Actions -->
                <div class="flex items-center space-x-4">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}"
                               class="inline-flex items-center px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-sky-600/20 transition duration-150">
                                <span>Go to Dashboard</span>
                                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="text-sm font-semibold text-slate-700 hover:text-sky-600 px-3 py-2 transition">
                                Log in
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center px-4 sm:px-5 py-2 sm:py-2.5 bg-[#00A3FF] hover:bg-sky-500 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-sky-400/25 transition duration-150 transform hover:-translate-y-0.5">
                                    Register
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-grow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12 lg:pt-12 lg:pb-16">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    
                    <!-- Left Hero Content -->
                    <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                        
                        <!-- Project Badge (Omit 'UAS' per instruction) -->
                        <div class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide uppercase bg-sky-100/80 text-sky-800 border border-sky-200 shadow-sm">
                            <span class="mr-1.5">🎉</span>
                            <span>Final Project &bull; Web Programming 2</span>
                        </div>

                        <!-- Main Headline -->
                        <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-black text-[#0B1B3D] tracking-tight leading-[1.15]">
                            Global Shipment Visibility<br class="hidden sm:inline" />
                            <span class="text-[#0052CC]">& Tracking Platform</span>
                        </h1>

                        <!-- Subtitle -->
                        <p class="text-base sm:text-lg text-slate-600 max-w-xl mx-auto lg:mx-0 leading-relaxed font-normal">
                            The modern software platform to track global shipments, view route timelines, and manage exceptions in real-time.
                        </p>

                        <!-- Track Your Shipment Card -->
                        <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-xl shadow-sky-900/5 border border-sky-100 max-w-xl mx-auto lg:mx-0 text-left">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-3 flex items-center">
                                <span>Track Your Shipment</span>
                            </h2>
                            <form action="{{ route('shipments.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                                <div class="relative flex-1">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                    <input type="text"
                                           name="keyword"
                                           placeholder="Enter Shipment or Reference Number (e.g., TRK-884920)"
                                           class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                                </div>
                                <button type="submit"
                                        class="inline-flex items-center justify-center px-5 py-2.5 bg-[#00A3FF] hover:bg-sky-500 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-sky-400/25 transition shrink-0 transform hover:-translate-y-0.5">
                                    <span>Track Cargo</span>
                                    <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Right Hero Visual (3D Isometric Artwork) -->
                    <div class="lg:col-span-5 flex justify-center lg:justify-end">
                        <div class="relative w-full max-w-md lg:max-w-none">
                            <img src="{{ asset('images/hero-illustration.png') }}"
                                 alt="CargoTrace 3D Logistics Visualization"
                                 class="w-full h-auto drop-shadow-xl rounded-2xl transform hover:scale-[1.02] transition duration-500 object-contain">
                        </div>
                    </div>
                </div>

                <!-- Bottom 3 Feature Cards (Slide 09, Slide 10, Slide 12) -->
                <div id="features" class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-10 sm:pt-14">
                    
                    <!-- Card 1: Interactive Maps -->
                    <a href="#live-map" class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-300 transition duration-200 group">
                        <img src="{{ asset('images/card-map.png') }}" alt="Interactive Maps Icon" class="w-12 h-12 rounded-xl object-contain shrink-0 group-hover:scale-105 transition">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-sky-600 transition">Interactive Maps</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Leaflet &amp; OSM integration with live checkpoints</p>
                        </div>
                    </a>

                    <!-- Card 2: Delay & Exception Alerts -->
                    <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-200 transition duration-200">
                        <img src="{{ asset('images/card-alert.png') }}" alt="Delay & Exception Alerts Icon" class="w-12 h-12 rounded-xl object-contain shrink-0">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Delay &amp; Exception Alerts</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Automatic trigger status and alerts</p>
                        </div>
                    </div>

                    <!-- Card 3: Developer-Ready REST API -->
                    <a href="{{ url('/docs/API.md') }}" target="_blank" class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-200 transition duration-200">
                        <img src="{{ asset('images/card-api.png') }}" alt="Developer-Ready REST API Icon" class="w-12 h-12 rounded-xl object-contain shrink-0">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Developer-Ready REST API</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Manage carriers, locations, and trace logs</p>
                        </div>
                    </a>

                </div>

                <!-- ════════════════════════════════════════════════════════════════ -->
                <!-- LIVE GLOBAL CARGO FLEET & INTERACTIVE ROUTE MAP (Slide 09) -->
                <!-- ════════════════════════════════════════════════════════════════ -->
                <section id="live-map" class="mt-16 pt-6">
                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sky-100 shadow-xl shadow-sky-900/5">
                        
                        <!-- Map Header -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                            <div>
                                <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200 mb-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-2"></span>
                                    <span>Live Transit Radar &bull; Slide 09</span>
                                </div>
                                <h2 class="text-2xl sm:text-3xl font-black text-[#0B1B3D] tracking-tight">
                                    Interactive Global Fleet &amp; Route Map
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-2xl leading-relaxed">
                                    Live visualization of international container corridors powered by Leaflet.js and OpenStreetMap. Click on active vessel markers or logistics hubs to inspect live coordinates, transit speeds, and weather conditions.
                                </p>
                            </div>

                            <!-- Live Counters -->
                            <div class="flex items-center gap-3 shrink-0">
                                <div class="px-4 py-2.5 bg-sky-50 rounded-2xl border border-sky-100 text-center">
                                    <div class="text-[10px] font-bold uppercase text-sky-600 tracking-wider">Major Hubs</div>
                                    <div class="text-lg font-black text-slate-800">5 Ports</div>
                                </div>
                                <div class="px-4 py-2.5 bg-emerald-50 rounded-2xl border border-emerald-100 text-center">
                                    <div class="text-[10px] font-bold uppercase text-emerald-600 tracking-wider">Active Fleets</div>
                                    <div class="text-lg font-black text-emerald-700">3 Vessels</div>
                                </div>
                            </div>
                        </div>

                        <!-- Leaflet Canvas Container -->
                        <div class="relative w-full rounded-2xl overflow-hidden border border-slate-200 shadow-inner">
                            <div id="homepage-map" style="height: 480px; width: 100%; min-height: 400px;" class="w-full z-0"></div>
                        </div>

                        <!-- Map Legend & Attribution (Slide 09 Compliance) -->
                        <div class="flex flex-wrap items-center justify-between gap-4 mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500">
                            <div class="flex items-center gap-5 flex-wrap">
                                <span class="flex items-center gap-1.5 font-medium">
                                    <span class="w-3.5 h-3.5 rounded-full bg-[#10b981] border-2 border-white inline-block shadow-sm"></span> Origin Hub (Jakarta)
                                </span>
                                <span class="flex items-center gap-1.5 font-medium">
                                    <span class="w-3.5 h-3.5 rounded-full bg-[#00A3FF] border-2 border-white inline-block shadow-sm"></span> In-Transit Vessel
                                </span>
                                <span class="flex items-center gap-1.5 font-medium">
                                    <span class="w-3.5 h-3.5 rounded-full bg-[#8b5cf6] border-2 border-white inline-block shadow-sm"></span> Destination Port (Rotterdam/LA)
                                </span>
                                <span class="flex items-center gap-1.5 font-medium">
                                    <span class="w-3.5 h-3.5 rounded-full bg-[#ef4444] border-2 border-white inline-block shadow-sm"></span> Operational Incident
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-400">
                                OpenStreetMap &bull; Leaflet.js Engine &bull; Tile data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" class="text-sky-600 hover:underline">OpenStreetMap</a> contributors
                            </div>
                        </div>

                    </div>
                </section>

            </div>
        </main>

        <!-- Footer -->
        <footer class="w-full border-t border-sky-100 bg-white/80 py-6 text-center text-xs text-slate-400">
            <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div>
                    &copy; {{ date('Y') }} <span class="font-semibold text-slate-600">CargoTrace</span> &bull; Global Shipment Visibility & Tracking Platform
                </div>
                <div class="flex items-center space-x-4 text-slate-500">
                    <a href="{{ route('login') }}" class="hover:text-sky-600 transition">Operator Portal</a>
                    <span>&bull;</span>
                    <a href="{{ route('login') }}" class="hover:text-sky-600 transition">Customer Tracking</a>
                    <span>&bull;</span>
                    <span class="text-slate-400">All rights reserved.</span>
                </div>
            </div>
        </footer>

        <!-- Leaflet Map Setup Script -->
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const mapElement = document.getElementById('homepage-map');
                if (!mapElement || !window.L) return;

                // Center view around Indian Ocean / Maritime Silk Route
                const map = L.map('homepage-map', {
                    scrollWheelZoom: false,
                    zoomControl: true
                }).setView([15.0, 75.0], 3);

                // Add OpenStreetMap tile layer (Slide 09 compliance)
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 18,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);

                // 1. Logistics Hubs Data (From Database)
                const ports = [
                    {
                        name: "Port of Tanjung Priok",
                        code: "IDTPK",
                        city: "Jakarta Utara",
                        country: "Indonesia",
                        coords: [-6.1023, 106.8833],
                        type: "origin",
                        color: "#10b981",
                        role: "Southeast Asia Origin Hub"
                    },
                    {
                        name: "Port of Singapore",
                        code: "SGSIN",
                        city: "Singapore",
                        country: "Singapore",
                        coords: [1.2644, 103.8222],
                        type: "transshipment",
                        color: "#00A3FF",
                        role: "Global Transshipment Gateway"
                    },
                    {
                        name: "Port of Rotterdam",
                        code: "NLRTM",
                        city: "Rotterdam",
                        country: "Netherlands",
                        coords: [51.9496, 4.1453],
                        type: "destination",
                        color: "#8b5cf6",
                        role: "European Union Main Berth"
                    },
                    {
                        name: "Port of Los Angeles",
                        code: "USLAX",
                        city: "San Pedro",
                        country: "United States",
                        coords: [33.7432, -118.2673],
                        type: "destination",
                        color: "#6366f1",
                        role: "North America West Coast Hub"
                    },
                    {
                        name: "Soekarno-Hatta Cargo Terminal",
                        code: "IDCGK",
                        city: "Tangerang",
                        country: "Indonesia",
                        coords: [-6.1275, 106.6558],
                        type: "air_hub",
                        color: "#f59e0b",
                        role: "International Air Freight Terminal"
                    }
                ];

                // Plot Ports on Map
                ports.forEach(port => {
                    const marker = L.circleMarker(port.coords, {
                        radius: 8,
                        fillColor: port.color,
                        color: "#ffffff",
                        weight: 2,
                        opacity: 1,
                        fillOpacity: 0.95
                    }).addTo(map);

                    marker.bindPopup(`
                        <div style="font-family: inherit; padding: 2px;">
                            <span style="display:inline-block; font-size: 10px; font-weight: 700; color: ${port.color}; background: #f0f7ff; padding: 2px 8px; border-radius: 9999px; margin-bottom: 4px;">
                                [${port.code}] ${port.type.toUpperCase()}
                            </span>
                            <div style="font-size: 13px; font-weight: 800; color: #0B1B3D;">${port.name}</div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">${port.city}, ${port.country}</div>
                            <div style="font-size: 11px; color: #0284c7; font-weight: 600; margin-top: 4px;">Role: ${port.role}</div>
                        </div>
                    `);
                });

                // 2. Shipping Corridors (Polylines)
                // Route A: Jakarta -> Singapore -> Suez Canal -> Rotterdam (Group A Scenario)
                const routeEurope = [
                    [-6.1023, 106.8833], // Tanjung Priok
                    [1.2644, 103.8222],  // Singapore
                    [5.95, 95.25],       // Andaman Sea Exit
                    [9.5, 76.2],         // Arabian Sea
                    [12.5, 43.5],        // Bab-el-Mandeb
                    [27.8, 34.0],        // Red Sea / Suez Approach
                    [36.5, 14.5],        // Mediterranean
                    [36.1, -5.3],        // Gibraltar
                    [48.5, -4.5],        // English Channel Approach
                    [51.9496, 4.1453]    // Rotterdam
                ];

                L.polyline(routeEurope, {
                    color: '#00A3FF',
                    weight: 3,
                    opacity: 0.85,
                    dashArray: '6, 8',
                    lineJoin: 'round'
                }).addTo(map);

                // Route B: Singapore -> Malacca Strait -> Indian Ocean
                const routePacific = [
                    [1.2644, 103.8222],  // Singapore
                    [12.0, 114.0],       // South China Sea
                    [22.3, 120.5],       // Luzon Strait
                    [32.0, 150.0],       // North Pacific Corridor
                    [33.7432, -118.2673] // Los Angeles
                ];

                L.polyline(routePacific, {
                    color: '#8b5cf6',
                    weight: 2.5,
                    opacity: 0.7,
                    dashArray: '4, 8'
                }).addTo(map);

                // 3. Active Cargo Vessels (Live Sim)
                const activeVessels = [
                    {
                        name: "Maersk Mc-Kinney Møller",
                        shipment: "CT-2026-0001",
                        carrier: "Maersk Line (MAEU)",
                        coords: [10.2, 74.5], // Indian Ocean
                        status: "IN_TRANSIT",
                        speed: "19.4 knots",
                        cargo: "High-Tech Electronics & Machinery",
                        destination: "Port of Rotterdam",
                        delay: "On Schedule (0h delay)",
                        icon: "🚢"
                    },
                    {
                        name: "Ever Given",
                        shipment: "CT-2026-0002",
                        carrier: "Evergreen Marine (EGLV)",
                        coords: [24.5, 138.0], // West Pacific
                        status: "IN_TRANSIT",
                        speed: "18.2 knots",
                        cargo: "Automotive Precision Parts",
                        destination: "Port of Los Angeles",
                        delay: "On Schedule",
                        icon: "🚢"
                    },
                    {
                        name: "CMA CGM Jacques Saadé",
                        shipment: "CT-2026-0003",
                        carrier: "DHL Global Forwarding",
                        coords: [3.4, 100.8], // Malacca Strait
                        status: "PICKED_UP",
                        speed: "14.1 knots",
                        cargo: "Pharmaceutical Cold-Chain Supplies",
                        destination: "Port of Singapore",
                        delay: "Customs Inspection Cleared",
                        icon: "⚓"
                    }
                ];

                activeVessels.forEach(vessel => {
                    // Custom HTML Icon for Vessel
                    const shipIcon = L.divIcon({
                        className: 'vessel-marker',
                        html: `
                            <div style="position: relative; display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; background: #00A3FF; border: 2.5px solid #ffffff; border-radius: 9999px; box-shadow: 0 4px 12px rgba(0, 163, 255, 0.45); cursor: pointer;">
                                <span style="font-size: 15px; line-height: 1;">${vessel.icon}</span>
                                <span style="position: absolute; top: -2px; right: -2px; width: 10px; height: 10px; background: #10b981; border: 2px solid #ffffff; border-radius: 9999px;"></span>
                            </div>
                        `,
                        iconSize: [34, 34],
                        iconAnchor: [17, 17]
                    });

                    const vesselMarker = L.marker(vessel.coords, { icon: shipIcon }).addTo(map);

                    vesselMarker.bindPopup(`
                        <div style="font-family: inherit; min-width: 210px; padding: 2px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                <span style="font-size: 9px; font-weight: 800; background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 6px;">
                                    ${vessel.status}
                                </span>
                                <span style="font-size: 10px; font-weight: 700; color: #10b981;">
                                    ${vessel.speed}
                                </span>
                            </div>
                            <div style="font-size: 13px; font-weight: 800; color: #0B1B3D;">${vessel.name}</div>
                            <div style="font-size: 11px; font-mono; color: #0284c7; font-weight: 600;">Tracking: ${vessel.shipment}</div>
                            <div style="font-size: 11px; color: #475569; margin-top: 4px;"><strong>Carrier:</strong> ${vessel.carrier}</div>
                            <div style="font-size: 11px; color: #475569;"><strong>Cargo:</strong> ${vessel.cargo}</div>
                            <div style="font-size: 11px; color: #475569;"><strong>Destination:</strong> ${vessel.destination}</div>
                            <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 10px; color: #16a34a; font-weight: 600;">&bull; ${vessel.delay}</span>
                                <a href="{{ route('login') }}" style="font-size: 10px; font-weight: 700; color: #00A3FF; text-decoration: none;">Track &rarr;</a>
                            </div>
                        </div>
                    `);
                });
            });
        </script>

    </body>
</html>
