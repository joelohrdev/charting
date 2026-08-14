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

        $vital->update(['deleted_by' => $request->user()->id]);
        $vital->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Vital deleted']);
    }

    public function restore(Request $request, int $vital): RedirectResponse
    {
        $trashed = Vital::onlyTrashed()->findOrFail($vital);

        $this->authorizePatientAccess($request, $trashed->patient);

        $trashed->restore();
        $trashed->update(['deleted_by' => null]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Vital restored']);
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
