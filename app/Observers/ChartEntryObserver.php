<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records what a student charted, voided or restored on a patient.
 *
 * The patient's details are copied onto the log entry rather than only
 * referenced, so the feed still reads correctly if the record later changes.
 */
abstract class ChartEntryObserver
{
    abstract protected function chartedAction(): ActivityAction;

    abstract protected function voidedAction(): ActivityAction;

    abstract protected function restoredAction(): ActivityAction;

    public function created(Model $entry): void
    {
        $this->record($entry, $this->chartedAction(), $entry->user_id);
    }

    public function deleted(Model $entry): void
    {
        // The controller stamps deleted_by before soft-deleting; fall back to
        // the original author if it somehow was not set.
        $this->record($entry, $this->voidedAction(), $entry->deleted_by ?? $entry->user_id);
    }

    public function restored(Model $entry): void
    {
        $this->record($entry, $this->restoredAction(), $entry->user_id);
    }

    private function record(Model $entry, ActivityAction $action, ?int $actorId): void
    {
        if ($actorId === null) {
            return;
        }

        $actor = User::find($actorId);

        if ($actor === null) {
            return;
        }

        ActivityLog::record($actor, $action, $entry, $this->properties($entry));
    }

    /**
     * @return array<string, mixed>
     */
    private function properties(Model $entry): array
    {
        $patient = $entry->patient;

        $properties = [
            'patient_id' => $patient?->id,
            'patient_name' => $patient?->name,
            'patient_mrn' => $patient?->mrn,
            'patient_room' => $patient?->room,
            'impersonated_by' => $this->impersonatorId(),
        ];

        return array_filter($properties, fn ($value): bool => $value !== null);
    }

    /**
     * An administrator signed in as this user leaves a mark on the entry, so
     * the trail stays honest about who was actually at the keyboard.
     */
    private function impersonatorId(): ?int
    {
        $request = request();

        if (! $request->hasSession()) {
            return null;
        }

        return $request->session()->get('impersonator_id');
    }
}
