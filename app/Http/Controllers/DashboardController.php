<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $days = (int) $request->integer('days', 7);
        $since = now()->subDays($days);

        if ($user->isTeacher()) {
            return Inertia::render('Dashboard', [
                'role' => 'teacher',
                'students' => $this->teacherStudentMetrics($user, $since),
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
     * @return array<int, array<string, mixed>>
     */
    private function teacherStudentMetrics(User $teacher, \DateTimeInterface $since): array
    {
        return $teacher->students()
            ->withCount([
                'patients' => fn ($q) => $q->where('created_at', '>=', $since),
                'vitals' => fn ($q) => $q->where('created_at', '>=', $since),
                'intakes' => fn ($q) => $q->where('created_at', '>=', $since),
                'adls' => fn ($q) => $q->where('created_at', '>=', $since),
            ])
            ->get()
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'patients_count' => $student->patients_count,
                'vitals_count' => $student->vitals_count,
                'intakes_count' => $student->intakes_count,
                'adls_count' => $student->adls_count,
                'total_entries' => $student->vitals_count + $student->intakes_count + $student->adls_count,
            ])
            ->sortByDesc('total_entries')
            ->values()
            ->all();
    }
}
