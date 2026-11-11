<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Administrator Dashboard') }}
            </h2>
            <span class="px-3 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded-full uppercase tracking-wider">
                Role: {{ Auth::user()->role->value }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">System Administration Control Panel</h3>
                <p class="text-sm text-gray-600 mb-4">
                    Area ini khusus untuk <strong>Administrator</strong>. Hak akses diverifikasi di server menggunakan middleware <code>role:admin</code>.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <div class="text-xs font-medium text-gray-500 uppercase">Master Data Carriers</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1">4 Active</div>
                    </div>
                    <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <div class="text-xs font-medium text-gray-500 uppercase">Master Locations</div>
                        <div class="text-2xl font-bold text-gray-800 mt-1">5 Worldwide</div>
                    </div>
                    <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <div class="text-xs font-medium text-gray-500 uppercase">Active Delay Rule</div>
                        <div class="text-2xl font-bold text-indigo-600 mt-1">Group A (12h)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

