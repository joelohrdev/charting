<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

describe('Student invitations', function () {
    test('teacher can invite a student', function () {
        Mail::fake();

        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('students.invitations.store'), ['studentId' => '1234567'])
            ->assertRedirect();

        $invitation = Invitation::firstWhere('email', '1234567@student.techcampus.org');

        expect($invitation)->not->toBeNull()
            ->and($invitation->role)->toBe(Role::STUDENT)
            ->and($invitation->teacher_id)->toBe($teacher->id)
            ->and($invitation->invited_by)->toBe($teacher->id);

        Mail::assertQueued(InvitationMail::class);
    });

    test('student cannot invite a student', function () {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->forTeacher($teacher)->create();

        $this->actingAs($student)
            ->post(route('students.invitations.store'), ['studentId' => '7654321'])
            ->assertForbidden();

        expect(Invitation::where('email', '7654321@student.techcampus.org')->exists())->toBeFalse();
    });

    test('duplicate student id is rejected', function () {
        Mail::fake();
        $teacher = User::factory()->teacher()->create();
        Invitation::factory()->forTeacher($teacher)->create(['email' => '1111111@student.techcampus.org']);

        $this->actingAs($teacher)
            ->post(route('students.invitations.store'), ['studentId' => '1111111'])
            ->assertSessionHasErrors('studentId');
    });

    test('special characters in student id are rejected', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('students.invitations.store'), ['studentId' => 'abc!def'])
            ->assertSessionHasErrors('studentId');
    });
});

describe('Teacher invitations', function () {
    test('admin can invite a teacher', function () {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('teachers.invitations.store'), ['email' => 'newteacher@example.com'])
            ->assertRedirect();

        expect(Invitation::where('email', 'newteacher@example.com')->where('role', Role::TEACHER->value)->exists())->toBeTrue();
        Mail::assertQueued(InvitationMail::class);
    });

    test('teacher cannot invite a teacher', function () {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('teachers.invitations.store'), ['email' => 'newteacher@example.com'])
            ->assertForbidden();
    });

    test('email must be unique among users', function () {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->teacher()->create();

        $this->actingAs($admin)
            ->post(route('teachers.invitations.store'), ['email' => $existing->email])
            ->assertSessionHasErrors('email');
    });
});

describe('Invitation management', function () {
    test('teacher can resend their own invitation', function () {
        Mail::fake();
        $teacher = User::factory()->teacher()->create();
        $invitation = Invitation::factory()->forTeacher($teacher)->create();

        $this->actingAs($teacher)
            ->post(route('invitations.resend', $invitation))
            ->assertRedirect();

        Mail::assertQueued(InvitationMail::class);
    });

    test('teacher cannot resend another teachers invitation', function () {
        $teacher1 = User::factory()->teacher()->create();
        $teacher2 = User::factory()->teacher()->create();
        $invitation = Invitation::factory()->forTeacher($teacher2)->create();

        $this->actingAs($teacher1)
            ->post(route('invitations.resend', $invitation))
            ->assertForbidden();
    });

    test('teacher can delete their own invitation', function () {
        $teacher = User::factory()->teacher()->create();
        $invitation = Invitation::factory()->forTeacher($teacher)->create();

        $this->actingAs($teacher)
            ->delete(route('invitations.destroy', $invitation))
            ->assertRedirect();

        expect(Invitation::find($invitation->id))->toBeNull();
    });
});

describe('Accepting an invitation', function () {
    test('accept page renders for valid invitation', function () {
        $invitation = Invitation::factory()->create();

        $this->get(route('invitation.accept', $invitation->token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/AcceptInvitation')
                ->where('invitation.email', $invitation->email)
                ->where('invitation.is_expired', false)
            );
    });

    test('accept page shows expired state for expired invitations', function () {
        $invitation = Invitation::factory()->expired()->create();

        $this->get(route('invitation.accept', $invitation->token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('invitation.is_expired', true)
            );
    });

    test('already-accepted invitations redirect to login', function () {
        $invitation = Invitation::factory()->accepted()->create();

        $this->get(route('invitation.accept', $invitation->token))
            ->assertRedirect(route('login'));
    });

    test('a user can accept a valid invitation', function () {
        $teacher = User::factory()->teacher()->create();
        $invitation = Invitation::factory()->forTeacher($teacher)->create([
            'email' => 'newstudent@student.techcampus.org',
        ]);

        $this->post(route('invitation.store', $invitation->token), [
            'name' => 'New Student',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));

        $user = User::firstWhere('email', 'newstudent@student.techcampus.org');

        expect($user)->not->toBeNull()
            ->and($user->name)->toBe('New Student')
            ->and($user->teacher_id)->toBe($teacher->id)
            ->and($user->role)->toBe(Role::STUDENT)
            ->and($user->email_verified_at)->not->toBeNull();

        expect($invitation->fresh()->accepted_at)->not->toBeNull();

        $this->assertAuthenticated();
    });

    test('accepting an expired invitation fails', function () {
        $invitation = Invitation::factory()->expired()->create();

        $this->post(route('invitation.store', $invitation->token), [
            'name' => 'Test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertGone();
    });
});
