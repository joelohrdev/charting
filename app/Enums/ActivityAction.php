<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityAction: string
{
    case SIGNED_IN = 'signed_in';
    case SIGNED_OUT = 'signed_out';
    case IMPERSONATED = 'impersonated';

    case ADMITTED_PATIENT = 'admitted_patient';
    case IMPORTED_PATIENTS = 'imported_patients';

    case CHARTED_VITALS = 'charted_vitals';
    case VOIDED_VITALS = 'voided_vitals';
    case RESTORED_VITALS = 'restored_vitals';

    case CHARTED_INTAKE = 'charted_intake';
    case VOIDED_INTAKE = 'voided_intake';
    case RESTORED_INTAKE = 'restored_intake';

    case CHARTED_ADL = 'charted_adl';
    case VOIDED_ADL = 'voided_adl';
    case RESTORED_ADL = 'restored_adl';

    public function label(): string
    {
        return match ($this) {
            self::SIGNED_IN => 'Signed in',
            self::SIGNED_OUT => 'Signed out',
            self::IMPERSONATED => 'Account accessed by an administrator',
            self::ADMITTED_PATIENT => 'Admitted a patient',
            self::IMPORTED_PATIENTS => 'Imported patients',
            self::CHARTED_VITALS => 'Charted vital signs',
            self::VOIDED_VITALS => 'Voided vital signs',
            self::RESTORED_VITALS => 'Restored vital signs',
            self::CHARTED_INTAKE => 'Charted intake and output',
            self::VOIDED_INTAKE => 'Voided intake and output',
            self::RESTORED_INTAKE => 'Restored intake and output',
            self::CHARTED_ADL => 'Charted activities of daily living',
            self::VOIDED_ADL => 'Voided activities of daily living',
            self::RESTORED_ADL => 'Restored activities of daily living',
        };
    }

    /**
     * How the entry reads on the feed — session events are quiet, voiding is
     * worth a second look.
     */
    public function tone(): string
    {
        return match ($this) {
            self::SIGNED_IN, self::SIGNED_OUT => 'muted',
            self::IMPERSONATED => 'caution',
            self::VOIDED_VITALS, self::VOIDED_INTAKE, self::VOIDED_ADL => 'critical',
            self::RESTORED_VITALS, self::RESTORED_INTAKE, self::RESTORED_ADL => 'caution',
            default => 'primary',
        };
    }
}
