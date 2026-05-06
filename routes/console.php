<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Artisan Commands
|--------------------------------------------------------------------------
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| 🧠 ENTERPRISE SAAS AUTOMATION LAYER
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| 🔁 1. Generate Recurring Invoices
|--------------------------------------------------------------------------
*/
Schedule::command('app:run-recurring-invoices')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->runInBackground();

/*
|--------------------------------------------------------------------------
| ⏰ 2. Mark Overdue Invoices
|--------------------------------------------------------------------------
| (make sure this command exists)
|--------------------------------------------------------------------------
*/
Schedule::command('app:mark-overdue-invoices')
    ->dailyAt('01:00')
    ->withoutOverlapping()
    ->runInBackground();

/*
|--------------------------------------------------------------------------
| 📩 3. Invoice Reminder Engine
|--------------------------------------------------------------------------
| (make sure this command exists)
|--------------------------------------------------------------------------
*/
Schedule::command('app:process-invoice-reminders')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();