<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');
        if (! $shipment instanceof Shipment) {
            $shipment = Shipment::find($this->route('shipment') ?? $this->route('id'));
        }

        return $shipment ? ($this->user()?->can('update', $shipment) ?? false) : false;
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'required', 'integer', 'exists:carriers,id'],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'total_weight' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'total_volume' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'delay_setting_id' => ['nullable', 'integer', 'exists:delay_settings,id'],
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
