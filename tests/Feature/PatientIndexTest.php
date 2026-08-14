<?php

declare(strict_types=1);

use App\Models\Patient;
use App\Models\User;

describe('Patient index access', function () {
    test('admin sees all patients', function () {
        $admin = User::factory()->admin()->create();
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();

        Patient::factory()->for($teacher1, 'user')->create();
        Patient::factory()->for($teacher2, 'user')->create();

        $this->actingAs($admin)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('patients/Index')
                ->has('patients.data', 2)
            );
    });

    test('teacher only sees their own patients', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();

        Patient::factory()->count(3)->for($teacher1, 'user')->create();
        Patient::factory()->count(2)->for($teacher2, 'user')->create();

        $this->actingAs($teacher1)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('patients.data', 3));
    });

    test('student sees their teachers patients', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();
        Patient::factory()->count(2)->for($teacher, 'user')->create();

        $other = User::factory()->teacher()->create();
        Patient::factory()->for($other, 'user')->create();

        $this->actingAs($student)->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('patients.data', 2));
    });

    test('guest cannot access patients', function () {
        $this->get(route('patients.index'))->assertRedirect(route('login'));
    });
});

describe('Patient search', function () {
    test('filters by name', function () {
        $teacher = User::factory()->teacher()->create();
        Patient::factory()->for($teacher, 'user')->create(['name' => 'Alice Allen']);
        Patient::factory()->for($teacher, 'user')->create(['name' => 'Bob Brown']);

        $this->actingAs($teacher)->get(route('patients.index', ['search' => 'Alice']))
            ->assertInertia(fn ($page) => $page
                ->has('patients.data', 1)
                ->where('patients.data.0.name', 'Alice Allen')
            );
    });
});

describe('Patient show authorization', function () {
    test('teacher can view their own patient', function () {
        $teacher = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($teacher)->get(route('patients.show', $patient))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('patient.id', $patient->id));
    });

    test('teacher cannot view another teachers patient', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $patient = Patient::factory()->for($teacher2, 'user')->create();

        $this->actingAs($teacher1)->get(route('patients.show', $patient))
            ->assertForbidden();
    });

    test('student can view their teachers patient', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();
        $patient = Patient::factory()->for($teacher, 'user')->create();

        $this->actingAs($student)->get(route('patients.show', $patient))->assertOk();
    });
});
