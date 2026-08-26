<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBatchMeterReadingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'billing_cycle_id' => ['required', 'exists:billing_cycles,id'],
            'readings' => ['required', 'array'],
            'readings.*.contract_id' => ['required', 'exists:contracts,id'],
            'readings.*.electricity.current_reading' => ['nullable', 'numeric', 'min:0'],
            'readings.*.electricity.meter_reset' => ['nullable', 'boolean'],
            'readings.*.electricity.reset_reason' => ['nullable', 'string', 'max:500'],
            'readings.*.electricity.new_meter_serial' => ['nullable', 'string', 'max:120'],
            'readings.*.electricity.meter_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'readings.*.water.current_reading' => ['nullable', 'numeric', 'min:0'],
            'readings.*.water.meter_reset' => ['nullable', 'boolean'],
            'readings.*.water.reset_reason' => ['nullable', 'string', 'max:500'],
            'readings.*.water.new_meter_serial' => ['nullable', 'string', 'max:120'],
            'readings.*.water.meter_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
