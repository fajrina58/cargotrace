<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreShipmentExceptionRequest extends FormRequest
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

        return $this->user()?->can('reportException', $shipment) ?? false;
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', 'string', Rule::in(ExceptionType::values())],
            'severity' => ['required', 'string', Rule::in(ExceptionSeverity::values())],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'tracking_event_id' => ['nullable', 'integer', 'exists:tracking_events,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'exception_type.required' => 'Exception incident type is required.',
            'exception_type.in' => 'Exception type must be one of: ' . implode(', ', ExceptionType::values()),
            'severity.required' => 'Exception severity level is required.',
            'title.required' => 'A descriptive title for the incident is required.',
            'description.required' => 'Detailed description of the incident is required.',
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
