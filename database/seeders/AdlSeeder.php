<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Adl;
use App\Models\Patient;
use Database\Seeders\Concerns\ChartsAgainstPatients;
use Illuminate\Database\Seeder;

/**
 * Activities of daily living, charted once or twice a shift, with a narrative
 * observation on most entries so the notes panel has something to show.
 */
final class AdlSeeder extends Seeder
{
    use ChartsAgainstPatients;

    private const int ENTRIES_PER_PATIENT = 2;

    /** @var list<string> */
    private const array OBSERVATIONS = [
        'Tolerated bed bath well. Skin intact, no redness over bony prominences.',
        'Ambulated to the bathroom with a two-person assist. Steady, no complaints of dizziness.',
        'Repositioned to the left side. Heels floated with a pillow.',
        'Assisted with oral care. Mucous membranes moist, no lesions noted.',
        'Refused a shower this morning; accepted a partial bath instead.',
        'Up in the chair for one hour. Returned to bed without difficulty.',
        'Family at the bedside assisting with grooming. Patient in good spirits.',
    ];

    public function run(): void
    {
        $patients = $this->patients();

        if ($patients->isEmpty()) {
            $this->command?->warn('No patients found — run PatientSeeder first.');

            return;
        }

        $patients->each(function (Patient $patient): void {
            if ($patient->adls()->withTrashed()->exists()) {
                return;
            }

            $charter = $this->charter($patient);

            if ($charter === null) {
                return;
            }

            foreach ($this->chartingTimes(self::ENTRIES_PER_PATIENT, $patient->admission_date) as $recordedAt) {
                Adl::factory()->create([
                    'patient_id' => $patient->id,
                    'user_id' => $this->charter($patient)?->id ?? $charter->id,
                    'observations' => fake()->boolean(80)
                        ? fake()->randomElement(self::OBSERVATIONS)
                        : null,
                    'distance_ambulated' => fake()->boolean(40)
                        ? fake()->numberBetween(10, 250)
                        : null,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);
            }
        });
    }
}
