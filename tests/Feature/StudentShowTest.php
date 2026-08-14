<?php

declare(strict_types=1);

use App\Models\User;

describe('Student show authorization', function () {
    test('teacher can view their own student', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($teacher)->get(route('students.show', $student))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('students/Show')
                ->where('student.id', $student->id)
            );
    });

    test('teacher cannot view another teachers student', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher2)->create();

        $this->actingAs($teacher1)->get(route('students.show', $student))
            ->assertForbidden();
    });

    test('student cannot view their own page', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($student)->get(route('students.show', $student))
            ->assertForbidden();
    });

    test('guest cannot view student page', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->get(route('students.show', $student))
            ->assertRedirect(route('login'));
    });
});
