<?php

declare(strict_types=1);

use App\Models\Adl;
use App\Models\Intake;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Database\Eloquent\Model;

dataset('chart entries', [
    'vital' => [Vital::class, 'vitals'],
    'intake' => [Intake::class, 'intakes'],
    'adl' => [Adl::class, 'adls'],
]);

/**
 * @param  class-string<Model>  $entryClass
 */
function chartEntryBy(string $entryClass, User $author, Patient $patient): Model
{
    return $entryClass::factory()->for($patient)->for($author, 'user')->create();
}

test('a student can void their own entry', function (string $entryClass, string $routePrefix) {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $entry = chartEntryBy($entryClass, $student, $patient);

    $this->actingAs($student)
        ->delete(route("{$routePrefix}.destroy", $entry))
        ->assertRedirect();

    expect($entry->fresh()->trashed())->toBeTrue();
})->with('chart entries');

test('a student cannot void a classmate\'s entry', function (string $entryClass, string $routePrefix) {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $classmate = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $entry = chartEntryBy($entryClass, $classmate, $patient);

    $this->actingAs($student)
        ->delete(route("{$routePrefix}.destroy", $entry))
        ->assertForbidden();

    expect($entry->fresh()->trashed())->toBeFalse();
})->with('chart entries');

test('a student cannot restore a classmate\'s voided entry', function (string $entryClass, string $routePrefix) {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $classmate = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $entry = chartEntryBy($entryClass, $classmate, $patient);
    $entry->delete();

    $this->actingAs($student)
        ->post(route("{$routePrefix}.restore", $entry->id))
        ->assertForbidden();

    expect($entry->fresh()->trashed())->toBeTrue();
})->with('chart entries');

test('an instructor can void a student\'s entry on their patient', function (string $entryClass, string $routePrefix) {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();
    $patient = Patient::factory()->for($teacher, 'user')->create();
    $entry = chartEntryBy($entryClass, $student, $patient);

    $this->actingAs($teacher)
        ->delete(route("{$routePrefix}.destroy", $entry))
        ->assertRedirect();

    expect($entry->fresh()->trashed())->toBeTrue();
})->with('chart entries');
