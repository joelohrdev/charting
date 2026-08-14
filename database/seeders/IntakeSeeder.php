<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Intake;
use App\Models\Patient;
use Database\Seeders\Concerns\ChartsAgainstPatients;
use Illuminate\Database\Seeder;

/**
 * Intake and output, charted less often than vitals — roughly once a shift.
 */
final class IntakeSeeder extends Seeder
{
    private const int ENTRIES_PER_PATIENT = 3;

    use ChartsAgainstPatients;

    public function run(): void
    {
        $patients = $this->patients();

        if ($patients->isEmpty()) {
            $this->command?->warn('No patients found — run PatientSeeder first.');

            return;
        }

        $patients->each(function (Patient $patient): void {
            if ($patient->intakes()->withTrashed()->exists()) {
                return;
            }

            $charter = $this->charter($patient);

            if ($charter === null) {
                return;
            }

            foreach ($this->chartingTimes(self::ENTRIES_PER_PATIENT, $patient->admission_date) as $recordedAt) {
                Intake::factory()->create([
                    'patient_id' => $patient->id,
                    'user_id' => $this->charter($patient)?->id ?? $charter->id,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);
            }
        });
    }
}
