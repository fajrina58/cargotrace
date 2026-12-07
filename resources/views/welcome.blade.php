<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @production
            <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
        @endproduction
        <meta name="description" content="CargoTrace — Global Shipment Visibility & Tracking Platform. Monitor end-to-end cargo milestones, route timelines, and real-time operational exceptions.">

        <title>CargoTrace • Global Shipment Visibility & Tracking Platform</title>

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/cargotrace-logo-clean.png') }}">

        <!-- Fonts: Plus Jakarta Sans (Modern SaaS Typography) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

        <!-- Leaflet Assets (Slide 09) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            body {
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
            .leaflet-popup-content-wrapper {
                border-radius: 16px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            }
        </style>
    </head>
    <body class="bg-gradient-to-b from-[#D8EBFD] via-[#EBF4FD] to-[#F4F9FF] min-h-screen text-slate-800 antialiased flex flex-col justify-between selection:bg-[#087BFA] selection:text-white relative overflow-x-hidden">

        <!-- Top Header & Floating Capsule Navigation Bar -->
        <header class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-2 sticky top-0 z-50">
            <div class="bg-white/85 backdrop-blur-xl rounded-full px-5 sm:px-7 py-3 border border-white/90 shadow-[0_10px_30px_-5px_rgba(8,123,250,0.1)] flex items-center justify-between transition-all duration-300">
                
                <!-- Left Brand & Navigation Links -->
                <div class="flex items-center">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                        <img src="{{ asset('images/cargotrace-logo-clean.png') }}" alt="CargoTrace Logo" class="w-8 h-8 object-contain transform group-hover:scale-105 transition-transform duration-300">
                        <span class="text-xl font-extrabold text-[#10234D] tracking-tight">CargoTrace</span>
                    </a>
                    
                    <div class="h-4 w-[1px] bg-slate-300 mx-5 hidden md:block"></div>

                    <!-- Navigation Links -->
                    <nav class="hidden md:flex items-center space-x-7 text-sm font-semibold text-slate-700">
                        <a href="#features" class="hover:text-[#087BFA] transition-colors">Features</a>
                        <a href="#live-map" class="hover:text-[#087BFA] transition-colors flex items-center gap-1.5">
                            <span>Live Radar Map</span>
                            <span class="w-2 h-2 rounded-full bg-[#26C6A0] shadow-[0_0_8px_#26C6A0] animate-pulse"></span>
                        </a>
                        <a href="{{ url('/docs/API.md') }}" target="_blank" class="hover:text-[#087BFA] transition-colors">API &amp; Docs</a>
                        <a href="#about" class="hover:text-[#087BFA] transition-colors">About Platform</a>
                    </nav>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center space-x-3 sm:space-x-4">
                    <!-- Sun / Theme Pill -->
                    <button type="button" aria-label="Theme mode" class="w-9 h-9 rounded-full bg-white/90 border border-slate-200/80 flex items-center justify-center text-slate-600 hover:text-[#087BFA] shadow-sm transition">
                        <svg class="w-4 h-4 text-[#009EFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </button>

                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] text-white font-bold text-xs sm:text-sm shadow-[0_6px_20px_rgba(8,123,250,0.35)] hover:shadow-[0_8px_25px_rgba(8,123,250,0.45)] transition transform hover:-translate-y-0.5">
                                <span>Dashboard &rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="text-sm font-bold text-[#10234D] hover:text-[#087BFA] px-2 transition">
                                Log In
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] text-white font-bold text-xs sm:text-sm shadow-[0_6px_20px_rgba(8,123,250,0.35)] hover:shadow-[0_8px_25px_rgba(8,123,250,0.45)] transition transform hover:-translate-y-0.5">
                                    <span>Register &rarr;</span>
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-grow relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-3 pb-6 lg:pt-6 lg:pb-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    
                    <!-- Left Hero Content (lg:col-span-7) -->
                    <div class="lg:col-span-7 space-y-5 text-center lg:text-left z-10">
                        
                        <!-- Project Badge -->
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide uppercase bg-[#EAF5FF] text-[#087BFA] border border-[#BAE6FD] shadow-sm">
                            <svg class="w-3.5 h-3.5 text-[#087BFA]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd" /></svg>
                            <span>FINAL PROJECT &bull; WEB PROGRAMMING 2</span>
                        </div>

                        <!-- Main Headline -->
                        <h1 class="text-3xl sm:text-4xl lg:text-5xl xl:text-[54px] font-extrabold text-[#10234D] tracking-tight leading-[1.12]">
                            Global Shipment Visibility<br class="hidden sm:inline" />
                            &amp; <span class="text-[#087BFA]">Tracking</span> Platform
                        </h1>

                        <!-- Subtitle -->
                        <p class="text-sm sm:text-base lg:text-lg text-slate-600 max-w-lg leading-relaxed font-normal mx-auto lg:mx-0">
                            The modern software platform to track global shipments, view route timelines, and manage exceptions in real-time.
                        </p>

                        <!-- Long Capsule Search Bar -->
                        <div class="pt-1 w-full max-w-xl mx-auto lg:mx-0">
                            <form action="{{ route('shipments.index') }}" method="GET" class="w-full bg-white rounded-full shadow-[0_8px_25px_rgba(8,123,250,0.12)] border border-white/90 p-1.5 flex items-center transition hover:shadow-[0_12px_32px_rgba(8,123,250,0.18)]">
                                <div class="pl-3.5 pr-1.5 text-slate-400 shrink-0">
                                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                                <input type="text"
                                       name="search"
                                       placeholder="Enter Shipment or Reference Number (e.g., TRK-123456)"
                                       class="flex-1 min-w-0 bg-transparent border-none focus:outline-none focus:ring-0 text-xs sm:text-sm text-slate-800 placeholder-slate-400 font-medium py-2 sm:py-2.5 px-2">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-5 sm:px-6 py-2.5 sm:py-3 rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] hover:from-[#076edc] hover:to-[#008be0] text-white text-xs sm:text-sm font-bold shadow-[0_4px_16px_rgba(8,123,250,0.35)] hover:shadow-[0_6px_20px_rgba(8,123,250,0.45)] transition shrink-0 whitespace-nowrap transform hover:scale-[1.02]">
                                    <svg class="w-4 h-4 transform -rotate-45" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"/></svg>
                                    <span>Track Cargo &rarr;</span>
                                </button>
                            </form>
                        </div>

                        <!-- 3 Trust / Feature Badges -->
                        <div class="flex items-center justify-center lg:justify-start flex-wrap gap-3 sm:gap-4 text-xs font-semibold text-slate-700 pt-1">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#087BFA]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd" /></svg>
                                Real-Time Updates
                            </span>
                            <span class="text-slate-300">|</span>
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#26C6A0]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                Secure &amp; Reliable
                            </span>
                            <span class="text-slate-300">|</span>
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#32C5E8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><path stroke-width="2" d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                                Worldwide Coverage
                            </span>
                        </div>
                    </div>

                    <!-- Right Hero Visual: 100% Sharp & Complete 3D Illustration (lg:col-span-5) -->
                    <div class="lg:col-span-5 flex justify-center lg:justify-end relative">
                        <div class="w-full max-w-lg lg:max-w-none">
                            <img src="{{ asset('images/hero-cargotrace-3d.png') }}"
                                 alt="CargoTrace 3D Logistics Visualization"
                                 class="w-full h-auto object-contain select-none pointer-events-none drop-shadow-[0_12px_24px_rgba(8,123,250,0.12)]">
                        </div>
                    </div>
                </div>

                <!-- 4 Bottom Feature Cards Grid (Prompt Section 6) -->
                <div id="features" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 mt-6 sm:mt-8 relative z-10">
                    
                    <!-- Card 1: Live Radar Map -->
                    <a href="#live-map" class="bg-white/90 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl shadow-[0_8px_25px_-5px_rgba(8,123,250,0.08)] border border-white hover:border-[#009EFF]/40 hover:-translate-y-1 hover:shadow-[0_14px_30px_-5px_rgba(8,123,250,0.18)] transition-all duration-300 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#EAF5FF] border border-sky-100 flex items-center justify-center shrink-0 text-[#087BFA] group-hover:scale-105 transition-transform duration-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/><circle cx="12" cy="12" r="5" stroke-width="2"/><circle cx="12" cy="12" r="1" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-[#10234D] group-hover:text-[#087BFA] transition-colors leading-snug truncate">Live Radar Map</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug line-clamp-1">Monitor shipments in real-time across the globe.</p>
                            </div>
                        </div>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#EAF5FF] border border-sky-100 flex items-center justify-center text-[#087BFA] shrink-0 ml-2 group-hover:bg-[#087BFA] group-hover:text-white transition-all duration-300 shadow-sm">
                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    </a>

                    <!-- Card 2: Track Timeline -->
                    <a href="{{ route('shipments.index') }}" class="bg-white/90 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl shadow-[0_8px_25px_-5px_rgba(8,123,250,0.08)] border border-white hover:border-[#009EFF]/40 hover:-translate-y-1 hover:shadow-[0_14px_30px_-5px_rgba(8,123,250,0.18)] transition-all duration-300 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#EAF5FF] border border-sky-100 flex items-center justify-center shrink-0 text-[#009EFF] group-hover:scale-105 transition-transform duration-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="6" cy="12" r="3" stroke-width="2"/><circle cx="18" cy="6" r="3" stroke-width="2"/><circle cx="18" cy="18" r="3" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M8.7 10.7l6.6-3.4M8.7 13.3l6.6 3.4"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-[#10234D] group-hover:text-[#087BFA] transition-colors leading-snug truncate">Track Timeline</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug line-clamp-1">View detailed shipment progress and history.</p>
                            </div>
                        </div>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#EAF5FF] border border-sky-100 flex items-center justify-center text-[#009EFF] shrink-0 ml-2 group-hover:bg-[#009EFF] group-hover:text-white transition-all duration-300 shadow-sm">
                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    </a>

                    <!-- Card 3: Exception Alerts -->
                    <a href="{{ route('shipments.index') }}" class="bg-white/90 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl shadow-[0_8px_25px_-5px_rgba(8,123,250,0.08)] border border-white hover:border-[#009EFF]/40 hover:-translate-y-1 hover:shadow-[0_14px_30px_-5px_rgba(8,123,250,0.18)] transition-all duration-300 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#EAF5FF] border border-sky-100 flex items-center justify-center shrink-0 text-[#087BFA] group-hover:scale-105 transition-transform duration-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-[#10234D] group-hover:text-[#087BFA] transition-colors leading-snug truncate">Exception Alerts</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug line-clamp-1">Get notified of any shipment issues.</p>
                            </div>
                        </div>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#EAF5FF] border border-sky-100 flex items-center justify-center text-[#087BFA] shrink-0 ml-2 group-hover:bg-[#087BFA] group-hover:text-white transition-all duration-300 shadow-sm">
                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    </a>

                    <!-- Card 4: Powerful API -->
                    <a href="{{ url('/docs/API.md') }}" target="_blank" class="bg-white/90 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl shadow-[0_8px_25px_-5px_rgba(8,123,250,0.08)] border border-white hover:border-[#009EFF]/40 hover:-translate-y-1 hover:shadow-[0_14px_30px_-5px_rgba(8,123,250,0.18)] transition-all duration-300 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#EAF5FF] border border-sky-100 flex items-center justify-center shrink-0 text-[#009EFF] group-hover:scale-105 transition-transform duration-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-[#10234D] group-hover:text-[#087BFA] transition-colors leading-snug truncate">Powerful API</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug line-clamp-1">Integrate with your system with ease.</p>
                            </div>
                        </div>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#EAF5FF] border border-sky-100 flex items-center justify-center text-[#009EFF] shrink-0 ml-2 group-hover:bg-[#009EFF] group-hover:text-white transition-all duration-300 shadow-sm">
                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    </a>

                </div>

                <!-- Flowing Organic Decorative Waves (Prompt Section 7) -->
                <div class="w-full mt-6 sm:mt-8 overflow-hidden pointer-events-none -mb-4">
                    <img src="{{ asset('images/decorative-waves.svg') }}" alt="Wave ornament" class="w-full h-auto max-h-20 object-cover object-top opacity-70">
                </div>

                <!-- ════════════════════════════════════════════════════════════════ -->
                <!-- LIVE GLOBAL CARGO FLEET & INTERACTIVE ROUTE MAP (Slide 09) -->
                <!-- ════════════════════════════════════════════════════════════════ -->
                <section id="live-map" class="mt-12 pt-4">
                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sky-100 shadow-xl shadow-sky-900/5">
                        
                        <!-- Map Header -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                            <div>
                                <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200 mb-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-2"></span>
                                    <span>Live Transit Radar &bull; Slide 09</span>
                                </div>
                                <h2 class="text-2xl sm:text-3xl font-black text-[#10234D] tracking-tight">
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
                                    <span class="w-3.5 h-3.5 rounded-full bg-[#087BFA] border-2 border-white inline-block shadow-sm"></span> In-Transit Vessel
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
                    scrollWheelZoom: true,
                    zoomControl: true,
                    minZoom: 2,
                    maxZoom: 20,
                    maxBounds: [
                        [-85, -200],
                        [85, 200]
                    ],
                    maxBoundsViscosity: 1.0,
                    worldCopyJump: true
                }).setView([15.0, 75.0], 3);

                // Google Maps Roadmap Layer (Full city and street visibility)
                const googleRoadmap = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: '&copy; <a href="https://maps.google.com" target="_blank">Google Maps</a>'
                });

                // Google Satellite Hybrid Layer
                const googleHybrid = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: '&copy; <a href="https://maps.google.com" target="_blank">Google Maps</a>'
                });

                // OpenStreetMap Layer
                const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                });

                // Default to Google Maps
                googleRoadmap.addTo(map);

                // Add interactive layer switcher
                L.control.layers({
                    "Google Maps": googleRoadmap,
                    "Google Satellite": googleHybrid,
                    "OpenStreetMap": osmLayer
                }, null, { position: 'topright' }).addTo(map);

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
                        color: "#087BFA",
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
                            <div style="font-size: 13px; font-weight: 800; color: #10234D;">${port.name}</div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">${port.city}, ${port.country}</div>
                            <div style="font-size: 11px; color: #087BFA; font-weight: 600; margin-top: 4px;">Role: ${port.role}</div>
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
                    color: '#087BFA',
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
                    const shipIcon = L.divIcon({
                        className: 'vessel-marker',
                        html: `
                            <div style="position: relative; display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; background: #087BFA; border: 2.5px solid #ffffff; border-radius: 9999px; box-shadow: 0 4px 12px rgba(8, 123, 250, 0.45); cursor: pointer;">
                                <span style="font-size: 15px; line-height: 1;">${vessel.icon}</span>
                                <span style="position: absolute; top: -2px; right: -2px; width: 10px; height: 10px; background: #26C6A0; border: 2px solid #ffffff; border-radius: 9999px;"></span>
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
                                <span style="font-size: 10px; font-weight: 700; color: #26C6A0;">
                                    ${vessel.speed}
                                </span>
                            </div>
                            <div style="font-size: 13px; font-weight: 800; color: #10234D;">${vessel.name}</div>
                            <div style="font-size: 11px; font-mono; color: #087BFA; font-weight: 600;">Tracking: ${vessel.shipment}</div>
                            <div style="font-size: 11px; color: #475569; margin-top: 4px;"><strong>Carrier:</strong> ${vessel.carrier}</div>
                            <div style="font-size: 11px; color: #475569;"><strong>Cargo:</strong> ${vessel.cargo}</div>
                            <div style="font-size: 11px; color: #475569;"><strong>Destination:</strong> ${vessel.destination}</div>
                            <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 10px; color: #16a34a; font-weight: 600;">&bull; ${vessel.delay}</span>
                                <a href="{{ route('login') }}" style="font-size: 10px; font-weight: 700; color: #087BFA; text-decoration: none;">Track &rarr;</a>
                            </div>
                        </div>
                    `);
                });
            });
        </script>

    </body>
</html>