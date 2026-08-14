<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Stamps the user's last login and opens their activity feed with a session
 * entry, so an instructor can see at a glance when a student was last here.
 */
final class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $request = request();
        $session = $request->hasSession() ? $request->session() : null;

        // Returning from impersonation logs the administrator back in; that is
        // not a genuine sign-in and must not disturb their last-login stamp.
        if ($session?->pull('impersonation_ending') === true) {
            return;
        }

        $impersonatorId = $session?->get('impersonator_id');

        if ($impersonatorId !== null) {
            ActivityLog::record($user, ActivityAction::IMPERSONATED, null, [
                'impersonated_by' => $impersonatorId,
            ]);

            return;
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        ActivityLog::record($user, ActivityAction::SIGNED_IN);
    }
}
