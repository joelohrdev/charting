<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

final class RecordLogout
{
    public function handle(Logout $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        ActivityLog::record($user, ActivityAction::SIGNED_OUT);
    }
}
