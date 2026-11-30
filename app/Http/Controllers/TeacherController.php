<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TeacherController extends Controller
{
    public function index(Request $request): Response
    {
        $sortBy = $this->sortColumn($request, ['name', 'email', 'students_count'], 'name');
        $sortDirection = $request->string('sort_direction', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $teachers = User::query()
            ->where('role', 'teacher')
            ->select(['id', 'name', 'email', 'is_admin', 'role'])
            ->withCount('students')
            ->orderBy($sortBy, $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('teachers/Index', [
            'teachers' => $teachers,
            'sort' => ['by' => $sortBy, 'direction' => $sortDirection],
        ]);
    }

    public function invites(Request $request): Response
    {
        $sortBy = $this->sortColumn($request, ['email', 'role', 'created_at'], 'created_at');
        $sortDirection = $request->string('sort_direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';

        $invitations = Invitation::query()
            ->where('role', Role::TEACHER)
            ->whereNull('accepted_at')
            ->select(['id', 'email', 'role', 'created_at'])
            ->orderBy($sortBy, $sortDirection)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('teachers/Invites', [
            'invitations' => $invitations,
            'sort' => ['by' => $sortBy, 'direction' => $sortDirection],
        ]);
    }
}
