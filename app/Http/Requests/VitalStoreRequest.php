<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\BpMethod;
use App\Enums\BpSource;
use App\Enums\Heart;
use App\Enums\Oxygen;
use App\Enums\PainDescriptors;
use App\Enums\PainScale;
use App\Enums\PatientPosition;
use App\Enums\Temp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class VitalStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'temperature' => ['nullable', 'numeric', 'min:50', 'max:115'],
            'temperature_source' => ['nullable', Rule::enum(Temp::class)],
            'heart_rate' => ['nullable', 'integer', 'min:1', 'max:300'],
            'heart_rate_source' => ['nullable', Rule::enum(Heart::class)],
            'resp' => ['nullable', 'integer', 'min:1', 'max:100'],
            'systolic' => ['nullable', 'integer', 'min:1', 'max:300'],
            'diastolic' => ['nullable', 'integer', 'min:1', 'max:200'],
            'bp_source' => ['nullable', Rule::enum(BpSource::class)],
            'bp_method' => ['nullable', Rule::enum(BpMethod::class)],
            'patient_position' => ['nullable', Rule::enum(PatientPosition::class)],
            'abdominal_girth' => ['nullable', 'string', 'max:255'],
            'pain_scale' => ['nullable', Rule::enum(PainScale::class)],
            'pain_score' => ['nullable', 'string', 'max:255'],
            'pain_goal' => ['nullable', 'integer', 'min:0', 'max:10'],
            'pain_location' => ['nullable', 'string', 'max:255'],
            'pain_descriptors' => ['nullable', 'array'],
            'pain_descriptors.*' => [Rule::enum(PainDescriptors::class)],
            'sp02' => ['nullable', 'integer', 'min:0', 'max:100'],
            'oxygen_device' => ['nullable', Rule::enum(Oxygen::class)],
            'o2' => ['nullable', 'integer', 'min:0', 'max:100'],
            'glucose' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function vitalAttributes(): array
    {
        $data = $this->validated();

        if (isset($data['temperature']) && $data['temperature'] !== null) {
            $data['temperature'] = (int) ($data['temperature'] * 10);
        }

        return $data;
    }
}
