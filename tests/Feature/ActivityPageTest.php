<?php

declare(strict_types=1);

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/**
 * @param  array<string, mixed>  $attributes
 */
function activityFor(User $user, ActivityAction $action, array $attributes = []): ActivityLog
{
    return ActivityLog::factory()->forUser($user)->action($action)->create($attributes);
}

test('an instructor sees only their own students\' activity', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $otherStudent = User::factory()->forTeacher(User::factory()->teacher()->create())->create();

    $ownEntry = activityFor($student, ActivityAction::CHARTED_VITALS);
    activityFor($otherStudent, ActivityAction::CHARTED_VITALS);
    activityFor($teacher, ActivityAction::SIGNED_IN);

    $this->actingAs($teacher)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('activity/Index')
            ->has('activity.data', 1)
            ->where('activity.data.0.id', $ownEntry->id)
            ->where('activity.data.0.student.name', $student->name)
            ->has('options.students', 1));
});

test('a removed student\'s history stays on the page', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    activityFor($student, ActivityAction::CHARTED_ADL);
    $student->delete();

    $this->actingAs($teacher)
        ->get(route('activity.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('activity.data', 1)
            ->where('options.students.0.label', "{$student->name} (removed)"));
});

test('activity can be filtered by student', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $classmate = User::factory()->forTeacher($teacher)->create();
    $entry = activityFor($student, ActivityAction::CHARTED_VITALS);
    activityFor($classmate, ActivityAction::CHARTED_VITALS);

    $this->actingAs($teacher)
        ->get(route('activity.index', ['student' => $student->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('activity.data', 1)
            ->where('activity.data.0.id', $entry->id)
            ->where('filters.student', $student->id));
});

test('filtering by another instructor\'s student shows nothing', function () {
    $teacher = User::factory()->teacher()->create();
    $otherStudent = User::factory()->forTeacher(User::factory()->teacher()->create())->create();
    activityFor($otherStudent, ActivityAction::CHARTED_VITALS);

    $this->actingAs($teacher)
        ->get(route('activity.index', ['student' => $otherStudent->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('activity.data', 0));
});

test('activity can be filtered by patient', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $entry = activityFor($student, ActivityAction::CHARTED_VITALS, ['properties' => ['patient_id' => 7, 'patient_name' => 'A']]);
    activityFor($student, ActivityAction::CHARTED_VITALS, ['properties' => ['patient_id' => 8, 'patient_name' => 'B']]);
    activityFor($student, ActivityAction::SIGNED_IN);

    $this->actingAs($teacher)
        ->get(route('activity.index', ['patient' => 7]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('activity.data', 1)
            ->where('activity.data.0.id', $entry->id));
});

test('activity can be filtered by action', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $void = activityFor($student, ActivityAction::VOIDED_INTAKE);
    activityFor($student, ActivityAction::CHARTED_INTAKE);

    $this->actingAs($teacher)
        ->get(route('activity.index', ['action' => ActivityAction::VOIDED_INTAKE->value]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('activity.data', 1)
            ->where('activity.data.0.id', $void->id));
});

test('activity can be filtered by date range', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    activityFor($student, ActivityAction::SIGNED_IN, ['created_at' => '2026-11-01 09:00:00']);
    $inRange = activityFor($student, ActivityAction::SIGNED_IN, ['created_at' => '2026-11-10 23:30:00']);
    activityFor($student, ActivityAction::SIGNED_IN, ['created_at' => '2026-11-20 09:00:00']);

    $this->actingAs($teacher)
        ->get(route('activity.index', ['from' => '2026-11-05', 'to' => '2026-11-10']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('activity.data', 1)
            ->where('activity.data.0.id', $inRange->id));
});

test('invalid filters are rejected', function (array $query) {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('activity.index', $query))
        ->assertSessionHasErrors();
})->with([
    'unknown action' => [['action' => 'deleted_everything']],
    'instructor-only action' => [['action' => ActivityAction::ADMITTED_PATIENT->value]],
    'malformed date' => [['from' => 'yesterday']],
    'range ends before it starts' => [['from' => '2026-11-10', 'to' => '2026-11-01']],
]);

test('an administrator sees every student\'s activity', function () {
    $admin = User::factory()->admin()->create();
    activityFor(User::factory()->forTeacher(User::factory()->teacher()->create())->create(), ActivityAction::SIGNED_IN);
    activityFor(User::factory()->forTeacher(User::factory()->teacher()->create())->create(), ActivityAction::SIGNED_IN);

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('activity.data', 2));
});

test('students cannot see the activity page', function () {
    $student = User::factory()->forTeacher(User::factory()->teacher()->create())->create();

    $this->actingAs($student)
        ->get(route('activity.index'))
        ->assertForbidden();
});
