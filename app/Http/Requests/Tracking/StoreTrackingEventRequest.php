<?php

namespace App\Http\Requests\Tracking;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        if (is_numeric($shipment)) {
            $shipment = Shipment::find($shipment);
        }

        if (! $shipment) {
            return false;
        }

        return $this->user()?->can('addTracking', $shipment) ?? false;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:50'],
            'status' => ['nullable', 'string', Rule::in(ShipmentStatus::values())],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_time' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_exception' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'event_type.required' => 'Checkpoint event type is required.',
            'location_name.required' => 'Checkpoint location name is required.',
            'event_time.required' => 'Event timestamp is required.',
            'latitude.between' => 'Latitude must be between -90 and 90 degrees.',
            'longitude.between' => 'Longitude must be between -180 and 180 degrees.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
