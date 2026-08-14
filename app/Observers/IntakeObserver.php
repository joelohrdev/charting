<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;

final class IntakeObserver extends ChartEntryObserver
{
    protected function chartedAction(): ActivityAction
    {
        return ActivityAction::CHARTED_INTAKE;
    }

    protected function voidedAction(): ActivityAction
    {
        return ActivityAction::VOIDED_INTAKE;
    }

    protected function restoredAction(): ActivityAction
    {
        return ActivityAction::RESTORED_INTAKE;
    }
}
