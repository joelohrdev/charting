<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $impersonator = $this->impersonator($request);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'abilities' => $user ? [
                    'viewTeacherPages' => $user->can('viewTeacherPages'),
                    'viewStudentPages' => $user->can('viewStudentPages'),
                    'importPatients' => $user->can('importPatients'),
                    // Switching users is a local development aid only.
                    'impersonate' => $user->is_admin
                        && $impersonator === null
                        && app()->environment('local', 'testing'),
                ] : null,
                'impersonator' => $impersonator
                    ? ['id' => $impersonator->id, 'name' => $impersonator->name]
                    : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The administrator behind the current session, when one is signed in as
     * somebody else.
     */
    private function impersonator(Request $request): ?User
    {
        $impersonatorId = $request->session()->get('impersonator_id');

        if ($impersonatorId === null) {
            return null;
        }

        return User::find($impersonatorId);
    }
}
