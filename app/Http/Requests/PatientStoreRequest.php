<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PatientStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isStudent();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'mrn' => ['required', 'string', 'max:255'],
            'room' => ['required', 'string', 'max:255'],
            'admission_date' => ['required', 'date', 'before_or_equal:today'],
            'attending_md' => ['required', 'string', 'max:255'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'diet_order' => ['required', 'string', 'max:255'],
            'activity_level' => ['required', 'string', 'max:255'],
            'procedure' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:255'],
            'isolation' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:255'],
        ];
    }
}
