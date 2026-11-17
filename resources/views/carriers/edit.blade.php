<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Carrier: ') . $carrier->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('carriers.update', $carrier) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="name" :value="__('Carrier Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $carrier->name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="code" :value="__('Carrier Code')" />
                            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code', $carrier->code)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('code')" />
                        </div>

                        <div>
                            <x-input-label for="service_type" :value="__('Service Type')" />
                            <select id="service_type" name="service_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="MULTIMODAL" {{ old('service_type', $carrier->service_type) === 'MULTIMODAL' ? 'selected' : '' }}>Multimodal Transport</option>
                                <option value="SEA_FREIGHT" {{ old('service_type', $carrier->service_type) === 'SEA_FREIGHT' ? 'selected' : '' }}>Sea Freight (Ocean)</option>
                                <option value="AIR_FREIGHT" {{ old('service_type', $carrier->service_type) === 'AIR_FREIGHT' ? 'selected' : '' }}>Air Freight</option>
                                <option value="LAND_TRANSPORT" {{ old('service_type', $carrier->service_type) === 'LAND_TRANSPORT' ? 'selected' : '' }}>Land / Trucking</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('service_type')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="contact_email" :value="__('Contact Email')" />
                            <x-text-input id="contact_email" name="contact_email" type="email" class="mt-1 block w-full" :value="old('contact_email', $carrier->contact_email)" />
                            <x-input-error class="mt-2" :messages="$errors->get('contact_email')" />
                        </div>

                        <div>
                            <x-input-label for="contact_phone" :value="__('Contact Phone')" />
                            <x-text-input id="contact_phone" name="contact_phone" type="text" class="mt-1 block w-full" :value="old('contact_phone', $carrier->contact_phone)" />
                            <x-input-error class="mt-2" :messages="$errors->get('contact_phone')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="website" :value="__('Official Website')" />
                        <x-text-input id="website" name="website" type="url" class="mt-1 block w-full" :value="old('website', $carrier->website)" />
                        <x-input-error class="mt-2" :messages="$errors->get('website')" />
                    </div>

                    <div class="flex items-center">
                        <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $carrier->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">Active status (available for shipments)</label>
                    </div>

                    <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                        <x-primary-button>{{ __('Update Carrier') }}</x-primary-button>
                        <a href="{{ route('carriers.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
