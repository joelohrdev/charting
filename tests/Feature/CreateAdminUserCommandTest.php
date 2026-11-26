<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

test('it creates an admin who can sign in with the printed password', function () {
    $exitCode = Artisan::call('app:create-admin-user', [
        'email' => 'admin@example.com',
        '--name' => 'Joe Lohr',
    ]);

    expect($exitCode)->toBe(0);

    preg_match('/Password: (\S+)/', Artisan::output(), $matches);
    $printedPassword = $matches[1] ?? null;

    $admin = User::firstWhere('email', 'admin@example.com');

    expect($printedPassword)->not->toBeNull()
        ->and(mb_strlen($printedPassword))->toBe(20)
        ->and($admin->name)->toBe('Joe Lohr')
        ->and($admin->is_admin)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check($printedPassword, $admin->password))->toBeTrue();
});

test('each admin gets a different password', function () {
    Artisan::call('app:create-admin-user', ['email' => 'first@example.com']);
    $firstOutput = Artisan::output();

    Artisan::call('app:create-admin-user', ['email' => 'second@example.com']);
    $secondOutput = Artisan::output();

    preg_match('/Password: (\S+)/', $firstOutput, $first);
    preg_match('/Password: (\S+)/', $secondOutput, $second);

    expect($first[1])->not->toBe($second[1]);
});

test('it refuses an email that is already registered', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('app:create-admin-user', ['email' => 'taken@example.com'])
        ->expectsOutputToContain('already been taken')
        ->assertFailed();

    expect(User::where('email', 'taken@example.com')->count())->toBe(1);
});

test('it refuses an invalid email', function () {
    $this->artisan('app:create-admin-user', ['email' => 'not-an-email'])
        ->assertFailed();

    expect(User::count())->toBe(0);
});
