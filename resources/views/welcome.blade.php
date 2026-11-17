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

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            body {
                font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
        </style>
    </head>
    <body class="bg-gradient-to-b from-[#EFF8FF] via-[#F4F9FF] to-white min-h-screen text-slate-800 antialiased flex flex-col justify-between selection:bg-sky-500 selection:text-white">

        <!-- Top Header & Navigation Bar -->
        <header class="w-full bg-white/70 backdrop-blur-md sticky top-0 z-40 border-b border-sky-100/60 shadow-[0_2px_15px_-3px_rgba(0,120,255,0.04)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-3">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="CargoTrace Logo" class="w-9 h-9 rounded-xl shadow-sm object-cover">
                    <div class="flex items-baseline space-x-2">
                        <span class="text-xl font-extrabold text-[#0B1B3D] tracking-tight">CargoTrace</span>
                        <span class="text-sky-300 font-bold">&bull;</span>
                        <span class="hidden sm:inline-block text-xs md:text-sm font-medium text-slate-500">Global Shipment Visibility</span>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-600">
                    <a href="#features" class="hover:text-sky-600 transition">Features</a>
                    <a href="#solutions" class="hover:text-sky-600 transition">Solutions</a>
                    <a href="#api" class="hover:text-sky-600 transition">API & Docs</a>
                    <a href="#about" class="hover:text-sky-600 transition">About Us</a>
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
                    <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-200 transition duration-200">
                        <img src="{{ asset('images/card-map.png') }}" alt="Interactive Maps Icon" class="w-12 h-12 rounded-xl object-contain shrink-0">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Interactive Maps</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Leaflet & OSM integration with live checkpoints</p>
                        </div>
                    </div>

                    <!-- Card 2: Delay & Exception Alerts -->
                    <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-200 transition duration-200">
                        <img src="{{ asset('images/card-alert.png') }}" alt="Delay & Exception Alerts Icon" class="w-12 h-12 rounded-xl object-contain shrink-0">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Delay &amp; Exception Alerts</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Automatic trigger status and alerts</p>
                        </div>
                    </div>

                    <!-- Card 3: Developer-Ready REST API -->
                    <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-md shadow-sky-900/5 flex items-center space-x-4 hover:shadow-lg hover:border-sky-200 transition duration-200">
                        <img src="{{ asset('images/card-api.png') }}" alt="Developer-Ready REST API Icon" class="w-12 h-12 rounded-xl object-contain shrink-0">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Developer-Ready REST API</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Manage carriers, locations, and trace logs</p>
                        </div>
                    </div>

                </div>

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

    </body>
</html>
