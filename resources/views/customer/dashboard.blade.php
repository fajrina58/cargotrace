<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Customer Tracking Portal') }}
            </h2>
            <span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full uppercase tracking-wider">
                Role: {{ Auth::user()->role->value }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">My Shipments Visibility</h3>
                <p class="text-sm text-gray-600 mb-4">
                    Selamat datang, <strong>{{ Auth::user()->name }}</strong>. Halaman ini hanya menampilkan pengiriman yang terikat dengan ID akun Anda.
                </p>
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-sm">
                    🔒 Akses dibatasi secara aman pada Service Layer dan Model Scopes: Customer hanya dapat melihat data pengiriman milik sendiri.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

