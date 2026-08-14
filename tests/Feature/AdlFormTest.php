<?php

declare(strict_types=1);

use App\Models\Adl;
use App\Models\Patient;
use App\Models\User;

describe('ADL storage', function () {
    test('teacher can record ADL for their patient', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.adls.store', $patient), [
                'bathing' => ['shower'],
                'activity' => ['upadlib'],
                'mobility' => ['x2qshift'],
                'observations' => 'Patient is alert and oriented',
            ])
            ->assertRedirect();

        $adl = Adl::firstWhere('patient_id', $patient->id);

        expect($adl)->not->toBeNull()
            ->and($adl->bathing)->toBe(['shower'])
            ->and($adl->activity)->toBe(['upadlib'])
            ->and($adl->observations)->toBe('Patient is alert and oriented');
    });

    test('invalid enum values are rejected', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)
            ->post(route('patients.adls.store', $patient), [
                'bathing' => ['notarealenum'],
            ])
            ->assertSessionHasErrors('bathing.0');
    });

    test('teacher cannot record ADL on another teachers patient', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher2, 'user')->create();

        $this->actingAs($teacher1)
            ->post(route('patients.adls.store', $patient), ['observations' => 'test'])
            ->assertForbidden();
    });
});

test('ADL can be soft-deleted and restored', function () {
    $teacher = User::factory()->teacher()->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $adl = Adl::factory()->for($patient)->for($teacher, 'user')->create();

    $this->actingAs($teacher)->delete(route('adls.destroy', $adl))->assertRedirect();
    expect($adl->fresh()->trashed())->toBeTrue();

    $this->actingAs($teacher)->post(route('adls.restore', $adl->id))->assertRedirect();
    expect($adl->fresh()->trashed())->toBeFalse();
});
