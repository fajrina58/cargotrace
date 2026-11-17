<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                    {{ __('Logistics Operator Dashboard') }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">Operational dispatch and monitoring &bull; Slide 05 & Slide 10</p>
            </div>
            <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full uppercase tracking-wider border border-blue-200">
                Role: OPERATOR
            </span>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="p-5 bg-white border border-gray-200 rounded-lg shadow-sm">
                    <div class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Shipments</div>
                    <div class="text-2xl font-black text-gray-900 mt-1">{{ number_format($metrics['total_shipments']) }}</div>
                </div>
                <div class="p-5 bg-white border border-gray-200 rounded-lg shadow-sm">
                    <div class="text-xs font-bold text-blue-600 uppercase tracking-wider">In Transit</div>
                    <div class="text-2xl font-black text-blue-900 mt-1">{{ number_format($metrics['in_transit']) }}</div>
                </div>
                <div class="p-5 bg-white border border-gray-200 rounded-lg shadow-sm">
                    <div class="text-xs font-bold text-red-600 uppercase tracking-wider">Delayed</div>
                    <div class="text-2xl font-black text-red-900 mt-1">{{ number_format($metrics['delayed']) }}</div>
                </div>
                <div class="p-5 bg-white border border-gray-200 rounded-lg shadow-sm">
                    <div class="text-xs font-bold text-amber-600 uppercase tracking-wider">Open Exceptions</div>
                    <div class="text-2xl font-black text-amber-900 mt-1">{{ number_format($metrics['open_exceptions']) }}</div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Switch to Main Unified Hub</h3>
                    <p class="text-xs text-gray-500">Access full interactive Chart.js visualizations, rates, and multi-carrier breakdowns.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded shadow-sm transition">
                    Open Unified Dashboard &rarr;
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
