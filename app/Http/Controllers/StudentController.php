<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $sortBy = $this->sortColumn($request, ['name', 'email', 'last_login_at'], 'name');
        $sortDirection = $request->string('sort_direction', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $students = $request->user()->students()
            ->select(['id', 'name', 'email', 'last_login_at'])
            ->orderBy($sortBy, $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('students/Index', [
            'students' => $students,
            'sort' => ['by' => $sortBy, 'direction' => $sortDirection],
        ]);
    }

    public function deleted(Request $request): Response
    {
        $sortBy = $this->sortColumn($request, ['name', 'email', 'deleted_at'], 'name');
        $sortDirection = $request->string('sort_direction', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $students = $request->user()->students()
            ->onlyTrashed()
            ->select(['id', 'name', 'email', 'deleted_at'])
            ->orderBy($sortBy, $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('students/Deleted', [
            'students' => $students,
            'sort' => ['by' => $sortBy, 'direction' => $sortDirection],
        ]);
    }

    public function show(User $student): Response
    {
        Gate::authorize('viewStudent', $student);

        $activity = $student->activityLogs()
            ->latest()
            ->paginate(25)
            ->through(fn (ActivityLog $entry): array => [
                'id' => $entry->id,
                'action' => $entry->action->value,
                'label' => $entry->action->label(),
                'tone' => $entry->action->tone(),
                'properties' => $entry->properties,
                'created_at' => $entry->created_at,
            ]);

        return Inertia::render('students/Show', [
            'student' => [
                ...$student->only(['id', 'name', 'email', 'created_at']),
                'last_login_at' => $student->last_login_at,
            ],
            'totals' => [
                'vitals' => $student->vitals()->withTrashed()->count(),
                'intakes' => $student->intakes()->withTrashed()->count(),
                'adls' => $student->adls()->withTrashed()->count(),
                'patients' => $this->distinctPatientsCharted($student),
            ],
            'activity' => $activity,
        ]);
    }

    /**
     * How many different patients the student has charted on, counted across
     * all three entry types rather than through the activity log, so it stays
     * portable across database engines.
     */
    private function distinctPatientsCharted(User $student): int
    {
        return collect()
            ->merge($student->vitals()->withTrashed()->pluck('patient_id'))
            ->merge($student->intakes()->withTrashed()->pluck('patient_id'))
            ->merge($student->adls()->withTrashed()->pluck('patient_id'))
            ->unique()
            ->count();
    }

    public function destroy(Request $request, User $student): RedirectResponse
    {
        Gate::authorize('deleteStudent', $student);

        $student->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Student removed successfully']);
    }

    public function restore(Request $request, User $student): RedirectResponse
    {
        Gate::authorize('restoreStudent', $student);

        $student->restore();

        return back()->with('toast', ['type' => 'success', 'message' => 'Student restored successfully']);
    }
}
