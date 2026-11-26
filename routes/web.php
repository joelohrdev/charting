<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdlController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\VitalController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::get('/invitation/{token}', [AcceptInvitationController::class, 'show'])->name('invitation.accept');
Route::post('/invitation/{token}', [AcceptInvitationController::class, 'store'])->name('invitation.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Local-only: sign in as an instructor or student to test their view.
    // Always registered so the generated route helpers exist for every build;
    // the controller refuses outside local development.
    Route::post('impersonate/{user}', [ImpersonationController::class, 'store'])->name('impersonate.store');
    Route::delete('impersonate', [ImpersonationController::class, 'destroy'])->name('impersonate.destroy');

    Route::middleware('can:viewTeacherPages')->group(function () {
        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('teachers/invites', [TeacherController::class, 'invites'])->name('teachers.invites');
        Route::post('teachers/invitations', [InvitationController::class, 'storeTeacher'])->name('teachers.invitations.store');
    });

    Route::middleware('can:viewStudentPages')->group(function () {
        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('students/invites', [InvitationController::class, 'index'])->name('students.invites');
        Route::get('students/deleted', [StudentController::class, 'deleted'])->name('students.deleted');
        Route::post('students/invitations', [InvitationController::class, 'storeStudent'])->name('students.invitations.store');
        Route::post('students/invitations/import', [InvitationController::class, 'importStudents'])->name('students.invitations.import');
    });

    Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
    Route::post('students/{student}/restore', [StudentController::class, 'restore'])->name('students.restore')->withTrashed();

    Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
    Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('invitations.resend');

    Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('patients/create', [PatientController::class, 'create'])->name('patients.create');
    Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
    Route::post('patients/import', [PatientController::class, 'import'])
        ->middleware('can:importPatients')
        ->name('patients.import');
    Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');

    Route::post('patients/{patient}/vitals', [VitalController::class, 'store'])->name('patients.vitals.store');
    Route::delete('vitals/{vital}', [VitalController::class, 'destroy'])->name('vitals.destroy');
    Route::post('vitals/{vital}/restore', [VitalController::class, 'restore'])->name('vitals.restore');

    Route::post('patients/{patient}/intakes', [IntakeController::class, 'store'])->name('patients.intakes.store');
    Route::delete('intakes/{intake}', [IntakeController::class, 'destroy'])->name('intakes.destroy');
    Route::post('intakes/{intake}/restore', [IntakeController::class, 'restore'])->name('intakes.restore');

    Route::post('patients/{patient}/adls', [AdlController::class, 'store'])->name('patients.adls.store');
    Route::delete('adls/{adl}', [AdlController::class, 'destroy'])->name('adls.destroy');
    Route::post('adls/{adl}/restore', [AdlController::class, 'restore'])->name('adls.restore');
});

require __DIR__.'/settings.php';
