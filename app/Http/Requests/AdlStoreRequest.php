<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Activity;
use App\Enums\AmbulationResponse;
use App\Enums\AntiEmbolismDevice;
use App\Enums\AntiEmbolismStatus;
use App\Enums\Bathing;
use App\Enums\Deodorant;
use App\Enums\Hair;
use App\Enums\HandsArms;
use App\Enums\HandsFeet;
use App\Enums\HeadBedElevated;
use App\Enums\LevelOfAssist;
use App\Enums\LevelOfRepositioning;
use App\Enums\LevelOfTransfer;
use App\Enums\LinenChange;
use App\Enums\Mobility;
use App\Enums\MobilityAssistDevices;
use App\Enums\NailCare;
use App\Enums\OralCare;
use App\Enums\PositioningFrequency;
use App\Enums\RangeOfMotion;
use App\Enums\Repositioned;
use App\Enums\Shave;
use App\Enums\Skin;
use App\Enums\TransportMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdlStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $array = ['nullable', 'array'];
        $comment = ['nullable', 'string', 'max:1000'];

        return [
            'bathing' => $array,
            'bathing.*' => [Rule::enum(Bathing::class)],
            'bathing_comment' => $comment,
            'bathing_level_of_assist' => $array,
            'bathing_level_of_assist.*' => [Rule::enum(LevelOfAssist::class)],
            'bathing_level_of_assist_comment' => $comment,

            'oral_care' => $array,
            'oral_care.*' => [Rule::enum(OralCare::class)],
            'oral_care_comment' => $comment,
            'oral_care_level_of_assist' => $array,
            'oral_care_level_of_assist.*' => [Rule::enum(LevelOfAssist::class)],
            'oral_care_level_of_assist_comment' => $comment,

            'linen_change' => $array,
            'linen_change.*' => [Rule::enum(LinenChange::class)],
            'linen_change_comment' => $comment,

            'hair' => $array,
            'hair.*' => [Rule::enum(Hair::class)],
            'hair_comment' => $comment,

            'shave' => $array,
            'shave.*' => [Rule::enum(Shave::class)],
            'shave_comment' => $comment,

            'deodorant' => $array,
            'deodorant.*' => [Rule::enum(Deodorant::class)],
            'deodorant_comment' => $comment,

            'nail_care' => $array,
            'nail_care.*' => [Rule::enum(NailCare::class)],
            'nail_care_comment' => $comment,

            'skin' => $array,
            'skin.*' => [Rule::enum(Skin::class)],
            'skin_comment' => $comment,

            'observations' => $comment,

            'activity' => $array,
            'activity.*' => [Rule::enum(Activity::class)],
            'activity_comment' => $comment,

            'mobility' => $array,
            'mobility.*' => [Rule::enum(Mobility::class)],
            'mobility_comment' => $comment,

            'level_of_transfer_assist' => $array,
            'level_of_transfer_assist.*' => [Rule::enum(LevelOfTransfer::class)],
            'level_of_transfer_assist_comment' => $comment,

            'assistive_device' => $array,
            'assistive_device.*' => [Rule::enum(MobilityAssistDevices::class)],
            'assistive_device_comment' => $comment,

            'distance_ambulated' => ['nullable', 'integer', 'min:0'],

            'ambulation_response' => $array,
            'ambulation_response.*' => [Rule::enum(AmbulationResponse::class)],
            'ambulation_response_comment' => $comment,

            'level_of_repositioning_assistance' => $array,
            'level_of_repositioning_assistance.*' => [Rule::enum(LevelOfRepositioning::class)],
            'level_of_repositioning_assistance_comment' => $comment,

            'repositioned' => $array,
            'repositioned.*' => [Rule::enum(Repositioned::class)],
            'repositioned_comment' => $comment,

            'positioning_frequency' => $array,
            'positioning_frequency.*' => [Rule::enum(PositioningFrequency::class)],
            'positioning_frequency_comment' => $comment,

            'head_of_bed_elevated' => $array,
            'head_of_bed_elevated.*' => [Rule::enum(HeadBedElevated::class)],
            'head_of_bed_elevated_comment' => $comment,

            'heels_feet' => $array,
            'heels_feet.*' => [Rule::enum(HandsFeet::class)],
            'heels_feet_comment' => $comment,

            'hands_arms' => $array,
            'hands_arms.*' => [Rule::enum(HandsArms::class)],
            'hands_arms_comment' => $comment,

            'range_of_motion' => $array,
            'range_of_motion.*' => [Rule::enum(RangeOfMotion::class)],
            'range_of_motion_comment' => $comment,

            'transport_method' => $array,
            'transport_method.*' => [Rule::enum(TransportMethod::class)],
            'transport_method_comment' => $comment,

            'anti_embolism_device' => $array,
            'anti_embolism_device.*' => [Rule::enum(AntiEmbolismDevice::class)],
            'anti_embolism_device_comment' => $comment,

            'anti_embolism_status' => $array,
            'anti_embolism_status.*' => [Rule::enum(AntiEmbolismStatus::class)],
            'anti_embolism_status_comment' => $comment,
        ];
    }
}
