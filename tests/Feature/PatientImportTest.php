<?php

declare(strict_types=1);

use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\UploadedFile;

const CSV_HEADER = "name,gender,birth_date,mrn,room,admission_date,attending_md,diagnosis,diet_order,activity_level,procedure,status,isolation,unit\n";

const CSV_ROW = 'John Doe,Male,1990-01-15,MRN001,101,2025-11-01 09:00,Dr. Smith,Diabetes,Regular,Ambulatory,Surgery,Stable,None,ICU';

function csvFile(string $contents = CSV_HEADER.CSV_ROW): UploadedFile
{
    return UploadedFile::fake()->createWithContent('patients.csv', $contents);
}

describe('Patient CSV import', function () {
    test('teacher can import a CSV file', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('patients.import'), ['file' => csvFile()])
            ->assertRedirect();

        $patient = Patient::firstWhere('mrn', 'MRN001');

        expect($patient)->not->toBeNull()
            ->and($patient->user_id)->toBe($teacher->id)
            ->and($patient->name)->toBe('John Doe')
            ->and($patient->uuid)->not->toBeNull();
    });

    test('admin can import patients', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('patients.import'), ['file' => csvFile()])
            ->assertRedirect();

        expect(Patient::count())->toBe(1);
    });

    test('student cannot import patients', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($student)
            ->post(route('patients.import'), ['file' => csvFile()])
            ->assertForbidden();

        expect(Patient::count())->toBe(0);
    });

    test('CSV with capitalized and spaced column headers is normalized', function () {
        $teacher = User::factory()->teacher()->create();

        $contents = "Name,Gender,birth_date,mrn,room,admission_date,Attending md,Diagnosis,Diet order,Activity level,Procedure,Status,Isolation,Unit\n"
            .'Jane Smith,Female,1985-05-20,MRN999,200,2025-11-08 10:00,Dr. Klein,CHF,Cardiac,Bed Rest,Diuresis,Fair,Standard,CCU';

        $this->actingAs($teacher)
            ->post(route('patients.import'), ['file' => csvFile($contents)])
            ->assertRedirect();

        expect(Patient::firstWhere('mrn', 'MRN999'))->not->toBeNull();
    });

    test('rows with missing data are skipped, valid rows still import', function () {
        $teacher = User::factory()->teacher()->create();

        $contents = CSV_HEADER
            .CSV_ROW."\n"
            .",,,,,,,,,,,,,\n"
            .'Jane Doe,Female,2080-01-01,MRN002,101,2025-11-01 09:00,Dr. Smith,Diabetes,Regular,Ambulatory,Surgery,Stable,None,ICU';

        $this->actingAs($teacher)
            ->post(route('patients.import'), ['file' => csvFile($contents)])
            ->assertRedirect();

        expect(Patient::where('mrn', 'MRN001')->exists())->toBeTrue()
            ->and(Patient::where('mrn', 'MRN002')->exists())->toBeFalse();
    });

    test('missing required columns is rejected', function () {
        $teacher = User::factory()->teacher()->create();
        $contents = "name,gender\nJohn,Male";

        $this->actingAs($teacher)
            ->post(route('patients.import'), ['file' => csvFile($contents)])
            ->assertRedirect();

        expect(Patient::count())->toBe(0);
    });

    test('non-CSV file is rejected', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('patients.import'), [
                'file' => UploadedFile::fake()->image('not-a-csv.jpg'),
            ])
            ->assertSessionHasErrors('file');
    });

    test('imports the real patient_list.csv fixture', function () {
        $path = base_path('patient_list.csv');

        if (! file_exists($path)) {
            $this->markTestSkipped('patient_list.csv not present in project root.');
        }

        $teacher = User::factory()->teacher()->create();
        $file = new UploadedFile($path, 'patient_list.csv', 'text/csv', null, true);

        $this->actingAs($teacher)
            ->post(route('patients.import'), ['file' => $file])
            ->assertRedirect();

        expect(Patient::count())->toBe(50)
            ->and(Patient::where('mrn', 'MRN-10234')->where('name', 'Sarah Mitchell')->exists())->toBeTrue()
            ->and(Patient::where('mrn', 'MRN-10283')->where('name', 'Jeffrey Harris')->exists())->toBeTrue();
    });
});
