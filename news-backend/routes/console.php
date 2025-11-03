<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule news scraping every day at 2 AM
Schedule::command('news:scrape --days=1')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->runInBackground();
