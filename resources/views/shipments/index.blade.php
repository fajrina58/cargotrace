<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ Auth::user()->isCustomer() ? __('My Shipments') : __('Global Shipments Visibility') }}
            </h2>
            @can('create', App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    {{ __('+ New Shipment') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-green-50 border-l-4 border-green-400 text-green-700 text-sm rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Search & Multi-Filter Card (Slide 10) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <form action="{{ route('shipments.index') }}" method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="search" class="block text-xs font-semibold text-gray-700">{{ __('Shipment # / Cargo Type') }}</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="CT-2026-... / Electronics" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold text-gray-700">{{ __('Status') }}</label>
                            <select name="status" id="status" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">{{ __('All Statuses') }}</option>
                                @foreach (App\Enums\ShipmentStatus::cases() as $statusCase)
                                    <option value="{{ $statusCase->value }}" {{ request('status') === $statusCase->value ? 'selected' : '' }}>
                                        {{ $statusCase->label() }} ({{ $statusCase->value }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="carrier_id" class="block text-xs font-semibold text-gray-700">{{ __('Carrier') }}</label>
                            <select name="carrier_id" id="carrier_id" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">{{ __('All Carriers') }}</option>
                                @foreach ($carriers as $carrier)
                                    <option value="{{ $carrier->id }}" {{ request('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                        {{ $carrier->name }} ({{ $carrier->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="is_delayed" class="block text-xs font-semibold text-gray-700">{{ __('Delay Status') }}</label>
                            <select name="is_delayed" id="is_delayed" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">{{ __('All Schedules') }}</option>
                                <option value="1" {{ request('is_delayed') === '1' ? 'selected' : '' }}>{{ __('Delayed Only') }}</option>
                                <option value="0" {{ request('is_delayed') === '0' ? 'selected' : '' }}>{{ __('On Schedule Only') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                        <div>
                            <label for="date_from" class="block text-xs font-semibold text-gray-700">{{ __('Departure From') }}</label>
                            <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="date_to" class="block text-xs font-semibold text-gray-700">{{ __('Departure To') }}</label>
                            <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="sort_by" class="block text-xs font-semibold text-gray-700">{{ __('Sort By') }}</label>
                            <select name="sort_by" id="sort_by" class="mt-1 block w-full text-xs border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="created_at" {{ request('sort_by') === 'created_at' ? 'selected' : '' }}>{{ __('Registration Date') }}</option>
                                <option value="expected_departure" {{ request('sort_by') === 'expected_departure' ? 'selected' : '' }}>{{ __('Expected Departure') }}</option>
                                <option value="expected_arrival" {{ request('sort_by') === 'expected_arrival' ? 'selected' : '' }}>{{ __('Expected Arrival') }}</option>
                                <option value="total_weight" {{ request('sort_by') === 'total_weight' ? 'selected' : '' }}>{{ __('Weight') }}</option>
                            </select>
                        </div>

                        <div class="flex items-end gap-2">
                            <button type="submit" class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 shadow-sm transition">
                                {{ __('Apply Filter') }}
                            </button>
                            <a href="{{ route('shipments.index') }}" class="inline-flex justify-center items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 shadow-sm transition">
                                Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Shipments Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Shipment #') }}</th>
                                    @if (! Auth::user()->isCustomer())
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Customer') }}</th>
                                    @endif
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Route') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Carrier') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Status') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('ETA / Schedule') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($shipments as $shipment)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="{{ route('shipments.show', $shipment) }}" class="text-sm font-bold font-mono text-indigo-600 hover:underline">
                                                {{ $shipment->shipment_number }}
                                            </a>
                                            <div class="text-xs text-gray-500">{{ $shipment->cargo_type }} &bull; {{ number_format($shipment->total_weight, 1) }} kg</div>
                                        </td>
                                        @if (! Auth::user()->isCustomer())
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                <div class="font-medium">{{ $shipment->customer->name ?? 'Unknown' }}</div>
                                                <div class="text-xs text-gray-400">{{ $shipment->customer->email ?? '' }}</div>
                                            </td>
                                        @endif
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            <div class="font-medium text-gray-900">{{ $shipment->origin->name ?? '-' }}</div>
                                            <div class="text-xs text-gray-400">&darr; {{ $shipment->destination->name ?? '-' }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $shipment->carrier->name ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full
                                                @if($shipment->current_status->value === 'DELIVERED') bg-green-100 text-green-800
                                                @elseif($shipment->current_status->value === 'IN_TRANSIT') bg-blue-100 text-blue-800
                                                @elseif($shipment->current_status->value === 'PICKED_UP') bg-indigo-100 text-indigo-800
                                                @elseif($shipment->current_status->value === 'BOOKED') bg-purple-100 text-purple-800
                                                @else bg-gray-100 text-gray-800 @endif">
                                                {{ $shipment->current_status->value }}
                                            </span>
                                            @if ($shipment->is_delayed)
                                                <span class="ml-1 px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                    Delayed
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                            <div><strong>Exp:</strong> {{ $shipment->expected_arrival?->format('d M Y H:i') }}</div>
                                            <div class="text-indigo-600 font-medium"><strong>ETA:</strong> {{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                            <a href="{{ route('shipments.show', $shipment) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('View') }}</a>
                                            @can('update', $shipment)
                                                <a href="{{ route('shipments.edit', $shipment) }}" class="text-gray-600 hover:text-gray-900">{{ __('Edit') }}</a>
                                            @endcan
                                            @can('delete', $shipment)
                                                <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" class="inline-block" onsubmit="return confirm('Soft-delete this shipment?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Auth::user()->isCustomer() ? 6 : 7 }}" class="px-6 py-8 text-center text-sm text-gray-500">
                                            {{ __('No shipments found matching criteria.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $shipments->withQueryString()->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
