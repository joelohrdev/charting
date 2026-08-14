<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Invitations\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

final class AcceptInvitationController extends Controller
{
    public function show(string $token): Response|RedirectResponse
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        if ($invitation->isAccepted()) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/AcceptInvitation', [
            'invitation' => [
                'token' => $invitation->token,
                'email' => $invitation->email,
                'expires_at' => $invitation->expires_at,
                'is_expired' => $invitation->isExpired(),
            ],
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        abort_if($invitation->isAccepted(), 410, 'This invitation has already been accepted.');
        abort_if($invitation->isExpired(), 410, 'This invitation has expired.');

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $invitation->email,
            'password' => Hash::make($request->validated('password')),
            'role' => $invitation->role,
            'teacher_id' => $invitation->teacher_id,
            'email_verified_at' => now(),
        ]);

        $invitation->update(['accepted_at' => now()]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => 'Welcome! Your account has been created.',
        ]);
    }
}
