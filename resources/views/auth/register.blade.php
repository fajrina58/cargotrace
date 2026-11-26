<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Register • CargoTrace Global Shipment Visibility</title>

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

        <!-- Scripts & Styles -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            body {
                font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
        </style>
    </head>
    <body class="min-h-screen relative flex items-center justify-center p-4 sm:p-6 bg-cover bg-center bg-no-repeat antialiased selection:bg-sky-500 selection:text-white"
          style="background-image: url('{{ asset('images/login-clean-bg.jpg') }}');">

        <!-- Background Ambient Glow & Light Overlay -->
        <div class="absolute inset-0 bg-sky-100/35 backdrop-blur-[2px] pointer-events-none"></div>

        <!-- Main Register Card Container -->
        <div class="relative w-full max-w-[460px] z-10 my-6">
            
            <div class="bg-white/90 backdrop-blur-xl rounded-[28px] p-7 sm:p-9 shadow-[0_25px_60px_-15px_rgba(0,110,255,0.18)] border border-white/80 transition duration-200">
                
                <!-- Logo & Brand Row (Without 'UAS') -->
                <div class="flex items-center justify-center space-x-3 mb-5">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="CargoTrace Logo" class="w-10 h-10 object-contain drop-shadow-md">
                    <div class="text-left">
                        <div class="text-xl font-extrabold text-[#0B1B3D] tracking-tight leading-none">Cargo<span class="text-[#00A3FF]">Trace</span></div>
                        <div class="text-[11px] text-slate-500 font-semibold tracking-normal mt-1">Global Shipment Visibility</div>
                    </div>
                </div>

                <!-- Card Heading -->
                <div class="text-center mb-6">
                    <h1 class="text-2xl font-black text-[#0B1B3D] tracking-tight">Create an Account</h1>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Register as customer to track and monitor cargo shipments</p>
                </div>

                <!-- Validation Errors Alert -->
                @if ($errors->any())
                    <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl font-medium space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>&bull; {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <!-- Registration Form -->
                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <!-- Full Name -->
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">Full Name</label>
                        <input id="name"
                               type="text"
                               name="name"
                               value="{{ old('name') }}"
                               required
                               autofocus
                               autocomplete="name"
                               placeholder="e.g., Budi Santoso"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Email Address -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email Address</label>
                        <input id="email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="username"
                               placeholder="e.g., budi.customer@cargotrace.com"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                        <input id="password"
                               type="password"
                               name="password"
                               required
                               autocomplete="new-password"
                               placeholder="Min. 8 characters"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Confirm Password</label>
                        <input id="password_confirmation"
                               type="password"
                               name="password_confirmation"
                               required
                               autocomplete="new-password"
                               placeholder="Re-enter your password"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-2.5 sm:py-3 px-4 bg-[#00A3FF] hover:bg-sky-500 active:scale-[0.99] text-white text-xs sm:text-sm font-bold rounded-xl shadow-lg shadow-sky-400/30 transition duration-150 flex items-center justify-center transform hover:-translate-y-0.5">
                            <span>Register Account</span>
                        </button>
                    </div>

                    <!-- Login Link -->
                    <div class="text-center pt-2 text-xs text-slate-500 font-medium">
                        Already have an account?
                        <a href="{{ route('login') }}" class="text-[#00A3FF] font-bold hover:underline ml-1">
                            Log in
                        </a>
                    </div>
                </form>

                <!-- Bottom Back Link (Omit 'UAS' and 'Final Project' per instruction) -->
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-center text-xs">
                    <a href="{{ url('/') }}"
                       class="inline-flex items-center text-slate-500 hover:text-slate-800 font-semibold transition group">
                        <svg class="w-3.5 h-3.5 mr-1.5 text-slate-400 group-hover:-translate-x-0.5 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Back to Homepage</span>
                    </a>
                </div>

            </div>

        </div>

    </body>
</html>
