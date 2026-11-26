<?php

declare(strict_types=1);

use App\Models\Invitation;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

test('pruning removes only invitations that expired unaccepted', function () {
    $expired = Invitation::factory()->expired()->create();
    $pending = Invitation::factory()->create();
    $acceptedThenExpired = Invitation::factory()->accepted()->expired()->create();

    $this->artisan('model:prune', ['--model' => [Invitation::class]])->assertSuccessful();

    expect(Invitation::find($expired->id))->toBeNull()
        ->and(Invitation::find($pending->id))->not->toBeNull()
        ->and(Invitation::find($acceptedThenExpired->id))->not->toBeNull();
});

test('a student id can be invited again once its expired invitation is pruned', function () {
    Mail::fake();
    $invitation = Invitation::factory()->expired()->create(['email' => '5000001@student.techcampus.org']);

    $this->artisan('model:prune', ['--model' => [Invitation::class]]);

    $this->actingAs($invitation->teacher)
        ->post(route('students.invitations.store'), ['studentId' => '5000001'])
        ->assertSessionHasNoErrors();
});

test('both cleanup jobs are scheduled', function () {
    $commands = collect(app(Schedule::class)->events())
        ->map(fn (Event $event): string => (string) $event->command);

    expect($commands->contains(fn (string $command): bool => str_contains($command, 'auth:clear-resets')))->toBeTrue()
        ->and($commands->contains(fn (string $command): bool => str_contains($command, 'model:prune')
            && str_contains($command, 'Invitation')))->toBeTrue();
});
