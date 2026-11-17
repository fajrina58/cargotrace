<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateEtaRequest extends FormRequest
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

        return $this->user()?->can('updateEta', $shipment) ?? false;
    }

    public function rules(): array
    {
        return [
            'estimated_arrival' => ['required', 'date'],
            'delay_setting_id' => ['nullable', 'integer', 'exists:delay_settings,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'estimated_arrival.required' => 'Estimated arrival timestamp (ETA) is required.',
            'estimated_arrival.date' => 'Estimated arrival must be a valid date.',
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
