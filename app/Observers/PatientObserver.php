<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Str;

final class PatientObserver
{
    public function creating(Patient $patient): void
    {
        $patient->uuid = (string) Str::uuid();
    }

    public function created(Patient $patient): void
    {
        $author = User::find($patient->user_id);

        if ($author === null) {
            return;
        }

        ActivityLog::record($author, ActivityAction::ADMITTED_PATIENT, $patient, [
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'patient_mrn' => $patient->mrn,
            'patient_room' => $patient->room,
        ]);
    }
}
