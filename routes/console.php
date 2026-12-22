<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('research.auto_refresh')) {
    Schedule::command('market:import-spus')
        ->weekdays()->dailyAt('21:30')->timezone('America/New_York')->withoutOverlapping();
    Schedule::command('market:queue-candidates')
        ->weekdays()->dailyAt('22:00')->timezone('America/New_York')->withoutOverlapping();
    Schedule::command('valuation:refresh-relative')->hourly()->withoutOverlapping();
    Schedule::command('recommendations:refresh')->hourlyAt(15)->withoutOverlapping(60);
}
