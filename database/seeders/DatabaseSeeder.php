<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityLog;
use Illuminate\Database\Seeder;

/**
 * Builds a complete, coherent chart: people, then their patients, then the
 * entries charted against those patients. Order matters — each seeder reads
 * what the one before it wrote.
 *
 * Every seeder skips work it has already done, so running this against a
 * populated database will not duplicate records or reset passwords. For a
 * clean slate use `php artisan migrate:fresh --seed`.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Entries are written with back-dated timestamps, so the observers are
        // muted and ActivityLogSeeder derives the feed from them afterwards.
        ActivityLog::withoutRecording(function (): void {
            $this->call([
                UserSeeder::class,
                PatientSeeder::class,
                InvitationSeeder::class,
                VitalSeeder::class,
                IntakeSeeder::class,
                AdlSeeder::class,
            ]);
        });

        $this->call(ActivityLogSeeder::class);
    }
}
