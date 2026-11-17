<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Shipment: ') . $shipment->shipment_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('shipments.update', $shipment) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="carrier_id" :value="__('Carrier')" />
                            <select id="carrier_id" name="carrier_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                @foreach ($carriers as $carrier)
                                    <option value="{{ $carrier->id }}" {{ old('carrier_id', $shipment->carrier_id) == $carrier->id ? 'selected' : '' }}>
                                        {{ $carrier->name }} ({{ $carrier->code }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('carrier_id')" />
                        </div>

                        <div>
                            <x-input-label for="cargo_type" :value="__('Cargo Type')" />
                            <x-text-input id="cargo_type" name="cargo_type" type="text" class="mt-1 block w-full" :value="old('cargo_type', $shipment->cargo_type)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('cargo_type')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="total_weight" :value="__('Total Weight (KG)')" />
                            <x-text-input id="total_weight" name="total_weight" type="number" step="0.01" class="mt-1 block w-full" :value="old('total_weight', $shipment->total_weight)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('total_weight')" />
                        </div>

                        <div>
                            <x-input-label for="total_volume" :value="__('Total Volume (CBM)')" />
                            <x-text-input id="total_volume" name="total_volume" type="number" step="0.01" class="mt-1 block w-full" :value="old('total_volume', $shipment->total_volume)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('total_volume')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="expected_departure" :value="__('Expected Departure')" />
                            <x-text-input id="expected_departure" name="expected_departure" type="datetime-local" class="mt-1 block w-full" :value="old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i'))" required />
                            <x-input-error class="mt-2" :messages="$errors->get('expected_departure')" />
                        </div>

                        <div>
                            <x-input-label for="expected_arrival" :value="__('Expected Arrival')" />
                            <x-text-input id="expected_arrival" name="expected_arrival" type="datetime-local" class="mt-1 block w-full" :value="old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i'))" required />
                            <x-input-error class="mt-2" :messages="$errors->get('expected_arrival')" />
                        </div>

                        <div>
                            <x-input-label for="estimated_arrival" :value="__('Estimated Arrival (ETA)')" />
                            <x-text-input id="estimated_arrival" name="estimated_arrival" type="datetime-local" class="mt-1 block w-full" :value="old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i'))" />
                            <x-input-error class="mt-2" :messages="$errors->get('estimated_arrival')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="delay_setting_id" :value="__('Delay Setting Evaluation Group')" />
                        <select id="delay_setting_id" name="delay_setting_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @foreach ($delaySettings as $delaySetting)
                                <option value="{{ $delaySetting->id }}" {{ old('delay_setting_id', $shipment->delay_setting_id) == $delaySetting->id ? 'selected' : '' }}>
                                    {{ $delaySetting->group_name }} — Threshold: {{ $delaySetting->delay_threshold_hours }}h
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('delay_setting_id')" />
                    </div>

                    <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                        <x-primary-button>{{ __('Update Shipment') }}</x-primary-button>
                        <a href="{{ route('shipments.show', $shipment) }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
