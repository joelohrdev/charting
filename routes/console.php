<?php

use App\Models\Invitation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expired password reset links are never used again.
Schedule::command('auth:clear-resets')->everyFifteenMinutes();

// Invitations that expired unaccepted, so their student IDs can be invited again.
Schedule::command('model:prune', ['--model' => [Invitation::class]])->daily();
