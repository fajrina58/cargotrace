<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('CargoTrace Hub Dashboard') }}
            </h2>
            <span class="px-3 py-1 bg-indigo-100 text-indigo-800 text-xs font-semibold rounded-full uppercase tracking-wider">
                Logged in as: {{ Auth::user()->role->value }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="text-gray-900 font-medium text-lg">
                    Halo, {{ Auth::user()->name }} ({{ Auth::user()->email }})!
                </div>
                <p class="text-sm text-gray-600 mt-1">
                    Sistem Role-Based Access Control (RBAC) server-side aktif. Peran Anda saat ini adalah <span class="font-bold text-indigo-600">{{ Auth::user()->role->value }}</span>.
                </p>

                <div class="mt-6 border-t border-gray-100 pt-6">
                    <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-4">Verifikasi Pembatasan Akses Role</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Admin Dashboard Card -->
                        <div class="border rounded-lg p-4 {{ Auth::user()->isAdmin() ? 'border-red-300 bg-red-50/40' : 'border-gray-200 bg-gray-50 opacity-70' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-900">Admin Area</span>
                                <span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-700">Role: ADMIN</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-2 mb-3">Kelola user, carrier, lokasi, delay settings & audit log.</p>
                            <a href="{{ route('admin.dashboard') }}" class="inline-block text-xs font-semibold px-3 py-1.5 rounded {{ Auth::user()->isAdmin() ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-gray-200 text-gray-600 hover:bg-gray-300' }}">
                                Buka Admin Dashboard &rarr;
                            </a>
                        </div>

                        <!-- Operator Dashboard Card -->
                        <div class="border rounded-lg p-4 {{ (Auth::user()->isOperator() || Auth::user()->isAdmin()) ? 'border-blue-300 bg-blue-50/40' : 'border-gray-200 bg-gray-50 opacity-70' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-900">Operator Area</span>
                                <span class="text-xs px-2 py-0.5 rounded bg-blue-100 text-blue-700">OPERATOR, ADMIN</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-2 mb-3">Input shipment, tracking event, dan update exception.</p>
                            <a href="{{ route('operator.dashboard') }}" class="inline-block text-xs font-semibold px-3 py-1.5 rounded {{ (Auth::user()->isOperator() || Auth::user()->isAdmin()) ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-200 text-gray-600 hover:bg-gray-300' }}">
                                Buka Operator Dashboard &rarr;
                            </a>
                        </div>

                        <!-- Customer Dashboard Card -->
                        <div class="border rounded-lg p-4 {{ Auth::user()->isCustomer() ? 'border-green-300 bg-green-50/40' : 'border-gray-200 bg-gray-50' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-900">Customer Portal</span>
                                <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">CUSTOMER</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-2 mb-3">Lihat kargo milik Anda, status timeline, dan peta rute.</p>
                            <a href="{{ route('customer.dashboard') }}" class="inline-block text-xs font-semibold px-3 py-1.5 rounded {{ Auth::user()->isCustomer() ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-gray-200 text-gray-600 hover:bg-gray-300' }}">
                                Buka Customer Portal &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
