<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('closing:eod')->dailyAt('23:30')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('closing:eom')->monthlyOn(1, '00:30')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
Schedule::command('closing:eoy')->yearlyOn(1, 1, '01:00')->timezone('Asia/Jakarta')->withoutOverlapping()->onOneServer();
