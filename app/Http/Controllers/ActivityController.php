<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Http\Requests\ActivityIndexRequest;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Everything the instructor's students have been doing, across the whole
 * class, newest first. Administrators see every student.
 */
final class ActivityController extends Controller
{
    public function index(ActivityIndexRequest $request): Response
    {
        $user = $request->user();
        $filters = $request->filters();

        $activity = ActivityLog::query()
            ->whereIn('user_id', $this->studentsQuery($user)->select('id'))
            ->when($filters['student'], fn (Builder $query, int $studentId) => $query->where('user_id', $studentId))
            ->when($filters['patient'], fn (Builder $query, int $patientId) => $query->where('properties->patient_id', $patientId))
            ->when($filters['action'], fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->with(['user' => fn ($query) => $query->withTrashed()->select(['id', 'name'])])
            ->latest()
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (ActivityLog $entry): array => [
                'id' => $entry->id,
                'action' => $entry->action->value,
                'label' => $entry->action->label(),
                'tone' => $entry->action->tone(),
                'properties' => $entry->properties,
                'created_at' => $entry->created_at,
                'student' => ['id' => $entry->user->id, 'name' => $entry->user->name],
            ]);

        return Inertia::render('activity/Index', [
            'activity' => $activity,
            'filters' => $filters,
            'options' => [
                'students' => $this->studentsQuery($user)
                    ->orderBy('name')
                    ->get(['id', 'name', 'deleted_at'])
                    ->map(fn (User $student): array => [
                        'value' => (string) $student->id,
                        'label' => $student->trashed() ? "{$student->name} (removed)" : $student->name,
                    ]),
                'patients' => $this->patientsQuery($user)
                    ->orderBy('name')
                    ->get(['id', 'name', 'room'])
                    ->map(fn (Patient $patient): array => [
                        'value' => (string) $patient->id,
                        'label' => "{$patient->name} · Rm {$patient->room}",
                    ]),
                'actions' => collect(ActivityIndexRequest::studentActions())
                    ->map(fn (ActivityAction $action): array => [
                        'value' => $action->value,
                        'label' => $action->label(),
                    ]),
            ],
        ]);
    }

    /**
     * The students whose activity this user may review, removed ones included
     * so their history stays on record.
     *
     * @return Builder<User>|HasMany<User, User>
     */
    private function studentsQuery(User $user): Builder|HasMany
    {
        if ($user->is_admin) {
            return User::withTrashed()->where('role', Role::STUDENT);
        }

        return $user->students()->withTrashed()->where('role', Role::STUDENT);
    }

    /**
     * @return Builder<Patient>
     */
    private function patientsQuery(User $user): Builder
    {
        return $user->is_admin
            ? Patient::query()
            : Patient::where('user_id', $user->id);
    }
}
