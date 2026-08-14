<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Adl;
use App\Models\Intake;
use App\Models\Patient;
use App\Models\Vital;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Builds activity entries for work charted before the log existed.
 *
 * Observers only record from the moment they were added, so a database with
 * existing entries shows an empty audit trail beside non-zero totals. This
 * walks the entries and writes the rows that were never captured, stamped with
 * the time of the work rather than the time of the backfill.
 */
final class BackfillActivityLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'activity:backfill {--dry-run : Report what would be written without writing it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create activity log entries for charting that predates the activity log';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $written = 0;
        $written += $this->backfill(
            Vital::withTrashed()->with('patient')->get(),
            ActivityAction::CHARTED_VITALS,
            ActivityAction::VOIDED_VITALS,
            $dryRun,
        );
        $written += $this->backfill(
            Intake::withTrashed()->with('patient')->get(),
            ActivityAction::CHARTED_INTAKE,
            ActivityAction::VOIDED_INTAKE,
            $dryRun,
        );
        $written += $this->backfill(
            Adl::withTrashed()->with('patient')->get(),
            ActivityAction::CHARTED_ADL,
            ActivityAction::VOIDED_ADL,
            $dryRun,
        );
        $written += $this->backfillPatients($dryRun);

        if ($written === 0) {
            $this->info('Activity log is already complete; nothing to backfill.');

            return self::SUCCESS;
        }

        $this->info($dryRun
            ? "{$written} entries would be written. Re-run without --dry-run to apply."
            : "Backfilled {$written} activity entries.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Model>  $entries
     */
    private function backfill(
        Collection $entries,
        ActivityAction $charted,
        ActivityAction $voided,
        bool $dryRun,
    ): int {
        if ($entries->isEmpty()) {
            return 0;
        }

        $existing = $this->existingKeys($entries->first()->getMorphClass());
        $written = 0;

        foreach ($entries as $entry) {
            $patient = $entry->patient;

            $properties = array_filter([
                'patient_id' => $patient?->id,
                'patient_name' => $patient?->name,
                'patient_mrn' => $patient?->mrn,
                'patient_room' => $patient?->room,
            ], fn ($value): bool => $value !== null);

            $written += $this->write(
                $existing, $entry->user_id, $charted, $entry, $properties, $entry->created_at, $dryRun,
            );

            if ($entry->deleted_at !== null) {
                $written += $this->write(
                    $existing,
                    $entry->deleted_by ?? $entry->user_id,
                    $voided,
                    $entry,
                    $properties,
                    $entry->deleted_at,
                    $dryRun,
                );
            }
        }

        return $written;
    }

    private function backfillPatients(bool $dryRun): int
    {
        $patients = Patient::all();

        if ($patients->isEmpty()) {
            return 0;
        }

        $existing = $this->existingKeys($patients->first()->getMorphClass());
        $written = 0;

        foreach ($patients as $patient) {
            $written += $this->write(
                $existing,
                $patient->user_id,
                ActivityAction::ADMITTED_PATIENT,
                $patient,
                [
                    'patient_id' => $patient->id,
                    'patient_name' => $patient->name,
                    'patient_mrn' => $patient->mrn,
                    'patient_room' => $patient->room,
                ],
                $patient->created_at,
                $dryRun,
            );
        }

        return $written;
    }

    /**
     * Already-logged "{subject_id}:{action}" pairs, so re-running is a no-op.
     *
     * @return array<string, true>
     */
    private function existingKeys(string $morphClass): array
    {
        return ActivityLog::query()
            ->where('subject_type', $morphClass)
            ->get(['subject_id', 'action'])
            ->mapWithKeys(fn (ActivityLog $log): array => [
                "{$log->subject_id}:{$log->action->value}" => true,
            ])
            ->all();
    }

    /**
     * @param  array<string, true>  $existing
     * @param  array<string, mixed>  $properties
     */
    private function write(
        array &$existing,
        ?int $userId,
        ActivityAction $action,
        Model $subject,
        array $properties,
        mixed $at,
        bool $dryRun,
    ): int {
        if ($userId === null || $at === null) {
            return 0;
        }

        $key = "{$subject->getKey()}:{$action->value}";

        if (isset($existing[$key])) {
            return 0;
        }

        $existing[$key] = true;

        if (! $dryRun) {
            ActivityLog::forceCreate([
                'user_id' => $userId,
                'action' => $action,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'properties' => $properties === [] ? null : $properties,
                'ip_address' => null,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        return 1;
    }
}
