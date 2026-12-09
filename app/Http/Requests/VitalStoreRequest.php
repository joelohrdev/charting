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
    /**
     * Feet and inches as charted, e.g. 5'6" or 5' 6". Inches are optional and
     * run 0–11; the closing inch mark may be " or '' or left off.
     */
    private const string HEIGHT_PATTERN = "/^([1-8])'\\s*(?:(1[01]|[0-9])\\s*(?:\"|'')?)?$/";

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
            'height' => ['nullable', 'string', 'regex:'.self::HEIGHT_PATTERN],
            'weight_kg' => ['nullable', 'numeric', 'decimal:0,1', 'min:0.5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'height.regex' => 'Enter height in feet and inches, like 5\'6".',
            'weight_kg.decimal' => 'Enter weight to at most one decimal place.',
        ];
    }

    /**
     * Keyboards on phones and Macs curl straight quotes, so 5’6” must read the
     * same as 5'6".
     */
    protected function prepareForValidation(): void
    {
        if (! is_string($this->input('height'))) {
            return;
        }

        $height = str_replace(['‘', '’', '′'], "'", $this->input('height'));
        $height = str_replace(['“', '”', '″'], '"', $height);

        $this->merge(['height' => mb_trim($height) === '' ? null : mb_trim($height)]);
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

        $height = $data['height'] ?? null;
        unset($data['height']);

        if ($height !== null) {
            preg_match(self::HEIGHT_PATTERN, $height, $matches);
            $data['height_inches'] = ((int) $matches[1] * 12) + (int) ($matches[2] ?? 0);
        }

        return $data;
    }
}
