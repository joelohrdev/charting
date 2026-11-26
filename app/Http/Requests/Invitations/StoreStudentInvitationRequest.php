<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitations;

use App\Models\Invitation;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class StoreStudentInvitationRequest extends FormRequest
{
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
            'studentId' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9._-]+$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $email = $value.'@student.techcampus.org';

                    if (User::where('email', $email)->exists()) {
                        $fail('This student ID is already registered.');
                    }

                    if (Invitation::where('email', $email)->exists()) {
                        $fail('This student ID already has a pending invitation.');
                    }
                },
            ],
        ];
    }

    public function email(): string
    {
        return $this->string('studentId').'@student.techcampus.org';
    }
}
