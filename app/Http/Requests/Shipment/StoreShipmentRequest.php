<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Shipment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', 'CUSTOMER');
                }),
            ],
            'carrier_id' => ['required', 'integer', 'exists:carriers,id'],
            'origin_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_id' => ['required', 'integer', 'exists:locations,id', 'different:origin_id'],
            'delay_setting_id' => ['nullable', 'integer', 'exists:delay_settings,id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'total_weight' => ['required', 'numeric', 'min:0.01'],
            'total_volume' => ['required', 'numeric', 'min:0.01'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.weight' => ['required', 'numeric', 'min:0.01'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0'],
            'items.*.sku' => ['nullable', 'string', 'max:100'],
            'items.*.hs_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_id.different' => 'Origin and destination locations must be different.',
            'customer_id.exists' => 'The selected user must be a valid customer account.',
            'expected_arrival.after' => 'Expected arrival must be scheduled after expected departure.',
            'items.required' => 'At least one cargo item must be included in the shipment.',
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
