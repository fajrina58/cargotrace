<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Location: ') . $location->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('locations.update', $location) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="name" :value="__('Location / Facility Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $location->name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="code" :value="__('UN/LOCODE or Facility Code')" />
                            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code', $location->code)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('code')" />
                        </div>

                        <div>
                            <x-input-label for="type" :value="__('Facility Type')" />
                            <select id="type" name="type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="PORT" {{ old('type', $location->type) === 'PORT' ? 'selected' : '' }}>Sea Port</option>
                                <option value="AIRPORT" {{ old('type', $location->type) === 'AIRPORT' ? 'selected' : '' }}>Airport Cargo Terminal</option>
                                <option value="WAREHOUSE" {{ old('type', $location->type) === 'WAREHOUSE' ? 'selected' : '' }}>Warehouse / Distribution Center</option>
                                <option value="HUB" {{ old('type', $location->type) === 'HUB' ? 'selected' : '' }}>Intermodal Hub</option>
                                <option value="TERMINAL" {{ old('type', $location->type) === 'TERMINAL' ? 'selected' : '' }}>Customs / Inland Terminal</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('type')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="address" :value="__('Physical Address')" />
                        <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $location->address)" />
                        <x-input-error class="mt-2" :messages="$errors->get('address')" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="city" :value="__('City')" />
                            <x-text-input id="city" name="city" type="text" class="mt-1 block w-full" :value="old('city', $location->city)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('city')" />
                        </div>

                        <div>
                            <x-input-label for="country" :value="__('Country')" />
                            <x-text-input id="country" name="country" type="text" class="mt-1 block w-full" :value="old('country', $location->country)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('country')" />
                        </div>

                        <div>
                            <x-input-label for="country_code" :value="__('Country Code')" />
                            <x-text-input id="country_code" name="country_code" type="text" class="mt-1 block w-full uppercase" :value="old('country_code', $location->country_code)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('country_code')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="latitude" :value="__('Latitude')" />
                            <x-text-input id="latitude" name="latitude" type="number" step="0.0000001" class="mt-1 block w-full font-mono" :value="old('latitude', $location->latitude)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                        </div>

                        <div>
                            <x-input-label for="longitude" :value="__('Longitude')" />
                            <x-text-input id="longitude" name="longitude" type="number" step="0.0000001" class="mt-1 block w-full font-mono" :value="old('longitude', $location->longitude)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('longitude')" />
                        </div>
                    </div>

                    <div class="flex items-center">
                        <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $location->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">Active status (available for shipments)</label>
                    </div>

                    <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                        <x-primary-button>{{ __('Update Location') }}</x-primary-button>
                        <a href="{{ route('locations.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
