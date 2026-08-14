<?php

declare(strict_types=1);

use App\Models\Intake;
use App\Models\Patient;
use App\Models\User;

describe('Intake storage', function () {
    test('teacher can record intake for their patient', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.intakes.store', $patient), [
                'appetite' => ['good'],
                'percentage_eaten' => 75,
                'liquids' => 500,
                'urine' => 400,
                'urine_characteristics' => ['clear', 'yellow'],
            ])
            ->assertRedirect();

        $intake = Intake::firstWhere('patient_id', $patient->id);

        expect($intake)->not->toBeNull()
            ->and($intake->appetite)->toBe(['good'])
            ->and($intake->percentage_eaten)->toBe(75)
            ->and($intake->urine_characteristics)->toBe(['clear', 'yellow']);
    });

    test('percentage_eaten validation enforces 0-100 range', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.intakes.store', $patient), ['percentage_eaten' => 150])
            ->assertSessionHasErrors('percentage_eaten');
    });

    test('teacher cannot record intake on another teachers patient', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher2, 'user')->create();

        $this->actingAs($teacher1)
            ->post(route('patients.intakes.store', $patient), ['liquids' => 100])
            ->assertForbidden();
    });
});

test('intake can be soft-deleted and restored', function () {
    $teacher = User::factory()->teacher()->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $intake = Intake::factory()->for($patient)->for($teacher, 'user')->create();

    $this->actingAs($teacher)->delete(route('intakes.destroy', $intake))->assertRedirect();
    expect($intake->fresh()->trashed())->toBeTrue();

    $this->actingAs($teacher)->post(route('intakes.restore', $intake->id))->assertRedirect();
    expect($intake->fresh()->trashed())->toBeFalse();
});
