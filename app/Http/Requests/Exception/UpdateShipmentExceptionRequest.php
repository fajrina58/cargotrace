<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionStatus;
use App\Models\ShipmentException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateShipmentExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exception = $this->route('exception');

        if (is_numeric($exception)) {
            $exception = ShipmentException::find($exception);
        }

        if (! $exception) {
            return false;
        }

        return $this->user()?->can('update', $exception) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(ExceptionStatus::values())],
            'resolution_notes' => ['required_if:status,RESOLVED', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Exception status is required.',
            'status.in' => 'Status must be one of: ' . implode(', ', ExceptionStatus::values()),
            'resolution_notes.required_if' => 'Resolution notes are mandatory when resolving an operational exception.',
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
