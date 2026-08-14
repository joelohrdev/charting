<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Invitations\StoreStudentInvitationRequest;
use App\Http\Requests\Invitations\StoreTeacherInvitationRequest;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

final class InvitationController extends Controller
{
    public function index(): Response
    {
        $invitations = auth()->user()->invitations()
            ->whereNull('accepted_at')
            ->select(['id', 'email', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('students/Invites', [
            'invitations' => $invitations,
        ]);
    }

    public function storeStudent(StoreStudentInvitationRequest $request): RedirectResponse
    {
        $invitation = Invitation::create([
            'email' => $request->email(),
            'token' => Invitation::generateToken(),
            'role' => Role::STUDENT,
            'invited_by' => $request->user()->id,
            'teacher_id' => $request->user()->id,
            'expires_at' => now()->addDays(7),
        ]);

        Mail::to($invitation->email)->send(new InvitationMail($invitation));

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation sent successfully']);
    }

    public function storeTeacher(StoreTeacherInvitationRequest $request): RedirectResponse
    {
        $invitation = Invitation::create([
            'email' => $request->validated('email'),
            'token' => Invitation::generateToken(),
            'role' => Role::TEACHER,
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(7),
        ]);

        Mail::to($invitation->email)->send(new InvitationMail($invitation));

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation sent successfully']);
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $invitation->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation deleted successfully']);
    }

    public function resend(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('resendInvitation', $invitation);

        Mail::to($invitation->email)->send(new InvitationMail($invitation));

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation sent successfully']);
    }
}
