<?php

declare(strict_types=1);

use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;

describe('Vitals storage', function () {
    test('teacher can record vitals for their patient', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.vitals.store', $patient), [
                'temperature' => 98.6,
                'temperature_source' => 'oral',
                'heart_rate' => 72,
                'systolic' => 120,
                'diastolic' => 80,
                'sp02' => 98,
            ])
            ->assertRedirect();

        $vital = Vital::firstWhere('patient_id', $patient->id);

        expect($vital)->not->toBeNull()
            ->and($vital->temperature)->toBe(986)
            ->and($vital->user_id)->toBe($teacher->id);
    });

    test('temperature out of range is rejected', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.vitals.store', $patient), [
                'temperature' => 200,
            ])
            ->assertSessionHasErrors('temperature');
    });

    test('teacher cannot record vitals on another teachers patient', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher2, 'user')->create();

        $this->actingAs($teacher1)
            ->post(route('patients.vitals.store', $patient), ['heart_rate' => 80])
            ->assertForbidden();
    });
});

describe('Vitals deletion + restoration', function () {
    test('teacher can soft-delete a vital', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();
        $vital = Vital::factory()->for($patient)->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->delete(route('vitals.destroy', $vital))
            ->assertRedirect();

        $vital->refresh();
        expect($vital->trashed())->toBeTrue()
            ->and($vital->deleted_by)->toBe($teacher->id);
    });

    test('teacher can restore a soft-deleted vital', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();
        $vital = Vital::factory()->for($patient)->for($teacher, 'user')->create();
        $vital->update(['deleted_by' => $teacher->id]);
        $vital->delete();

        $this->actingAs($teacher)
            ->post(route('vitals.restore', $vital->id))
            ->assertRedirect();

        $vital->refresh();
        expect($vital->trashed())->toBeFalse();
    });
});

test('vitals model casts work correctly', function () {
    $teacher = User::factory()->teacher()->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $vital = Vital::factory()->for($patient)->for($teacher, 'user')->create([
        'pain_descriptors' => ['sharp', 'aching'],
    ]);

    expect($vital->fresh()->pain_descriptors)->toBe(['sharp', 'aching']);
});

describe('Height and weight', function () {
    test('student charts height in feet and inches and weight in kilograms', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($student)
            ->post(route('patients.vitals.store', $patient), [
                'height' => '5\'6"',
                'weight_kg' => 72.5,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $vital = Vital::firstWhere('patient_id', $patient->id);

        expect($vital->height_inches)->toBe(66)
            ->and($vital->weight_kg)->toBe(72.5)
            ->and($vital->user_id)->toBe($student->id);
    });

    test('accepted height formats are converted to inches', function (string $height, int $inches) {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.vitals.store', $patient), ['height' => $height])
            ->assertSessionHasNoErrors();

        expect(Vital::firstWhere('patient_id', $patient->id)->height_inches)->toBe($inches);
    })->with([
        'with space' => ['5\' 6"', 66],
        'no inch mark' => ['5\'11', 71],
        'feet only' => ['6\'', 72],
        'zero inches' => ['5\'0"', 60],
        'smart quotes' => ['5’6”', 66],
    ]);

    test('malformed height is rejected', function (string $height) {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.vitals.store', $patient), ['height' => $height])
            ->assertSessionHasErrors('height');

        expect(Vital::count())->toBe(0);
    })->with(['66', '5.5', '5\'12"', '5 ft 6 in', '9\'0"']);

    test('weight must be a sensible kilogram value', function (mixed $weight) {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.vitals.store', $patient), ['weight_kg' => $weight])
            ->assertSessionHasErrors('weight_kg');
    })->with(['heavy', 0, 501, 72.55]);
});
