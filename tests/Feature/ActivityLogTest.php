<?php

declare(strict_types=1);

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Adl;
use App\Models\Intake;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;

function chartingStudent(): array
{
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    return [$teacher, $student, $patient];
}

test('signing in stamps the last login and records it', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $user->refresh();

    expect($user->last_login_at)->not->toBeNull()
        ->and(ActivityLog::where('user_id', $user->id)
            ->where('action', ActivityAction::SIGNED_IN)
            ->exists())->toBeTrue();
});

test('charting vitals is recorded against the student', function () {
    [$teacher, $student, $patient] = chartingStudent();

    Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
    ]);

    $entry = ActivityLog::where('user_id', $student->id)->first();

    expect($entry)->not->toBeNull()
        ->and($entry->action)->toBe(ActivityAction::CHARTED_VITALS)
        ->and($entry->properties['patient_name'])->toBe($patient->name);
});

test('voiding an entry is recorded against whoever voided it', function () {
    [$teacher, $student, $patient] = chartingStudent();

    $vital = Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
    ]);

    $vital->update(['deleted_by' => $teacher->id]);
    $vital->delete();

    expect(ActivityLog::where('user_id', $teacher->id)
        ->where('action', ActivityAction::VOIDED_VITALS)
        ->exists())->toBeTrue();
});

test('intake and ADL entries are recorded too', function () {
    [$teacher, $student, $patient] = chartingStudent();

    Intake::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);
    Adl::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);

    expect(ActivityLog::where('user_id', $student->id)->where('action', ActivityAction::CHARTED_INTAKE)->exists())->toBeTrue()
        ->and(ActivityLog::where('user_id', $student->id)->where('action', ActivityAction::CHARTED_ADL)->exists())->toBeTrue();
});

test('admitting a patient is recorded against the instructor', function () {
    $teacher = User::factory()->teacher()->create();

    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    expect(ActivityLog::where('user_id', $teacher->id)
        ->where('action', ActivityAction::ADMITTED_PATIENT)
        ->exists())->toBeTrue()
        ->and($patient->exists)->toBeTrue();
});

test('an instructor sees their student activity feed', function () {
    [$teacher, $student, $patient] = chartingStudent();

    Vital::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);

    $this->actingAs($teacher)
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertInertia(
            fn ($page) => $page
                ->component('students/Show')
                ->has('activity.data', 1)
                ->where('activity.data.0.action', 'charted_vitals')
                ->where('totals.vitals', 1)
                ->where('totals.patients', 1)
        );
});

test('an instructor sees last login on the roster', function () {
    $teacher = User::factory()->teacher()->create();
    User::factory()->forTeacher($teacher)->create(['last_login_at' => now()->subHour()]);

    $this->actingAs($teacher)
        ->get(route('students.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('students.data.0.last_login_at'));
});

test('an instructor cannot see another instructors student', function () {
    [$teacher, $student] = chartingStudent();
    $other = User::factory()->teacher()->create();

    $this->actingAs($other)
        ->get(route('students.show', $student))
        ->assertForbidden();
});

test('activity recorded while impersonating is marked as such', function () {
    [$teacher, $student, $patient] = chartingStudent();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('impersonate.store', $student));

    $this->post(route('patients.vitals.store', $patient), [
        'temperature' => 98.6,
        'heart_rate' => 72,
    ]);

    $entry = ActivityLog::where('user_id', $student->id)
        ->where('action', ActivityAction::CHARTED_VITALS)
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->properties['impersonated_by'])->toBe($admin->id);
});

test('returning from impersonation does not disturb the admin last login', function () {
    $admin = User::factory()->admin()->create(['last_login_at' => null]);
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($admin)->post(route('impersonate.store', $teacher));
    $this->delete(route('impersonate.destroy'));

    expect($admin->fresh()->last_login_at)->toBeNull()
        ->and(ActivityLog::where('user_id', $admin->id)
            ->where('action', ActivityAction::SIGNED_IN)
            ->exists())->toBeFalse();
});

test('recording can be suspended', function () {
    [$teacher, $student, $patient] = chartingStudent();

    ActivityLog::query()->delete();

    ActivityLog::withoutRecording(function () use ($patient, $student) {
        Vital::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);
    });

    expect(ActivityLog::count())->toBe(0);
});
