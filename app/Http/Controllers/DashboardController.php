<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Adl;
use App\Models\Intake;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    /** Observations are charted on q4h rounds; past that a patient is overdue. */
    private const int OBSERVATION_INTERVAL_HOURS = 4;

    /** How long a student can go without charting before they are flagged. */
    private const int QUIET_STUDENT_HOURS = 48;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $days = (int) $request->integer('days', 7);
        $since = now()->subDays($days);

        if ($user->isTeacher()) {
            return Inertia::render('Dashboard', [
                'role' => 'teacher',
                'students' => $this->teacherStudentMetrics($user, $since),
                'overdue' => $this->overdueObservations($user),
                'quiet' => $this->studentsNotDocumenting($user),
                'thresholds' => [
                    'observationHours' => self::OBSERVATION_INTERVAL_HOURS,
                    'quietHours' => self::QUIET_STUDENT_HOURS,
                ],
                'days' => $days,
            ]);
        }

        if ($user->isStudent()) {
            return Inertia::render('Dashboard', [
                'role' => 'student',
                'metrics' => [
                    'patients' => $user->patients()->where('created_at', '>=', $since)->count(),
                    'vitals' => $user->vitals()->where('created_at', '>=', $since)->count(),
                    'intakes' => $user->intakes()->where('created_at', '>=', $since)->count(),
                    'adls' => $user->adls()->where('created_at', '>=', $since)->count(),
                ],
                'days' => $days,
            ]);
        }

        return Inertia::render('Dashboard', [
            'role' => 'admin',
            'metrics' => [
                'teachers' => User::where('role', 'teacher')->count(),
                'students' => User::where('role', 'student')->count(),
            ],
            'days' => $days,
        ]);
    }

    /**
     * Patients whose observations are past due, most overdue first.
     *
     * A patient with nothing charted is measured from admission, so somebody
     * admitted ten minutes ago is not immediately flagged.
     *
     * @return array<int, array<string, mixed>>
     */
    private function overdueObservations(User $teacher): array
    {
        $cutoff = now()->subHours(self::OBSERVATION_INTERVAL_HOURS);

        return Patient::query()
            ->where('user_id', $teacher->id)
            ->select(['id', 'name', 'room', 'unit', 'status', 'mrn', 'admission_date'])
            ->withMax('vitals as last_vitals_at', 'created_at')
            ->get()
            ->map(function (Patient $patient): array {
                $dueSince = $patient->last_vitals_at !== null
                    ? Carbon::parse($patient->last_vitals_at)
                    : Carbon::parse($patient->admission_date);

                return [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'mrn' => $patient->mrn,
                    'room' => $patient->room,
                    'unit' => $patient->unit,
                    'status' => $patient->status,
                    'last_vitals_at' => $patient->last_vitals_at,
                    'due_since' => $dueSince,
                    // Carbon 3 returns a float here; whole minutes is as
                    // precise as an overdue reading needs to be.
                    'minutes_overdue' => (int) $dueSince->diffInMinutes(now()),
                ];
            })
            ->filter(fn (array $row): bool => $row['due_since']->lessThan($cutoff))
            ->sortByDesc('minutes_overdue')
            ->values()
            ->all();
    }

    /**
     * Students who have not charted lately, quietest first. Someone who has
     * never signed in sorts to the top.
     *
     * @return array<int, array<string, mixed>>
     */
    private function studentsNotDocumenting(User $teacher): array
    {
        $cutoff = now()->subHours(self::QUIET_STUDENT_HOURS);

        return $teacher->students()
            ->select(['id', 'name', 'email', 'last_login_at'])
            ->withMax('vitals as last_vitals_at', 'created_at')
            ->withMax('intakes as last_intake_at', 'created_at')
            ->withMax('adls as last_adl_at', 'created_at')
            ->get()
            ->map(function (User $student): array {
                $lastCharted = collect([
                    $student->last_vitals_at,
                    $student->last_intake_at,
                    $student->last_adl_at,
                ])
                    ->filter()
                    ->map(fn (string $time): Carbon => Carbon::parse($time))
                    ->max();

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'last_login_at' => $student->last_login_at,
                    'last_charted_at' => $lastCharted,
                    'never_charted' => $lastCharted === null,
                    'never_signed_in' => $student->last_login_at === null,
                ];
            })
            ->filter(fn (array $row): bool => $row['last_charted_at'] === null
                || $row['last_charted_at']->lessThan($cutoff))
            ->sortBy(fn (array $row): int => $row['last_charted_at']?->getTimestamp() ?? 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function teacherStudentMetrics(User $teacher, \DateTimeInterface $since): array
    {
        $students = $teacher->students()
            ->withCount([
                'vitals' => fn ($q) => $q->where('created_at', '>=', $since),
                'intakes' => fn ($q) => $q->where('created_at', '>=', $since),
                'adls' => fn ($q) => $q->where('created_at', '>=', $since),
            ])
            ->get();

        $patientsCharted = $this->patientsChartedOn($students->pluck('id')->all(), $since);

        return $students
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'patients_count' => $patientsCharted[$student->id] ?? 0,
                'vitals_count' => $student->vitals_count,
                'intakes_count' => $student->intakes_count,
                'adls_count' => $student->adls_count,
                'total_entries' => $student->vitals_count + $student->intakes_count + $student->adls_count,
            ])
            ->sortByDesc('total_entries')
            ->values()
            ->all();
    }

    /**
     * How many distinct patients each student charted on in the window.
     *
     * Counting `$student->patients` would be wrong here: that relation is
     * records the user *created*, and only instructors admit patients, so it
     * is always zero for a student.
     *
     * @param  list<int>  $studentIds
     * @return array<int, int>
     */
    private function patientsChartedOn(array $studentIds, \DateTimeInterface $since): array
    {
        if ($studentIds === []) {
            return [];
        }

        $seen = [];

        foreach ([Vital::class, Intake::class, Adl::class] as $model) {
            $model::query()
                ->whereIn('user_id', $studentIds)
                ->where('created_at', '>=', $since)
                ->distinct()
                ->get(['user_id', 'patient_id'])
                ->each(function ($entry) use (&$seen): void {
                    $seen[$entry->user_id][$entry->patient_id] = true;
                });
        }

        return array_map(count(...), $seen);
    }
}
