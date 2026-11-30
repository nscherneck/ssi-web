<?php

use App\Mail\WeeklyUpdate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| On Laravel Cloud, turn on the scheduler for the environment and these run
| automatically. (On a VPS: a cron entry running `php artisan schedule:run`
| every minute.)
|
*/

Schedule::call(function () {
    Mail::to('nathan.scherneck@gmail.com')->send(new WeeklyUpdate);
})->name('weekly-update-email')
    ->weeklyOn(1, '6:00')
    ->timezone('America/Los_Angeles');

if (app()->environment('production')) {
    Schedule::command('backup:clean')->dailyAt('01:00')->timezone('America/Los_Angeles');
    Schedule::command('backup:run --only-db')->dailyAt('02:00')->timezone('America/Los_Angeles');
    Schedule::command('backup:monitor')->dailyAt('03:00')->timezone('America/Los_Angeles');
}
