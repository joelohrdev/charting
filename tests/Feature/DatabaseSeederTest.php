<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Adl;
use App\Models\Intake;
use App\Models\Invitation;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('seeding creates the administrator account', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'joelohr01@gmail.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->is_admin)->toBeTrue()
        ->and($admin->role)->toBeNull();
});

test('seeding twice never duplicates the administrator', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'joelohr01@gmail.com')->count())->toBe(1);
});

test('seeding an existing administrator leaves their password alone', function () {
    User::factory()->admin()->create([
        'email' => 'joelohr01@gmail.com',
        'password' => Hash::make('the-real-password'),
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'joelohr01@gmail.com')->first();

    expect(Hash::check('the-real-password', $admin->password))->toBeTrue();
});

test('seeding creates instructors each with a cohort of students', function () {
    $this->seed(DatabaseSeeder::class);

    $instructors = User::where('role', Role::TEACHER)->get();

    expect($instructors)->not->toBeEmpty();

    $instructors->each(function (User $instructor) {
        expect($instructor->students()->where('role', Role::STUDENT)->count())
            ->toBeGreaterThan(0);
    });
});

test('every patient belongs to an instructor so students can see them', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Patient::count())->toBeGreaterThan(0);

    Patient::with('user')->get()->each(function (Patient $patient) {
        expect($patient->user)->not->toBeNull()
            ->and($patient->user->role)->toBe(Role::TEACHER);
    });
});

test('seeding charts vitals, intake and ADLs against every patient', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Vital::withTrashed()->count())->toBeGreaterThan(0)
        ->and(Intake::count())->toBeGreaterThan(0)
        ->and(Adl::count())->toBeGreaterThan(0);

    Patient::all()->each(function (Patient $patient) {
        expect($patient->vitals()->withTrashed()->count())->toBeGreaterThan(0)
            ->and($patient->intakes()->count())->toBeGreaterThan(0)
            ->and($patient->adls()->count())->toBeGreaterThan(0);
    });
});

test('charted entries are attributed to a user who can see the patient', function () {
    $this->seed(DatabaseSeeder::class);

    Vital::with(['user', 'patient'])->get()->each(function (Vital $vital) {
        $charter = $vital->user;

        expect($charter)->not->toBeNull();

        // Either the instructor who owns the record, or one of their students.
        expect($charter->id === $vital->patient->user_id
            || $charter->teacher_id === $vital->patient->user_id)->toBeTrue();
    });
});

test('vitals are charted across distinct times so the flowsheet has columns', function () {
    $this->seed(DatabaseSeeder::class);

    $patient = Patient::first();

    $times = $patient->vitals()->withTrashed()->pluck('created_at')
        ->map(fn ($time) => $time->toDateTimeString())
        ->unique();

    expect($times->count())->toBeGreaterThan(1);
});

test('no patient is charted more than ten sets of vitals', function () {
    $this->seed(DatabaseSeeder::class);

    Patient::all()->each(function (Patient $patient) {
        expect($patient->vitals()->withTrashed()->count())
            ->toBeGreaterThanOrEqual(1)
            ->toBeLessThanOrEqual(10);
    });
});

test('nothing is charted before the patient was admitted', function () {
    $this->seed(DatabaseSeeder::class);

    Patient::with(['vitals' => fn ($q) => $q->withTrashed(), 'intakes', 'adls'])
        ->get()
        ->each(function (Patient $patient) {
            $entries = collect()
                ->concat($patient->vitals)
                ->concat($patient->intakes)
                ->concat($patient->adls);

            $entries->each(function ($entry) use ($patient) {
                expect($entry->created_at->greaterThanOrEqualTo($patient->admission_date))
                    ->toBeTrue();
            });
        });
});

test('seeding creates invitations in every state the roster renders', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Invitation::whereNull('accepted_at')->where('expires_at', '>', now())->count())
        ->toBeGreaterThan(0)
        ->and(Invitation::whereNull('accepted_at')->where('expires_at', '<', now())->count())
        ->toBeGreaterThan(0)
        ->and(Invitation::whereNotNull('accepted_at')->count())
        ->toBeGreaterThan(0);
});

test('seeding twice does not duplicate patients or entries', function () {
    $this->seed(DatabaseSeeder::class);

    $patients = Patient::count();
    $vitals = Vital::withTrashed()->count();

    $this->seed(DatabaseSeeder::class);

    expect(Patient::count())->toBe($patients)
        ->and(Vital::withTrashed()->count())->toBe($vitals);
});
