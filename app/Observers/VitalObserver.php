<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;

final class VitalObserver extends ChartEntryObserver
{
    protected function chartedAction(): ActivityAction
    {
        return ActivityAction::CHARTED_VITALS;
    }

    protected function voidedAction(): ActivityAction
    {
        return ActivityAction::VOIDED_VITALS;
    }

    protected function restoredAction(): ActivityAction
    {
        return ActivityAction::RESTORED_VITALS;
    }
}
