<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;

describe('User roles', function () {
    test('admin users can be created', function () {
        $admin = User::factory()->admin()->create();

        expect($admin->is_admin)->toBeTrue()
            ->and($admin->role)->toBeNull()
            ->and($admin->teacher_id)->toBeNull();
    });

    test('teacher users can be created', function () {
        $teacher = User::factory()->teacher()->create();

        expect($teacher->is_admin)->toBeFalse()
            ->and($teacher->role)->toBe(Role::TEACHER)
            ->and($teacher->teacher_id)->toBeNull();
    });

    test('student users can be created', function () {
        $student = User::factory()->student()->create();

        expect($student->is_admin)->toBeFalse()
            ->and($student->role)->toBe(Role::STUDENT);
    });

    test('student can be assigned to a teacher', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        expect($student->teacher_id)->toBe($teacher->id)
            ->and($student->role)->toBe(Role::STUDENT);
    });
});

describe('User role helper methods', function () {
    test('isTeacher returns true for teachers', function () {
        expect(User::factory()->teacher()->create()->isTeacher())->toBeTrue();
    });

    test('isTeacher returns false for non-teachers', function () {
        expect(User::factory()->student()->create()->isTeacher())->toBeFalse()
            ->and(User::factory()->admin()->create()->isTeacher())->toBeFalse();
    });

    test('isStudent returns true for students', function () {
        expect(User::factory()->student()->create()->isStudent())->toBeTrue();
    });

    test('isStudent returns false for non-students', function () {
        expect(User::factory()->teacher()->create()->isStudent())->toBeFalse()
            ->and(User::factory()->admin()->create()->isStudent())->toBeFalse();
    });
});

describe('User relationships', function () {
    test('teacher can have multiple students', function () {
        $teacher = User::factory()->teacher()->create();
        $students = User::factory()->count(3)->forTeacher($teacher)->create();

        expect($teacher->students)->toHaveCount(3)
            ->and($teacher->students->pluck('id')->sort()->values()->all())
            ->toBe($students->pluck('id')->sort()->values()->all());
    });

    test('student belongs to a teacher', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        expect($student->teacher)->not->toBeNull()
            ->and($student->teacher->id)->toBe($teacher->id);
    });

    test('teacher has no teacher assigned', function () {
        expect(User::factory()->teacher()->create()->teacher)->toBeNull();
    });
});

describe('User helper methods', function () {
    test('initials returns correct initials for two-word name', function () {
        expect(User::factory()->create(['name' => 'John Doe'])->initials())->toBe('JD');
    });

    test('initials returns correct initials for single-word name', function () {
        expect(User::factory()->create(['name' => 'John'])->initials())->toBe('J');
    });

    test('initials returns correct initials for multi-word name', function () {
        expect(User::factory()->create(['name' => 'John Michael Doe'])->initials())->toBe('JM');
    });
});
