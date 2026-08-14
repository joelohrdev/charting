<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Appetite;
use App\Enums\EmesisAmount;
use App\Enums\EmesisCharacteristics;
use App\Enums\StoolAmount;
use App\Enums\StoolCharacteristics;
use App\Enums\UnableToEatDrink;
use App\Enums\UrineCharacteristics;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IntakeStoreRequest extends FormRequest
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
            'appetite' => ['nullable', 'array'],
            'appetite.*' => [Rule::enum(Appetite::class)],
            'appetite_comment' => ['nullable', 'string', 'max:1000'],
            'unable_to_eat_drink' => ['nullable', 'array'],
            'unable_to_eat_drink.*' => [Rule::enum(UnableToEatDrink::class)],
            'unable_to_eat_drink_comment' => ['nullable', 'string', 'max:1000'],
            'percentage_eaten' => ['nullable', 'integer', 'min:0', 'max:100'],
            'liquids' => ['nullable', 'integer', 'min:0'],
            'urine' => ['nullable', 'integer', 'min:0'],
            'unmeasured_urine_occurrence' => ['nullable', 'integer', 'min:0'],
            'urine_characteristics' => ['nullable', 'array'],
            'urine_characteristics.*' => [Rule::enum(UrineCharacteristics::class)],
            'urine_characteristics_comment' => ['nullable', 'string', 'max:1000'],
            'stool' => ['nullable', 'integer', 'min:0'],
            'stool_amount' => ['nullable', 'array'],
            'stool_amount.*' => [Rule::enum(StoolAmount::class)],
            'stool_amount_comment' => ['nullable', 'string', 'max:1000'],
            'unmeasured_stool_occurrence' => ['nullable', 'integer', 'min:0'],
            'stool_characteristics' => ['nullable', 'array'],
            'stool_characteristics.*' => [Rule::enum(StoolCharacteristics::class)],
            'stool_characteristics_comment' => ['nullable', 'string', 'max:1000'],
            'unmeasured_emesis_occurrence' => ['nullable', 'integer', 'min:0'],
            'emesis_characteristics' => ['nullable', 'array'],
            'emesis_characteristics.*' => [Rule::enum(EmesisCharacteristics::class)],
            'emesis_characteristics_comment' => ['nullable', 'string', 'max:1000'],
            'emesis_amount' => ['nullable', 'array'],
            'emesis_amount.*' => [Rule::enum(EmesisAmount::class)],
            'emesis_amount_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
