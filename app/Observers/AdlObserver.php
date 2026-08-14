<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;

final class AdlObserver extends ChartEntryObserver
{
    protected function chartedAction(): ActivityAction
    {
        return ActivityAction::CHARTED_ADL;
    }

    protected function voidedAction(): ActivityAction
    {
        return ActivityAction::VOIDED_ADL;
    }

    protected function restoredAction(): ActivityAction
    {
        return ActivityAction::RESTORED_ADL;
    }
}
