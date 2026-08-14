<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Vital;
use Database\Seeders\Concerns\ChartsAgainstPatients;
use Illuminate\Database\Seeder;

/**
 * A run of observations per patient, so the flowsheet has several columns to
 * read across rather than a single entry.
 */
final class VitalSeeder extends Seeder
{
    use ChartsAgainstPatients;

    /**
     * Enough columns on the longest stays to push the flowsheet into a
     * horizontal scroll, with shorter runs on recent admissions.
     */
    private const int MIN_ENTRIES_PER_PATIENT = 5;

    private const int MAX_ENTRIES_PER_PATIENT = 10;

    public function run(): void
    {
        $patients = $this->patients();

        if ($patients->isEmpty()) {
            $this->command?->warn('No patients found — run PatientSeeder first.');

            return;
        }

        $patients->each(function (Patient $patient): void {
            if ($patient->vitals()->withTrashed()->exists()) {
                return;
            }

            $charter = $this->charter($patient);

            if ($charter === null) {
                return;
            }

            $wanted = fake()->numberBetween(
                self::MIN_ENTRIES_PER_PATIENT,
                self::MAX_ENTRIES_PER_PATIENT,
            );

            foreach ($this->chartingTimes($wanted, $patient->admission_date) as $index => $recordedAt) {
                $vital = Vital::factory()->create([
                    'patient_id' => $patient->id,
                    'user_id' => $this->charter($patient)?->id ?? $charter->id,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                // One patient in six carries a voided entry, so the struck-through
                // state on the flowsheet is exercised by the seed.
                if ($index === 0 && fake()->boolean(16)) {
                    $vital->forceFill(['deleted_by' => $charter->id])->save();
                    $vital->delete();
                }
            }
        });
    }
}
