<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create New Shipment') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('shipments.store') }}" method="POST" id="shipment-form" class="space-y-8">
                    @csrf

                    <!-- Section 1: Customer & Logistics Operator Details -->
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 border-b pb-2 mb-4">1. Parties & Logistics Assignment</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="customer_id" :value="__('Select Customer')" />
                                <select id="customer_id" name="customer_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">-- Choose Customer --</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }} ({{ $customer->email }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('customer_id')" />
                            </div>

                            <div>
                                <x-input-label for="carrier_id" :value="__('Assigned Carrier')" />
                                <select id="carrier_id" name="carrier_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">-- Choose Carrier --</option>
                                    @foreach ($carriers as $carrier)
                                        <option value="{{ $carrier->id }}" {{ old('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                            {{ $carrier->name }} ({{ $carrier->code }} - {{ str_replace('_', ' ', $carrier->service_type) }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('carrier_id')" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Route & Scheduling -->
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 border-b pb-2 mb-4">2. Route & Schedule Milestones</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="origin_id" :value="__('Origin Facility / Port')" />
                                <select id="origin_id" name="origin_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">-- Choose Origin Location --</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" {{ old('origin_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->name }} ({{ $location->code }} - {{ $location->city }}, {{ $location->country_code }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('origin_id')" />
                            </div>

                            <div>
                                <x-input-label for="destination_id" :value="__('Destination Facility / Port')" />
                                <select id="destination_id" name="destination_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">-- Choose Destination Location --</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" {{ old('destination_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->name }} ({{ $location->code }} - {{ $location->city }}, {{ $location->country_code }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('destination_id')" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <div>
                                <x-input-label for="expected_departure" :value="__('Expected Departure Time')" />
                                <x-text-input id="expected_departure" name="expected_departure" type="datetime-local" class="mt-1 block w-full" :value="old('expected_departure')" required />
                                <x-input-error class="mt-2" :messages="$errors->get('expected_departure')" />
                            </div>

                            <div>
                                <x-input-label for="expected_arrival" :value="__('Expected Arrival Time (Baseline)')" />
                                <x-text-input id="expected_arrival" name="expected_arrival" type="datetime-local" class="mt-1 block w-full" :value="old('expected_arrival')" required />
                                <x-input-error class="mt-2" :messages="$errors->get('expected_arrival')" />
                            </div>

                            <div>
                                <x-input-label for="estimated_arrival" :value="__('Initial ETA (Optional)')" />
                                <x-text-input id="estimated_arrival" name="estimated_arrival" type="datetime-local" class="mt-1 block w-full" :value="old('estimated_arrival')" />
                                <x-input-error class="mt-2" :messages="$errors->get('estimated_arrival')" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Cargo Profile & Delay Rule -->
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 border-b pb-2 mb-4">3. Cargo Profile & Deterministic Delay Rule</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="cargo_type" :value="__('Cargo Commodity Type')" />
                                <x-text-input id="cargo_type" name="cargo_type" type="text" class="mt-1 block w-full" :value="old('cargo_type', 'Electronics & High-Tech')" required placeholder="e.g. Consumer Electronics" />
                                <x-input-error class="mt-2" :messages="$errors->get('cargo_type')" />
                            </div>

                            <div>
                                <x-input-label for="total_weight" :value="__('Total Weight (KG)')" />
                                <x-text-input id="total_weight" name="total_weight" type="number" step="0.01" class="mt-1 block w-full" :value="old('total_weight', '1250.00')" required />
                                <x-input-error class="mt-2" :messages="$errors->get('total_weight')" />
                            </div>

                            <div>
                                <x-input-label for="total_volume" :value="__('Total Volume (CBM)')" />
                                <x-text-input id="total_volume" name="total_volume" type="number" step="0.01" class="mt-1 block w-full" :value="old('total_volume', '4.50')" required />
                                <x-input-error class="mt-2" :messages="$errors->get('total_volume')" />
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-input-label for="delay_setting_id" :value="__('Delay Rule Evaluation Group')" />
                            <select id="delay_setting_id" name="delay_setting_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach ($delaySettings as $delaySetting)
                                    <option value="{{ $delaySetting->id }}" {{ old('delay_setting_id') == $delaySetting->id ? 'selected' : '' }}>
                                        {{ $delaySetting->group_name }} — Threshold: {{ $delaySetting->delay_threshold_hours }}h ({{ $delaySetting->description }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('delay_setting_id')" />
                        </div>
                    </div>

                    <!-- Section 4: Manifest Shipment Items (Dynamic Form) -->
                    <div>
                        <div class="flex items-center justify-between border-b pb-2 mb-4">
                            <h3 class="text-base font-semibold text-gray-900">4. Manifest Cargo Items</h3>
                            <button type="button" id="add-item-btn" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold px-3 py-1.5 rounded border border-gray-300">
                                + Add Another Item
                            </button>
                        </div>

                        <div id="items-container" class="space-y-4">
                            <div class="item-row p-4 border border-gray-200 rounded-md bg-gray-50/50">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700">Item Name *</label>
                                        <input type="text" name="items[0][item_name]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" required value="{{ old('items.0.item_name', 'Industrial Microcontrollers') }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Quantity *</label>
                                        <input type="number" name="items[0][quantity]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" min="1" required value="{{ old('items.0.quantity', 500) }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Weight (kg) *</label>
                                        <input type="number" step="0.01" name="items[0][weight]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" min="0.01" required value="{{ old('items.0.weight', 1250) }}">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Volume (CBM)</label>
                                        <input type="number" step="0.01" name="items[0][volume]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" value="{{ old('items.0.volume', 4.5) }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">SKU</label>
                                        <input type="text" name="items[0][sku]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" value="{{ old('items.0.sku', 'MCU-X9-2026') }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">HS Code</label>
                                        <input type="text" name="items[0][hs_code]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" value="{{ old('items.0.hs_code', '8542.31.00') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('items')" />
                    </div>

                    <div class="flex items-center gap-4 pt-6 border-t border-gray-200">
                        <x-primary-button>{{ __('Register & Create Shipment') }}</x-primary-button>
                        <a href="{{ route('shipments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let itemIndex = 1;
        document.getElementById('add-item-btn').addEventListener('click', function() {
            const container = document.getElementById('items-container');
            const row = document.createElement('div');
            row.className = 'item-row p-4 border border-gray-200 rounded-md bg-gray-50/50 mt-4 relative';
            row.innerHTML = `
                <button type="button" class="remove-btn absolute top-2 right-2 text-xs text-red-500 hover:text-red-700 font-bold">&times; Remove</button>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-700">Item Name *</label>
                        <input type="text" name="items[${itemIndex}][item_name]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Quantity *</label>
                        <input type="number" name="items[${itemIndex}][quantity]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" min="1" value="1" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Weight (kg) *</label>
                        <input type="number" step="0.01" name="items[${itemIndex}][weight]" class="mt-1 block w-full text-sm border-gray-300 rounded-md" min="0.01" value="1.00" required>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Volume (CBM)</label>
                        <input type="number" step="0.01" name="items[${itemIndex}][volume]" class="mt-1 block w-full text-sm border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">SKU</label>
                        <input type="text" name="items[${itemIndex}][sku]" class="mt-1 block w-full text-sm border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">HS Code</label>
                        <input type="text" name="items[${itemIndex}][hs_code]" class="mt-1 block w-full text-sm border-gray-300 rounded-md">
                    </div>
                </div>
            `;
            container.appendChild(row);
            row.querySelector('.remove-btn').addEventListener('click', () => row.remove());
            itemIndex++;
        });
    </script>
</x-app-layout>
