<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Adl;
use App\Models\Intake;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Derives the activity feed from the entries already seeded, so each log line
 * carries the timestamp of the work it describes rather than the moment the
 * seeder happened to run. Observer recording is suspended during seeding for
 * exactly this reason.
 */
final class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        if (ActivityLog::query()->exists()) {
            return;
        }

        $this->fromEntries(Vital::withTrashed()->with('patient')->get(), ActivityAction::CHARTED_VITALS, ActivityAction::VOIDED_VITALS);
        $this->fromEntries(Intake::withTrashed()->with('patient')->get(), ActivityAction::CHARTED_INTAKE, ActivityAction::VOIDED_INTAKE);
        $this->fromEntries(Adl::withTrashed()->with('patient')->get(), ActivityAction::CHARTED_ADL, ActivityAction::VOIDED_ADL);

        $this->sessions();
    }

    /**
     * @param  Collection<int, Model>  $entries
     */
    private function fromEntries(Collection $entries, ActivityAction $charted, ActivityAction $voided): void
    {
        $entries->each(function (Model $entry) use ($charted, $voided): void {
            $patient = $entry->patient;

            $properties = array_filter([
                'patient_id' => $patient?->id,
                'patient_name' => $patient?->name,
                'patient_mrn' => $patient?->mrn,
                'patient_room' => $patient?->room,
            ], fn ($value): bool => $value !== null);

            $this->write($entry->user_id, $charted, $entry, $properties, $entry->created_at);

            if ($entry->deleted_at !== null) {
                $this->write(
                    $entry->deleted_by ?? $entry->user_id,
                    $voided,
                    $entry,
                    $properties,
                    $entry->deleted_at,
                );
            }
        });
    }

    /**
     * A sign-in ahead of each user's earliest entry, plus a last-login stamp,
     * so the roster has something to show.
     */
    private function sessions(): void
    {
        User::query()
            ->whereIn('role', [Role::STUDENT, Role::TEACHER])
            ->get()
            ->each(function (User $user): void {
                $earliest = ActivityLog::where('user_id', $user->id)->min('created_at');

                $signedInAt = $earliest !== null
                    ? Carbon::parse($earliest)->subMinutes(fake()->numberBetween(5, 45))
                    : now()->subDays(fake()->numberBetween(1, 14));

                $this->write($user->id, ActivityAction::SIGNED_IN, null, [], $signedInAt);

                $user->forceFill([
                    'last_login_at' => $signedInAt,
                    'last_login_ip' => fake()->ipv4(),
                ])->saveQuietly();
            });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function write(
        ?int $userId,
        ActivityAction $action,
        ?Model $subject,
        array $properties,
        mixed $at,
    ): void {
        if ($userId === null) {
            return;
        }

        ActivityLog::forceCreate([
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => fake()->ipv4(),
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
