<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Outstanding invitations for each instructor, covering all three states the
 * roster screens render: pending, expired, and already accepted.
 */
final class InvitationSeeder extends Seeder
{
    private const int PENDING_PER_INSTRUCTOR = 2;

    public function run(): void
    {
        $instructors = User::query()->where('role', Role::TEACHER)->get();

        if ($instructors->isEmpty()) {
            $this->command?->warn('No instructors found — run UserSeeder first.');

            return;
        }

        $instructors->each(function (User $instructor): void {
            if ($instructor->invitations()->exists()) {
                return;
            }

            Invitation::factory()
                ->count(self::PENDING_PER_INSTRUCTOR)
                ->forTeacher($instructor)
                ->create(['role' => Role::STUDENT]);

            Invitation::factory()
                ->expired()
                ->forTeacher($instructor)
                ->create(['role' => Role::STUDENT]);

            Invitation::factory()
                ->accepted()
                ->forTeacher($instructor)
                ->create(['role' => Role::STUDENT]);
        });
    }
}
