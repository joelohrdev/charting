<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Invitations\ImportStudentInvitationsRequest;
use App\Http\Requests\Invitations\StoreStudentInvitationRequest;
use App\Http\Requests\Invitations\StoreTeacherInvitationRequest;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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

    /**
     * Invite every student in a pasted list of IDs, skipping any who are
     * already registered or already invited.
     */
    public function importStudents(ImportStudentInvitationsRequest $request): RedirectResponse
    {
        $emails = $request->studentIds()
            ->map(fn (string $studentId): string => $studentId.ImportStudentInvitationsRequest::EMAIL_DOMAIN);

        $takenEmails = User::whereIn('email', $emails)->pluck('email')
            ->merge(Invitation::whereIn('email', $emails)->pluck('email'))
            ->map(fn (string $email): string => mb_strtolower($email))
            ->unique();

        [$skippedEmails, $newEmails] = $emails->partition(
            fn (string $email): bool => $takenEmails->contains(mb_strtolower($email)),
        );

        foreach ($newEmails as $email) {
            $invitation = Invitation::create([
                'email' => $email,
                'token' => Invitation::generateToken(),
                'role' => Role::STUDENT,
                'invited_by' => $request->user()->id,
                'teacher_id' => $request->user()->id,
                'expires_at' => now()->addDays(7),
            ]);

            Mail::to($invitation->email)->send(new InvitationMail($invitation));
        }

        $skippedIds = $skippedEmails
            ->map(fn (string $email): string => Str::before($email, '@'))
            ->implode(', ');

        if ($newEmails->isEmpty()) {
            return back()->with('toast', [
                'type' => 'info',
                'message' => "No invitations sent. Already registered or invited: {$skippedIds}",
            ]);
        }

        $message = 'Sent '.Str::plural('invitation', $newEmails->count(), prependCount: true).'.';

        if ($skippedEmails->isNotEmpty()) {
            $message .= " Skipped, already registered or invited: {$skippedIds}";
        }

        return back()->with('toast', ['type' => 'success', 'message' => $message]);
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

        $invitation->update(['expires_at' => now()->addDays(7)]);

        Mail::to($invitation->email)->send(new InvitationMail($invitation));

        return back()->with('toast', ['type' => 'success', 'message' => 'Invitation sent successfully']);
    }
}
