<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * A census for each instructor.
 *
 * Patients belong to an instructor, and students see the patients of the
 * instructor they are assigned to — so seeding these against instructors is
 * what makes the census visible to everybody below them.
 */
final class PatientSeeder extends Seeder
{
    /**
     * Coherent clinical pictures rather than independently random fields, so a
     * cardiac admission gets a cardiac diet and lands on a cardiac unit.
     *
     * @var list<array{diagnosis: string, procedure: string, diet: string, activity: string, unit: string}>
     */
    private const array PRESENTATIONS = [
        [
            'diagnosis' => 'Acute Decompensated Heart Failure',
            'procedure' => 'IV Diuresis',
            'diet' => 'Cardiac Diet - 2g Sodium',
            'activity' => 'Bed Rest',
            'unit' => 'CCU',
        ],
        [
            'diagnosis' => 'Community-Acquired Pneumonia',
            'procedure' => 'IV Antibiotics',
            'diet' => 'Regular Diet',
            'activity' => 'Up with Assist',
            'unit' => 'Med-Surg',
        ],
        [
            'diagnosis' => 'Hip Fracture - Post Op Day 2',
            'procedure' => 'Open Reduction Internal Fixation',
            'diet' => 'Mechanical Soft',
            'activity' => 'Chair/Bedside',
            'unit' => 'Orthopedics',
        ],
        [
            'diagnosis' => 'Diabetic Ketoacidosis',
            'procedure' => 'Insulin Infusion',
            'diet' => 'Carbohydrate Controlled',
            'activity' => 'Bed Rest',
            'unit' => 'ICU',
        ],
        [
            'diagnosis' => 'Chronic Obstructive Pulmonary Disease Exacerbation',
            'procedure' => 'Nebulizer Therapy',
            'diet' => 'Regular Diet',
            'activity' => 'Up with Assist',
            'unit' => 'Med-Surg',
        ],
        [
            'diagnosis' => 'Small Bowel Obstruction',
            'procedure' => 'Nasogastric Decompression',
            'diet' => 'NPO',
            'activity' => 'Bed Rest',
            'unit' => 'Surgical ICU',
        ],
        [
            'diagnosis' => 'Cerebrovascular Accident',
            'procedure' => 'Swallow Evaluation',
            'diet' => 'Dysphagia Diet - Nectar Thick',
            'activity' => 'Limited Ambulation',
            'unit' => 'Neuro ICU',
        ],
        [
            'diagnosis' => 'Cesarean Section - Post Op Day 1',
            'procedure' => 'Lower Segment Caesarean Section',
            'diet' => 'Regular Diet',
            'activity' => 'Ambulatory',
            'unit' => 'Postpartum',
        ],
        [
            'diagnosis' => 'Pyelonephritis',
            'procedure' => 'IV Antibiotics',
            'diet' => 'Regular Diet',
            'activity' => 'Ambulatory',
            'unit' => 'Med-Surg',
        ],
        [
            'diagnosis' => 'Hypertensive Crisis',
            'procedure' => 'IV Antihypertensives',
            'diet' => 'Low Sodium Diet',
            'activity' => 'Bed Rest',
            'unit' => 'Med-Surg',
        ],
    ];

    /** Most rooms are on standard precautions; a few are not. */
    private const array ISOLATION = [
        'Standard', 'Standard', 'Standard', 'Standard',
        'Standard', 'Standard', 'Contact', 'Droplet',
    ];

    private const array STATUS = ['Stable', 'Stable', 'Fair', 'Fair', 'Critical'];

    private const int PATIENTS_PER_INSTRUCTOR = 8;

    public function run(): void
    {
        $instructors = User::query()->where('role', Role::TEACHER)->get();

        if ($instructors->isEmpty()) {
            $this->command?->warn('No instructors found — run UserSeeder first.');

            return;
        }

        $mrn = 10_200;

        $instructors->each(function (User $instructor) use (&$mrn): void {
            if ($instructor->patients()->exists()) {
                return;
            }

            $this->presentations()->each(function (array $presentation) use ($instructor, &$mrn): void {
                $mrn++;

                Patient::factory()->create([
                    'user_id' => $instructor->id,
                    'mrn' => 'MRN-'.$mrn,
                    'room' => fake()->numberBetween(101, 499).'-'.fake()->randomElement(['A', 'B', 'C']),
                    'birth_date' => fake()->dateTimeBetween('-92 years', '-19 years')->format('Y-m-d'),
                    'admission_date' => fake()->dateTimeBetween('-12 days', '-1 day'),
                    'attending_md' => 'Dr. '.fake()->firstName().' '.fake()->lastName(),
                    'diagnosis' => $presentation['diagnosis'],
                    'procedure' => $presentation['procedure'],
                    'diet_order' => $presentation['diet'],
                    'activity_level' => $presentation['activity'],
                    'unit' => $presentation['unit'],
                    'status' => fake()->randomElement(self::STATUS),
                    'isolation' => fake()->randomElement(self::ISOLATION),
                ]);
            });
        });
    }

    /**
     * @return Collection<int, array{diagnosis: string, procedure: string, diet: string, activity: string, unit: string}>
     */
    private function presentations(): Collection
    {
        return collect(self::PRESENTATIONS)
            ->shuffle()
            ->take(self::PATIENTS_PER_INSTRUCTOR)
            ->values();
    }
}
