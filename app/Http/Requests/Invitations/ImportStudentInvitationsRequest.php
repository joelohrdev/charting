<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitations;

use App\Models\Invitation;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class ImportStudentInvitationsRequest extends FormRequest
{
    public const string EMAIL_DOMAIN = '@student.techcampus.org';

    public const int MAX_STUDENTS = 200;

    public function authorize(): bool
    {
        return $this->user()->can('create-student', Invitation::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'studentIds' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $studentIds = $this->studentIds();

                    if ($studentIds->isEmpty()) {
                        $fail('Enter at least one student ID.');

                        return;
                    }

                    if ($studentIds->count() > self::MAX_STUDENTS) {
                        $fail('Import at most '.self::MAX_STUDENTS.' student IDs at a time.');

                        return;
                    }

                    $invalidIds = $studentIds->reject(
                        fn (string $studentId): bool => mb_strlen($studentId) <= 64
                            && preg_match('/^[A-Za-z0-9._-]+$/', $studentId) === 1,
                    );

                    if ($invalidIds->isNotEmpty()) {
                        $fail('These are not valid student IDs: '.$invalidIds->implode(', ').'.');
                    }
                },
            ],
        ];
    }

    /**
     * The unique student IDs in the pasted list. IDs may be separated by new
     * lines, commas, semicolons or spaces, and a full student address is
     * reduced to its ID.
     *
     * @return Collection<int, string>
     */
    public function studentIds(): Collection
    {
        return Str::of((string) $this->input('studentIds'))
            ->split('/[\s,;]+/')
            ->map(fn (string $studentId): string => (string) Str::of($studentId)
                ->trim()
                ->replaceEnd(self::EMAIL_DOMAIN, ''))
            ->filter()
            ->unique()
            ->values();
    }
}
