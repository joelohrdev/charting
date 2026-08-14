<?php

declare(strict_types=1);

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Adl;
use App\Models\Intake;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;

/**
 * Entries created before the log existed leave the audit trail empty beside
 * non-zero totals, so these all start from a database with the log wiped.
 */
function chartedWithoutLog(): array
{
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();

    // The patient is created muted too, or its admission would be logged and
    // the trail would not start empty.
    [$patient, $vital] = ActivityLog::withoutRecording(function () use ($teacher, $student): array {
        $patient = Patient::factory()->create(['user_id' => $teacher->id]);

        return [$patient, Vital::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $student->id,
            'created_at' => now()->subDays(2),
        ])];
    });

    return [$teacher, $student, $patient, $vital];
}

test('it writes entries for charting that predates the log', function () {
    [, $student, $patient, $vital] = chartedWithoutLog();

    expect(ActivityLog::count())->toBe(0);

    $this->artisan('activity:backfill')->assertSuccessful();

    $entry = ActivityLog::where('user_id', $student->id)
        ->where('action', ActivityAction::CHARTED_VITALS)
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->subject_id)->toBe($vital->id)
        ->and($entry->properties['patient_name'])->toBe($patient->name);
});

test('backfilled entries carry the timestamp of the work, not of the backfill', function () {
    [, , , $vital] = chartedWithoutLog();

    $this->artisan('activity:backfill');

    $entry = ActivityLog::where('subject_id', $vital->id)
        ->where('action', ActivityAction::CHARTED_VITALS)
        ->first();

    expect($entry->created_at->toDateTimeString())
        ->toBe($vital->created_at->toDateTimeString());
});

test('running it twice writes nothing the second time', function () {
    chartedWithoutLog();

    $this->artisan('activity:backfill');
    $count = ActivityLog::count();

    $this->artisan('activity:backfill')->assertSuccessful();

    expect(ActivityLog::count())->toBe($count);
});

test('it leaves entries that were already logged alone', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    // Recorded normally by the observer.
    Vital::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);

    $before = ActivityLog::where('action', ActivityAction::CHARTED_VITALS)->count();

    $this->artisan('activity:backfill');

    expect(ActivityLog::where('action', ActivityAction::CHARTED_VITALS)->count())
        ->toBe($before);
});

test('voided entries get both the charted and the voided line', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->create(['user_id' => $teacher->id]);

    ActivityLog::withoutRecording(function () use ($patient, $student, $teacher) {
        $vital = Vital::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $student->id,
            'created_at' => now()->subDays(2),
        ]);

        $vital->update(['deleted_by' => $teacher->id]);
        $vital->delete();
    });

    $this->artisan('activity:backfill');

    expect(ActivityLog::where('user_id', $student->id)->where('action', ActivityAction::CHARTED_VITALS)->exists())->toBeTrue()
        ->and(ActivityLog::where('user_id', $teacher->id)->where('action', ActivityAction::VOIDED_VITALS)->exists())->toBeTrue();
});

test('intake, ADL and admission entries are backfilled too', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();

    ActivityLog::withoutRecording(function () use ($teacher, $student) {
        $patient = Patient::factory()->create(['user_id' => $teacher->id]);
        Intake::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);
        Adl::factory()->create(['patient_id' => $patient->id, 'user_id' => $student->id]);
    });

    $this->artisan('activity:backfill');

    expect(ActivityLog::where('action', ActivityAction::CHARTED_INTAKE)->exists())->toBeTrue()
        ->and(ActivityLog::where('action', ActivityAction::CHARTED_ADL)->exists())->toBeTrue()
        ->and(ActivityLog::where('action', ActivityAction::ADMITTED_PATIENT)->exists())->toBeTrue();
});

test('a dry run reports without writing', function () {
    chartedWithoutLog();

    $this->artisan('activity:backfill', ['--dry-run' => true])->assertSuccessful();

    expect(ActivityLog::count())->toBe(0);
});
