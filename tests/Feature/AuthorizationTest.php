<?php

declare(strict_types=1);

use App\Models\User;

describe('Teacher index authorization', function () {
    test('admin can access teachers index', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('teachers.index'))
            ->assertOk();
    });

    test('teacher cannot access teachers index', function () {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('teachers.index'))
            ->assertForbidden();
    });

    test('student cannot access teachers index', function () {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('teachers.index'))
            ->assertForbidden();
    });

    test('guest cannot access teachers index', function () {
        $this->get(route('teachers.index'))
            ->assertRedirect(route('login'));
    });
});

describe('Teacher invites authorization', function () {
    test('admin can access teacher invites', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('teachers.invites'))
            ->assertOk();
    });

    test('teacher cannot access teacher invites', function () {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('teachers.invites'))
            ->assertForbidden();
    });

    test('student cannot access teacher invites', function () {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('teachers.invites'))
            ->assertForbidden();
    });
});

describe('Student index authorization', function () {
    test('admin can access students index', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('students.index'))
            ->assertOk();
    });

    test('teacher can access students index', function () {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('students.index'))
            ->assertOk();
    });

    test('student cannot access students index', function () {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('students.index'))
            ->assertForbidden();
    });

    test('guest cannot access students index', function () {
        $this->get(route('students.index'))
            ->assertRedirect(route('login'));
    });
});

describe('Dashboard authorization', function () {
    test('admin can access dashboard', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk();
    });

    test('teacher can access dashboard', function () {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('dashboard'))
            ->assertOk();
    });

    test('student can access dashboard', function () {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('dashboard'))
            ->assertOk();
    });
});
