<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;

test('admin can see teachers list', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(3)->teacher()->create();

    $this->actingAs($admin)->get(route('teachers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('teachers/Index')
            ->has('teachers.data', 3)
        );
});

test('non-admin cannot access teachers list', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('teachers.index'))
        ->assertForbidden();
});

test('teachers index includes student count', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    User::factory()->count(2)->forTeacher($teacher)->create();

    $this->actingAs($admin)->get(route('teachers.index'))
        ->assertInertia(fn ($page) => $page
            ->where('teachers.data.0.students_count', 2)
        );
});

test('teacher invites list only shows instructor invitations', function () {
    $admin = User::factory()->admin()->create();
    $teacherInvitation = Invitation::factory()->create(['role' => Role::TEACHER, 'invited_by' => $admin->id, 'teacher_id' => null]);
    Invitation::factory()->count(2)->create();

    $this->actingAs($admin)->get(route('teachers.invites'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('teachers/Invites')
            ->has('invitations.data', 1)
            ->where('invitations.data.0.email', $teacherInvitation->email)
        );
});
