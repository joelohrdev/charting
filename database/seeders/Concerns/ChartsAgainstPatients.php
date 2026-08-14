<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Shared behaviour for the seeders that write entries onto a patient's chart.
 */
trait ChartsAgainstPatients
{
    /**
     * Every patient, eager-loaded with the students who could have charted on
     * them. Students only chart on their own instructor's patients.
     *
     * @return Collection<int, Patient>
     */
    protected function patients(): Collection
    {
        return Patient::query()->with('user.students')->get();
    }

    /**
     * Who signs the entry: one of the instructor's students, falling back to
     * the instructor when the cohort is empty.
     */
    protected function charter(Patient $patient): ?User
    {
        $students = $patient->user?->students;

        if ($students !== null && $students->isNotEmpty()) {
            return $students->random();
        }

        return $patient->user;
    }

    /**
     * Timestamps on the q4h observation rounds nurses actually chart on, most
     * recent first. Never returns a time before the patient was admitted, so a
     * fresh admission legitimately has a shorter flowsheet than a long stay.
     *
     * @return list<CarbonInterface>
     */
    protected function chartingTimes(int $count, ?CarbonInterface $notBefore = null): array
    {
        $rounds = [6, 10, 14, 18, 22];
        $slots = [];

        for ($daysAgo = 0; $daysAgo <= 5; $daysAgo++) {
            foreach ($rounds as $hour) {
                $slots[] = now()
                    ->subDays($daysAgo)
                    ->setTime($hour, fake()->numberBetween(0, 55));
            }
        }

        return collect($slots)
            ->filter(fn (CarbonInterface $slot): bool => $slot->isPast()
                && ($notBefore === null || $slot->greaterThanOrEqualTo($notBefore)))
            ->sortByDesc(fn (CarbonInterface $slot): int => $slot->getTimestamp())
            ->take($count)
            ->values()
            ->all();
    }
}
