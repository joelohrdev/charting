<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Activity;
use App\Enums\ActivityAction;
use App\Enums\AmbulationResponse;
use App\Enums\AntiEmbolismDevice;
use App\Enums\AntiEmbolismStatus;
use App\Enums\Appetite;
use App\Enums\Bathing;
use App\Enums\BpMethod;
use App\Enums\BpSource;
use App\Enums\Deodorant;
use App\Enums\EmesisAmount;
use App\Enums\EmesisCharacteristics;
use App\Enums\FacePainScale;
use App\Enums\Hair;
use App\Enums\HandsArms;
use App\Enums\HandsFeet;
use App\Enums\HeadBedElevated;
use App\Enums\Heart;
use App\Enums\LevelOfAssist;
use App\Enums\LevelOfRepositioning;
use App\Enums\LevelOfTransfer;
use App\Enums\LinenChange;
use App\Enums\Mobility;
use App\Enums\MobilityAssistDevices;
use App\Enums\NailCare;
use App\Enums\NumericPainScale;
use App\Enums\OralCare;
use App\Enums\Oxygen;
use App\Enums\PainDescriptors;
use App\Enums\PainScale;
use App\Enums\PatientPosition;
use App\Enums\PositioningFrequency;
use App\Enums\RangeOfMotion;
use App\Enums\Repositioned;
use App\Enums\Shave;
use App\Enums\Skin;
use App\Enums\StoolAmount;
use App\Enums\StoolCharacteristics;
use App\Enums\Temp;
use App\Enums\TransportMethod;
use App\Enums\UnableToEatDrink;
use App\Enums\UrineCharacteristics;
use App\Http\Requests\PatientImportRequest;
use App\Http\Requests\PatientStoreRequest;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Services\PatientCsvImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $patients = $this->visiblePatientsQuery($request)
            ->when($search, fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('patients/Index', [
            'patients' => $patients,
            'search' => $search,
            'canCreate' => ! $request->user()->isStudent(),
            'canImport' => $request->user()->can('importPatients'),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_if($request->user()->isStudent(), 403);

        return Inertia::render('patients/Create');
    }

    public function store(PatientStoreRequest $request): RedirectResponse
    {
        $patient = $request->user()->patients()->create($request->validated());

        return redirect()
            ->route('patients.show', $patient)
            ->with('toast', ['type' => 'success', 'message' => 'Patient record saved successfully']);
    }

    public function import(PatientImportRequest $request, PatientCsvImporter $importer): RedirectResponse
    {
        $result = $importer->import(
            $request->file('file')->getRealPath(),
            $request->user(),
        );

        ActivityLog::record(
            $request->user(),
            ActivityAction::IMPORTED_PATIENTS,
            null,
            ['imported' => $result['imported'], 'skipped' => count($result['errors'])],
        );

        $message = "Imported {$result['imported']} patient(s).";

        if ($result['errors'] !== []) {
            $shown = array_slice($result['errors'], 0, 3);
            $message .= ' '.count($result['errors']).' row(s) skipped: '.implode(' | ', $shown);

            return back()->with('toast', ['type' => 'error', 'message' => $message]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => $message]);
    }

    public function show(Request $request, Patient $patient): Response
    {
        $this->authorizePatientAccess($request, $patient);

        $vitals = $patient->vitals()
            ->withTrashed()
            ->with(['user:id,name', 'deletedBy:id,name'])
            ->orderBy('created_at')
            ->get();

        $intakes = $patient->intakes()
            ->withTrashed()
            ->with(['user:id,name', 'deletedBy:id,name'])
            ->orderBy('created_at')
            ->get();

        $adls = $patient->adls()
            ->withTrashed()
            ->with(['user:id,name', 'deletedBy:id,name'])
            ->orderBy('created_at')
            ->get();

        return Inertia::render('patients/Show', [
            'patient' => $patient,
            'vitals' => $vitals,
            'intakes' => $intakes,
            'adls' => $adls,
            'options' => [
                'temp' => self::enumOptions(Temp::class),
                'heart' => self::enumOptions(Heart::class),
                'bp_source' => self::enumOptions(BpSource::class),
                'bp_method' => self::enumOptions(BpMethod::class),
                'patient_position' => self::enumOptions(PatientPosition::class),
                'pain_scale' => self::enumOptions(PainScale::class),
                'pain_descriptors' => self::enumOptions(PainDescriptors::class),
                'oxygen' => self::enumOptions(Oxygen::class),
                'numeric_pain_scale' => self::enumOptions(NumericPainScale::class),
                'face_pain_scale' => self::enumOptions(FacePainScale::class),
                'appetite' => self::enumOptions(Appetite::class),
                'unable_to_eat_drink' => self::enumOptions(UnableToEatDrink::class),
                'urine_characteristics' => self::enumOptions(UrineCharacteristics::class),
                'stool_amount' => self::enumOptions(StoolAmount::class),
                'stool_characteristics' => self::enumOptions(StoolCharacteristics::class),
                'emesis_characteristics' => self::enumOptions(EmesisCharacteristics::class),
                'emesis_amount' => self::enumOptions(EmesisAmount::class),
                'bathing' => self::enumOptions(Bathing::class),
                'level_of_assist' => self::enumOptions(LevelOfAssist::class),
                'oral_care' => self::enumOptions(OralCare::class),
                'linen_change' => self::enumOptions(LinenChange::class),
                'hair' => self::enumOptions(Hair::class),
                'shave' => self::enumOptions(Shave::class),
                'deodorant' => self::enumOptions(Deodorant::class),
                'nail_care' => self::enumOptions(NailCare::class),
                'skin' => self::enumOptions(Skin::class),
                'activity' => self::enumOptions(Activity::class),
                'mobility' => self::enumOptions(Mobility::class),
                'level_of_transfer' => self::enumOptions(LevelOfTransfer::class),
                'mobility_assist_devices' => self::enumOptions(MobilityAssistDevices::class),
                'ambulation_response' => self::enumOptions(AmbulationResponse::class),
                'level_of_repositioning' => self::enumOptions(LevelOfRepositioning::class),
                'repositioned' => self::enumOptions(Repositioned::class),
                'positioning_frequency' => self::enumOptions(PositioningFrequency::class),
                'head_bed_elevated' => self::enumOptions(HeadBedElevated::class),
                'hands_feet' => self::enumOptions(HandsFeet::class),
                'hands_arms' => self::enumOptions(HandsArms::class),
                'range_of_motion' => self::enumOptions(RangeOfMotion::class),
                'transport_method' => self::enumOptions(TransportMethod::class),
                'anti_embolism_device' => self::enumOptions(AntiEmbolismDevice::class),
                'anti_embolism_status' => self::enumOptions(AntiEmbolismStatus::class),
            ],
        ]);
    }

    /**
     * @param  class-string  $enum
     * @return array<int, array<string, string>>
     */
    private static function enumOptions(string $enum): array
    {
        return collect($enum::cases())
            ->map(fn ($case) => ['value' => (string) $case->value, 'label' => $case->label()])
            ->all();
    }

    private function visiblePatientsQuery(Request $request): Builder
    {
        $user = $request->user();

        if ($user->is_admin) {
            return Patient::query();
        }

        if ($user->isTeacher()) {
            return Patient::where('user_id', $user->id);
        }

        return Patient::where('user_id', $user->teacher_id);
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
