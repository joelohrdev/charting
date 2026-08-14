<?php

declare(strict_types=1);

use App\Models\User;

describe('Student index visibility', function () {
    test('teacher only sees their own students', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();

        $teacher1Students = User::factory()->count(3)->forTeacher($teacher1)->create();
        $teacher2Students = User::factory()->count(2)->forTeacher($teacher2)->create();

        $response = $this->actingAs($teacher1)->get(route('students.index'));

        $response->assertInertia(fn ($page) => $page
            ->component('students/Index')
            ->has('students.data', 3)
            ->where('students.data.0.id', fn ($id) => in_array($id, $teacher1Students->pluck('id')->all()))
        );
    });

    test('teacher with no students sees empty list', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get(route('students.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('students/Index')
                ->has('students.data', 0)
            );
    });

    test('students.deleted shows only soft-deleted students', function () {
        $teacher = User::factory()->teacher()->create();
        $alive = User::factory()->forTeacher($teacher)->create();
        $deleted = User::factory()->forTeacher($teacher)->create();
        $deleted->delete();

        $this->actingAs($teacher)->get(route('students.deleted'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('students/Deleted')
                ->has('students.data', 1)
                ->where('students.data.0.id', $deleted->id)
            );
    });
});

describe('Student delete + restore', function () {
    test('teacher can soft-delete their student', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($teacher)
            ->delete(route('students.destroy', $student))
            ->assertRedirect();

        expect($student->fresh()->trashed())->toBeTrue();
    });

    test('teacher cannot delete another teachers student', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher2)->create();

        $this->actingAs($teacher1)
            ->delete(route('students.destroy', $student))
            ->assertForbidden();

        expect($student->fresh()->trashed())->toBeFalse();
    });

    test('teacher can restore their soft-deleted student', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();
        $student->delete();

        $this->actingAs($teacher)
            ->post(route('students.restore', $student->id))
            ->assertRedirect();

        expect($student->fresh()->trashed())->toBeFalse();
    });
});
