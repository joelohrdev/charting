<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;

/**
 * The seeded observers would otherwise write log rows for every entry these
 * tests create; the feed itself is covered in ActivityLogTest.
 */
function withoutLogging(callable $callback): mixed
{
    return ActivityLog::withoutRecording($callback);
}

test('a patient observed within the interval is not overdue', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create([
        'user_id' => $teacher->id,
        'admission_date' => now()->subDays(3),
    ]);

    withoutLogging(fn () => Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
        'created_at' => now()->subHour(),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->has('overdue', 0)
    );
});

test('a patient not observed for over four hours is overdue', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create([
        'user_id' => $teacher->id,
        'admission_date' => now()->subDays(3),
    ]);

    withoutLogging(fn () => Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
        'created_at' => now()->subHours(7),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->has('overdue', 1)
            ->where('overdue.0.id', $patient->id)
            ->where('overdue.0.minutes_overdue', fn ($minutes) => $minutes >= 419)
            // Carbon 3 hands back a float; the reading must be whole minutes.
            ->where('overdue.0.minutes_overdue', fn ($minutes) => is_int($minutes))
    );
});

test('a never observed patient is measured from admission', function () {
    $teacher = User::factory()->teacher()->create();

    // Admitted moments ago: not yet due, so it must not be flagged.
    withoutLogging(fn () => Patient::factory()->create([
        'user_id' => $teacher->id,
        'admission_date' => now()->subMinutes(10),
    ]));

    $overdue = withoutLogging(fn () => Patient::factory()->create([
        'user_id' => $teacher->id,
        'admission_date' => now()->subHours(9),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->has('overdue', 1)
            ->where('overdue.0.id', $overdue->id)
            ->where('overdue.0.last_vitals_at', null)
    );
});

test('voided observations do not count as having been charted', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create([
        'user_id' => $teacher->id,
        'admission_date' => now()->subDays(2),
    ]);

    withoutLogging(function () use ($patient, $student) {
        $vital = Vital::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $student->id,
            'created_at' => now()->subMinutes(30),
        ]);

        $vital->delete();
    });

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->has('overdue', 1)
    );
});

test('another instructors patients are not listed', function () {
    $teacher = User::factory()->teacher()->create();
    $other = User::factory()->teacher()->create();

    withoutLogging(fn () => Patient::factory()->create([
        'user_id' => $other->id,
        'admission_date' => now()->subDays(4),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->has('overdue', 0)
    );
});

test('a student who charted recently is not flagged as quiet', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    withoutLogging(fn () => Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
        'created_at' => now()->subHours(2),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->has('quiet', 0)
    );
});

test('a student who has charted nothing is flagged', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create(['last_login_at' => null]);

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->has('quiet', 1)
            ->where('quiet.0.id', $student->id)
            ->where('quiet.0.never_charted', true)
            ->where('quiet.0.never_signed_in', true)
    );
});

test('a student whose last entry is stale is flagged', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    withoutLogging(fn () => Vital::factory()->create([
        'patient_id' => $patient->id,
        'user_id' => $student->id,
        'created_at' => now()->subDays(4),
    ]));

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->has('quiet', 1)
            ->where('quiet.0.never_charted', false)
    );
});

test('the quietest student sorts first', function () {
    $teacher = User::factory()->teacher()->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    $recent = User::factory()->forTeacher($teacher)->create(['name' => 'Recent']);
    $ancient = User::factory()->forTeacher($teacher)->create(['name' => 'Ancient']);

    withoutLogging(function () use ($patient, $recent, $ancient) {
        Vital::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $recent->id,
            'created_at' => now()->subDays(3),
        ]);
        Vital::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $ancient->id,
            'created_at' => now()->subDays(20),
        ]);
    });

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->has('quiet', 2)
            ->where('quiet.0.name', 'Ancient')
    );
});

test('students belonging to another instructor are not flagged', function () {
    $teacher = User::factory()->teacher()->create();
    $other = User::factory()->teacher()->create();
    User::factory()->forTeacher($other)->create();

    $this->actingAs($teacher)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->has('quiet', 0)
    );
});
