<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\VitalStoreRequest;
use App\Models\Patient;
use App\Models\Vital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class VitalController extends Controller
{
    public function store(VitalStoreRequest $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient);

        $patient->vitals()->create([
            ...$request->vitalAttributes(),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Vital signs saved successfully']);
    }

    public function destroy(Request $request, Vital $vital): RedirectResponse
    {
        $this->authorizePatientAccess($request, $vital->patient);
        $this->authorizeVoiding($request, $vital);

        $vital->update(['deleted_by' => $request->user()->id]);
        $vital->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Vital deleted']);
    }

    public function restore(Request $request, int $vital): RedirectResponse
    {
        $trashed = Vital::onlyTrashed()->findOrFail($vital);

        $this->authorizePatientAccess($request, $trashed->patient);
        $this->authorizeVoiding($request, $trashed);

        $trashed->restore();
        $trashed->update(['deleted_by' => null]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Vital restored']);
    }

    /**
     * Students may void or restore only the entries they charted themselves;
     * the instructor and administrators may void any entry on the patient.
     */
    private function authorizeVoiding(Request $request, Vital $vital): void
    {
        $user = $request->user();

        abort_if($user->isStudent() && $vital->user_id !== $user->id, 403);
    }

    private function authorizePatientAccess(Request $request, Patient $patient): void
    {
        $user = $request->user();

        if ($user->is_admin) {
            return;
        }

        if ($user->isTeacher() && $patient->user_id === $user->id) {
            return;
        }

        if ($user->isStudent() && $patient->user_id === $user->teacher_id) {
            return;
        }

        abort(403);
    }
}
