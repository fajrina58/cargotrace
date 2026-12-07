<nav x-data="{ open: false }" class="bg-[#081726] border-b border-[#0F2942] text-white">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/cargotrace-logo-clean.png') }}" alt="CargoTrace Logo" class="w-8 h-8 object-contain drop-shadow">
                        <span class="text-xl font-extrabold tracking-tight text-white">Cargo<span class="text-[#009EFF]">Trace</span></span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-2 sm:-my-px sm:ms-10 sm:flex items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <x-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')">
                        {{ Auth::user()->isCustomer() ? __('My Shipments') : __('Shipments') }}
                    </x-nav-link>

                    @if(Auth::user()->isAdmin())
                        <x-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')">
                            {{ __('Carriers') }}
                        </x-nav-link>

                        <x-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                            {{ __('Locations') }}
                        </x-nav-link>
                    @endif

                    <x-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                        <span class="flex items-center gap-1.5">
                            {{ __('Notifications') }}
                            @php
                                $unreadNav = Auth::user()->notifications()->where('is_read', false)->count();
                            @endphp
                            @if($unreadNav > 0)
                                <span class="px-1.5 py-0.5 text-[10px] font-bold bg-rose-500 text-white rounded-full">
                                    {{ $unreadNav }}
                                </span>
                            @endif
                        </span>
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown & Language Switcher -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-2.5">
                <div class="inline-flex items-center rounded-md bg-[#0F2438] border border-slate-700/60 p-0.5 text-[11px] font-bold">
                    <a href="{{ route('locale.switch', 'id') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'id' ? 'bg-[#087BFA] text-white shadow-sm' : 'text-slate-300 hover:text-white' }} transition">
                        ID
                    </a>
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'en' ? 'bg-[#087BFA] text-white shadow-sm' : 'text-slate-300 hover:text-white' }} transition">
                        EN
                    </a>
                </div>

                <span class="px-2.5 py-1 text-xs font-bold rounded-md uppercase tracking-wider
                    @if(Auth::user()->isAdmin()) bg-cyan-950/80 text-cyan-300 border border-cyan-800/80
                    @elseif(Auth::user()->isOperator()) bg-sky-950/80 text-sky-300 border border-sky-800/80
                    @else bg-emerald-950/80 text-emerald-300 border border-emerald-800/80 @endif">
                    {{ Auth::user()->role->value }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3 py-1.5 border border-slate-700/60 text-sm leading-4 font-medium rounded-full text-slate-200 bg-[#0F2438] hover:bg-[#15324D] hover:text-white focus:outline-none transition ease-in-out duration-150">
                            <span class="w-6 h-6 rounded-full bg-[#148A9D] text-white flex items-center justify-center text-xs font-bold">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </span>
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')">
                {{ Auth::user()->isCustomer() ? __('My Shipments') : __('Shipments') }}
            </x-responsive-nav-link>

            @if(Auth::user()->isAdmin())
                <x-responsive-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')">
                    {{ __('Carriers') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                    {{ __('Locations') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4 flex items-center justify-between">
                <div>
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }} ({{ Auth::user()->role->value }})</div>
                </div>
                <div class="inline-flex items-center rounded-md bg-slate-800 p-0.5 text-[11px] font-bold">
                    <a href="{{ route('locale.switch', 'id') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'id' ? 'bg-[#087BFA] text-white' : 'text-slate-300' }}">ID</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'en' ? 'bg-[#087BFA] text-white' : 'text-slate-300' }}">EN</a>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
