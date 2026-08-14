<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;

function renderInvitation(Invitation $invitation): string
{
    return (new InvitationMail($invitation))->render();
}

test('the invitation renders with the clinical theme', function () {
    $teacher = User::factory()->teacher()->create();
    $invitation = Invitation::factory()->forTeacher($teacher)->create();

    $html = renderInvitation($invitation);

    // Telemetry teal on the action, the dark rail behind the header.
    expect($html)->toContain('0d6f79')
        ->and($html)->toContain('111f27')
        // The framework's default blue must not survive.
        ->and($html)->not->toContain('#3869d4');
});

test('it names who invited them and when it lapses', function () {
    $teacher = User::factory()->teacher()->create(['name' => 'Dana Whitfield']);
    $invitation = Invitation::factory()->forTeacher($teacher)->create([
        'email' => 'student@example.edu',
        'expires_at' => now()->addDays(7),
    ]);

    $html = renderInvitation($invitation);

    expect($html)->toContain('Dana Whitfield')
        ->and($html)->toContain('student@example.edu')
        ->and($html)->toContain($invitation->expires_at->format('F j, Y'));
});

test('it carries a working acceptance link', function () {
    $teacher = User::factory()->teacher()->create();
    $invitation = Invitation::factory()->forTeacher($teacher)->create();

    expect(renderInvitation($invitation))
        ->toContain(route('invitation.accept', ['token' => $invitation->token]));
});

test('the role is written for the reader, not as a database value', function () {
    $teacher = User::factory()->teacher()->create();

    $student = Invitation::factory()->forTeacher($teacher)->create(['role' => Role::STUDENT]);
    $instructor = Invitation::factory()->forTeacher($teacher)->create(['role' => Role::TEACHER]);

    expect(renderInvitation($student))->toContain('Student nurse')
        ->and(renderInvitation($instructor))->toContain('Instructor');
});

test('the button label is legible against its own fill', function () {
    $teacher = User::factory()->teacher()->create();
    $invitation = Invitation::factory()->forTeacher($teacher)->create();

    $html = renderInvitation($invitation);

    preg_match('/<a[^>]*class="button[^"]*"[^>]*>(.*?)<\/a>/s', $html, $matches);
    preg_match('/style="([^"]*)"/', $matches[0], $style);

    // `.inner-body a` once outranked `.button` and painted the label teal on
    // a teal fill, leaving an empty block.
    expect($matches[1])->toContain('Set up your account')
        ->and($style[1])->toContain('color: #ffffff')
        ->and($style[1])->toContain('background-color: #0d6f79');
});

test('it carries no Laravel branding', function () {
    $teacher = User::factory()->teacher()->create();
    $invitation = Invitation::factory()->forTeacher($teacher)->create();

    $html = renderInvitation($invitation);

    expect($html)->not->toContain('notification-logo')
        ->and($html)->not->toContain('laravel.com/img');
});

test('the header sits inside the card rather than spanning the page', function () {
    $teacher = User::factory()->teacher()->create();
    $invitation = Invitation::factory()->forTeacher($teacher)->create();

    $html = renderInvitation($invitation);

    $card = mb_strpos($html, 'class="inner-body"');
    $header = mb_strpos($html, 'class="header"');
    $content = mb_strpos($html, 'class="content-cell"');

    expect($card)->toBeLessThan($header)
        ->and($header)->toBeLessThan($content);
});
