<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The people who use the chart: one administrator, a handful of instructors,
 * and a cohort of students under each of them.
 *
 * Named accounts are created with `firstOrCreate`, so re-running this against
 * a database that already holds them leaves their passwords untouched.
 */
final class UserSeeder extends Seeder
{
    /**
     * Instructors who own patient records. Students only ever see the patients
     * belonging to the instructor they are assigned to.
     *
     * @var list<array{name: string, email: string}>
     */
    private const array INSTRUCTORS = [
        ['name' => 'Dana Whitfield', 'email' => 'dana.whitfield@example.edu'],
        ['name' => 'Marcus Reyes', 'email' => 'marcus.reyes@example.edu'],
        ['name' => 'Priya Raman', 'email' => 'priya.raman@example.edu'],
    ];

    private const int STUDENTS_PER_INSTRUCTOR = 5;

    public function run(): void
    {
        $this->administrator();

        foreach (self::INSTRUCTORS as $instructor) {
            $teacher = User::firstOrCreate(
                ['email' => $instructor['email']],
                [
                    'name' => $instructor['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_admin' => false,
                    'role' => Role::TEACHER,
                    'teacher_id' => null,
                ],
            );

            if ($teacher->students()->exists()) {
                continue;
            }

            User::factory()
                ->count(self::STUDENTS_PER_INSTRUCTOR)
                ->forTeacher($teacher)
                ->create();
        }
    }

    /**
     * Joe's own account. Kept idempotent so seeding an existing database never
     * resets the password he actually signs in with.
     */
    private function administrator(): User
    {
        return User::firstOrCreate(
            ['email' => 'joelohr01@gmail.com'],
            [
                'name' => 'Joe Lohr',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_admin' => true,
                'role' => null,
                'teacher_id' => null,
            ],
        );
    }
}
