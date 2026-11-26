<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AdlStoreRequest;
use App\Models\Adl;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdlController extends Controller
{
    public function store(AdlStoreRequest $request, Patient $patient): RedirectResponse
    {
        $this->authorizePatientAccess($request, $patient);

        $patient->adls()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'ADL record saved successfully']);
    }

    public function destroy(Request $request, Adl $adl): RedirectResponse
    {
        $this->authorizePatientAccess($request, $adl->patient);
        $this->authorizeVoiding($request, $adl);

        $adl->update(['deleted_by' => $request->user()->id]);
        $adl->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'ADL record deleted']);
    }

    public function restore(Request $request, int $adl): RedirectResponse
    {
        $trashed = Adl::onlyTrashed()->findOrFail($adl);

        $this->authorizePatientAccess($request, $trashed->patient);
        $this->authorizeVoiding($request, $trashed);

        $trashed->restore();
        $trashed->update(['deleted_by' => null]);

        return back()->with('toast', ['type' => 'success', 'message' => 'ADL record restored']);
    }

    /**
     * Students may void or restore only the entries they charted themselves;
     * the instructor and administrators may void any entry on the patient.
     */
    private function authorizeVoiding(Request $request, Adl $adl): void
    {
        $user = $request->user();

        abort_if($user->isStudent() && $adl->user_id !== $user->id, 403);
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
