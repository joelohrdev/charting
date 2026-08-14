<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitations;

use App\Models\Invitation;
use Illuminate\Foundation\Http\FormRequest;

final class StoreTeacherInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create-teacher', Invitation::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'unique:users,email',
                'unique:invitations,email',
            ],
        ];
    }
}
