<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\IntakeStoreRequest;
use App\Models\Intake;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class IntakeController extends Controller
{
    public function store(IntakeStoreRequest $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient);

        $patient->intakes()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Intake/output saved successfully']);
    }

    public function destroy(Request $request, Intake $intake): RedirectResponse
    {
        $this->authorizePatientAccess($request, $intake->patient);
        $this->authorizeVoiding($request, $intake);

        $intake->update(['deleted_by' => $request->user()->id]);
        $intake->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Intake record deleted']);
    }

    public function restore(Request $request, int $intake): RedirectResponse
    {
        $trashed = Intake::onlyTrashed()->findOrFail($intake);

        $this->authorizePatientAccess($request, $trashed->patient);
        $this->authorizeVoiding($request, $trashed);

        $trashed->restore();
        $trashed->update(['deleted_by' => null]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Intake record restored']);
    }

    /**
     * Students may void or restore only the entries they charted themselves;
     * the instructor and administrators may void any entry on the patient.
     */
    private function authorizeVoiding(Request $request, Intake $intake): void
    {
        $user = $request->user();

        abort_if($user->isStudent() && $intake->user_id !== $user->id, 403);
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
