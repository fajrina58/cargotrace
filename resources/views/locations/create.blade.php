<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New Logistics Location') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('locations.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Location / Facility Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="e.g. Port of Tanjung Priok" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="code" :value="__('UN/LOCODE or Facility Code (Unique)')" />
                            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code')" required placeholder="e.g. IDTPK" />
                            <x-input-error class="mt-2" :messages="$errors->get('code')" />
                        </div>

                        <div>
                            <x-input-label for="type" :value="__('Facility Type')" />
                            <select id="type" name="type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="PORT" {{ old('type') === 'PORT' ? 'selected' : '' }}>Sea Port</option>
                                <option value="AIRPORT" {{ old('type') === 'AIRPORT' ? 'selected' : '' }}>Airport Cargo Terminal</option>
                                <option value="WAREHOUSE" {{ old('type') === 'WAREHOUSE' ? 'selected' : '' }}>Warehouse / Distribution Center</option>
                                <option value="HUB" {{ old('type') === 'HUB' ? 'selected' : '' }}>Intermodal Hub</option>
                                <option value="TERMINAL" {{ old('type') === 'TERMINAL' ? 'selected' : '' }}>Customs / Inland Terminal</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('type')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="address" :value="__('Physical Address')" />
                        <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address')" placeholder="Jl. Raya Pelabuhan No. 9, Jakarta" />
                        <x-input-error class="mt-2" :messages="$errors->get('address')" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="city" :value="__('City')" />
                            <x-text-input id="city" name="city" type="text" class="mt-1 block w-full" :value="old('city')" required placeholder="Jakarta" />
                            <x-input-error class="mt-2" :messages="$errors->get('city')" />
                        </div>

                        <div>
                            <x-input-label for="country" :value="__('Country')" />
                            <x-text-input id="country" name="country" type="text" class="mt-1 block w-full" :value="old('country')" required placeholder="Indonesia" />
                            <x-input-error class="mt-2" :messages="$errors->get('country')" />
                        </div>

                        <div>
                            <x-input-label for="country_code" :value="__('Country Code (ISO 2-letter)')" />
                            <x-text-input id="country_code" name="country_code" type="text" class="mt-1 block w-full uppercase" :value="old('country_code')" required placeholder="ID" maxlength="10" />
                            <x-input-error class="mt-2" :messages="$errors->get('country_code')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="latitude" :value="__('Latitude (DECIMAL -90 to 90)')" />
                            <x-text-input id="latitude" name="latitude" type="number" step="0.0000001" class="mt-1 block w-full font-mono" :value="old('latitude')" required placeholder="-6.1023000" />
                            <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                        </div>

                        <div>
                            <x-input-label for="longitude" :value="__('Longitude (DECIMAL -180 to 180)')" />
                            <x-text-input id="longitude" name="longitude" type="number" step="0.0000001" class="mt-1 block w-full font-mono" :value="old('longitude')" required placeholder="106.8833000" />
                            <x-input-error class="mt-2" :messages="$errors->get('longitude')" />
                        </div>
                    </div>

                    <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                        <x-primary-button>{{ __('Save Location') }}</x-primary-button>
                        <a href="{{ route('locations.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
