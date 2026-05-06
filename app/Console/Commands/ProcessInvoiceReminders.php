<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InvoiceReminderService;

class ProcessInvoiceReminders extends Command
{
    protected $signature = 'app:process-invoice-reminders';
    protected $description = 'Process invoice reminders safely';

    public function handle(): void
    {
        app(InvoiceReminderService::class)->process();
    }
}