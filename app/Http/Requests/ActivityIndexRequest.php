<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ActivityAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ActivityIndexRequest extends FormRequest
{
    /**
     * The actions a student can take, which are the ones worth filtering by.
     * Admitting and importing patients are instructor actions.
     *
     * @return list<ActivityAction>
     */
    public static function studentActions(): array
    {
        return array_values(array_filter(
            ActivityAction::cases(),
            fn (ActivityAction $action): bool => ! in_array(
                $action,
                [ActivityAction::ADMITTED_PATIENT, ActivityAction::IMPORTED_PATIENTS],
                true,
            ),
        ));
    }

    public function authorize(): bool
    {
        return $this->user()->can('viewStudentPages');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student' => ['nullable', 'integer'],
            'patient' => ['nullable', 'integer'],
            'action' => ['nullable', Rule::enum(ActivityAction::class)->only(self::studentActions())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * The filters in force, with anything absent left as null.
     *
     * @return array{student: int|null, patient: int|null, action: string|null, from: string|null, to: string|null}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'student' => isset($validated['student']) ? (int) $validated['student'] : null,
            'patient' => isset($validated['patient']) ? (int) $validated['patient'] : null,
            'action' => $validated['action'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ];
    }
}
