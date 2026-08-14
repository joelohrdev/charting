<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('an admin can sign in as an instructor', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($admin)
        ->post(route('impersonate.store', $teacher))
        ->assertRedirect(route('dashboard'));

    expect(Auth::id())->toBe($teacher->id)
        ->and(session('impersonator_id'))->toBe($admin->id);
});

test('an admin can sign in as a student', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();

    $this->actingAs($admin)->post(route('impersonate.store', $student));

    expect(Auth::id())->toBe($student->id);
});

test('the impersonated user can return to the admin account', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($admin)->post(route('impersonate.store', $teacher));

    $this->delete(route('impersonate.destroy'))
        ->assertRedirect(route('dashboard'));

    expect(Auth::id())->toBe($admin->id)
        ->and(session('impersonator_id'))->toBeNull();
});

test('impersonation shares the original admin with the front end', function () {
    $admin = User::factory()->admin()->create(['name' => 'Joe Lohr']);
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($admin)->post(route('impersonate.store', $teacher));

    $this->get(route('dashboard'))->assertInertia(
        fn ($page) => $page
            ->where('auth.impersonator.name', 'Joe Lohr')
            ->where('auth.user.id', $teacher->id)
            // The switch control is hidden while already switched.
            ->where('auth.abilities.impersonate', false)
    );
});

test('an instructor cannot sign in as anyone', function () {
    $teacher = User::factory()->teacher()->create();
    $other = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->post(route('impersonate.store', $other))
        ->assertForbidden();

    expect(Auth::id())->toBe($teacher->id);
});

test('a student cannot sign in as anyone', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->forTeacher($teacher)->create();

    $this->actingAs($student)
        ->post(route('impersonate.store', $teacher))
        ->assertForbidden();

    expect(Auth::id())->toBe($student->id);
});

test('an admin cannot sign in as another admin', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('impersonate.store', $other))
        ->assertForbidden();

    expect(Auth::id())->toBe($admin->id);
});

test('impersonation cannot be nested', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $another = User::factory()->teacher()->create();

    $this->actingAs($admin)->post(route('impersonate.store', $teacher));

    $this->post(route('impersonate.store', $another))->assertForbidden();

    expect(Auth::id())->toBe($teacher->id);
});

test('stopping without having started is rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('impersonate.destroy'))
        ->assertForbidden();

    expect(Auth::id())->toBe($admin->id);
});

test('guests cannot impersonate', function () {
    $teacher = User::factory()->teacher()->create();

    $this->post(route('impersonate.store', $teacher))
        ->assertRedirect(route('login'));
});

test('impersonation is unavailable outside local development', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();

    // Leaving the "testing" environment also drops Laravel's CSRF bypass, so
    // a matching token is supplied to keep this about the env guard alone.
    app()['env'] = 'production';

    $this->actingAs($admin)
        ->withSession(['_token' => 'a-valid-token'])
        ->post(route('impersonate.store', $teacher), ['_token' => 'a-valid-token'])
        ->assertNotFound();

    expect(Auth::id())->toBe($admin->id);
});

test('the switch control is not offered outside local development', function () {
    $admin = User::factory()->admin()->create();

    app()['env'] = 'production';

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(
        fn ($page) => $page->where('auth.abilities.impersonate', false)
    );
});
