<?php

declare(strict_types=1);

use App\Models\Patient;
use App\Models\User;

function patientPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'John Doe',
        'gender' => 'Male',
        'birth_date' => '1990-01-01',
        'mrn' => 'MRN001',
        'room' => '101',
        'admission_date' => now()->subDay()->toDateTimeString(),
        'attending_md' => 'Dr. Smith',
        'diagnosis' => 'Diabetes',
        'diet_order' => 'Regular',
        'activity_level' => 'Ambulatory',
        'procedure' => 'Surgery',
        'status' => 'Stable',
        'isolation' => 'None',
        'unit' => 'ICU',
    ], $overrides);
}

describe('Patient create page access', function () {
    test('teacher can view create form', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get(route('patients.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('patients/Create'));
    });

    test('admin can view create form', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('patients.create'))
            ->assertOk();
    });

    test('student cannot view create form', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($student)->get(route('patients.create'))->assertForbidden();
    });
});

describe('Patient store', function () {
    test('teacher can create a patient', function () {
        $teacher = User::factory()->teacher()->create();

        $response = $this->actingAs($teacher)
            ->post(route('patients.store'), patientPayload());

        $patient = Patient::firstWhere('mrn', 'MRN001');

        expect($patient)->not->toBeNull()
            ->and($patient->user_id)->toBe($teacher->id)
            ->and($patient->uuid)->not->toBeNull();

        $response->assertRedirect(route('patients.show', $patient));
    });

    test('student cannot store a patient', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($student)->post(route('patients.store'), patientPayload())
            ->assertForbidden();
    });

    test('validation errors are returned for missing fields', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->from(route('patients.create'))
            ->post(route('patients.store'), [])
            ->assertSessionHasErrors([
                'name', 'gender', 'birth_date', 'mrn', 'room',
                'admission_date', 'attending_md', 'diagnosis',
            ]);
    });

    test('birth_date must be in the past', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->from(route('patients.create'))
            ->post(route('patients.store'), patientPayload([
                'birth_date' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('birth_date');
    });
});
