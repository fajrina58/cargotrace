<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Log In • CargoTrace Global Shipment Visibility</title>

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

        <!-- Main Login Card Container -->
        <div class="relative w-full max-w-[440px] z-10 my-6">
            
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
                    <h1 class="text-2xl font-black text-[#0B1B3D] tracking-tight">Welcome Back</h1>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Log in to manage &amp; track your shipments</p>
                </div>

                <!-- Session Status / Alert -->
                @if (session('status'))
                    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl font-medium">
                        {{ session('status') }}
                    </div>
                @endif

                <!-- Validation Errors Alert -->
                @if ($errors->any())
                    <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl font-medium space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>&bull; {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <!-- Login Form -->
                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <!-- Email Address -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email Address</label>
                        <input id="email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="e.g., operator@cargotrace.com"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                        <input id="password"
                               type="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50/80 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#00A3FF] focus:border-transparent transition text-slate-800 placeholder-slate-400">
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between pt-1 text-xs">
                        <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                            <input id="remember_me"
                                   type="checkbox"
                                   name="remember"
                                   class="w-4 h-4 rounded border-slate-300 text-[#00A3FF] focus:ring-[#00A3FF] transition">
                            <span class="ml-2 font-medium text-slate-600">Remember me</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}"
                               class="font-semibold text-[#00A3FF] hover:text-sky-600 transition">
                                Forgot your password?
                            </a>
                        @endif
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-2.5 sm:py-3 px-4 bg-[#00A3FF] hover:bg-sky-500 active:scale-[0.99] text-white text-xs sm:text-sm font-bold rounded-xl shadow-lg shadow-sky-400/30 transition duration-150 flex items-center justify-center transform hover:-translate-y-0.5">
                            <span>Log In</span>
                        </button>
                    </div>

                    <!-- Registration Link -->
                    <div class="text-center pt-2 text-xs text-slate-500 font-medium">
                        Don't have an account?
                        <a href="{{ route('register') }}" class="text-[#00A3FF] font-bold hover:underline ml-1">
                            Register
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
