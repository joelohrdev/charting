<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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
        $sortBy = $request->string('sort_by', 'name')->toString();
        $sortDirection = $request->string('sort_direction', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $students = $request->user()->students()
            ->select(['id', 'name', 'email'])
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
        $sortBy = $request->string('sort_by', 'name')->toString();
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

        return Inertia::render('students/Show', [
            'student' => $student->only(['id', 'name', 'email', 'created_at']),
        ]);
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
