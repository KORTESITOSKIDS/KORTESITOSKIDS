<?php

use App\Models\Appointment;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Holds nobody confirmed (RQ-09); they already look free, this only clears their rows.
Schedule::command('model:prune', ['--model' => [Appointment::class]])->hourly();
