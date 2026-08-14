<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A local testing aid: lets an administrator sign in as an instructor or a
 * student to see the chart the way they see it, then switch back.
 *
 * This is deliberately unavailable outside local development. The routes are
 * always registered so the generated Wayfinder helpers exist for every build,
 * but every action is gated on the environment as well as on the signed-in
 * user being an administrator.
 */
final class ImpersonationController extends Controller
{
    private const string SESSION_KEY = 'impersonator_id';

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->ensureAvailable();

        $impersonator = $request->user();

        abort_unless($impersonator->is_admin, 403, 'Only administrators may switch users.');
        abort_if($request->session()->has(self::SESSION_KEY), 403, 'Already signed in as someone else.');
        abort_if($user->is_admin, 403, 'Administrators cannot be impersonated.');
        abort_if($user->id === $impersonator->id, 403, 'You are already signed in as yourself.');
        abort_unless($user->isTeacher() || $user->isStudent(), 403, 'Only instructors and students can be impersonated.');

        $request->session()->put(self::SESSION_KEY, $impersonator->id);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'info',
            'message' => "You are now signed in as {$user->name}.",
        ]);
    }

    /**
     * Return to the administrator account. Available to the impersonated user,
     * who is not themselves an administrator, so this is gated on holding the
     * session key rather than on any ability.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->ensureAvailable();

        $impersonatorId = $request->session()->pull(self::SESSION_KEY);

        abort_if($impersonatorId === null, 403, 'You are not signed in as anyone else.');

        $impersonator = User::find($impersonatorId);

        if ($impersonator === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        // Returning is not a genuine sign-in; keep it out of the activity feed
        // and off the administrator's last-login stamp.
        $request->session()->put('impersonation_ending', true);

        Auth::login($impersonator);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => 'Back in your own account.',
        ]);
    }

    private function ensureAvailable(): void
    {
        abort_unless(
            app()->environment('local', 'testing'),
            404,
            'User switching is only available in local development.',
        );
    }
}
