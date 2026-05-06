<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Attributes\Description;
use App\Models\Invoice;
use App\Jobs\SendInvoiceReminderJob;

#[Signature('app:send-invoice-reminders')]
#[Description('Send reminders for upcoming and overdue invoices')]
class SendInvoiceReminders extends Command
{
    public function handle(): int
    {
        $this->info('Starting invoice reminder scan...');

        // 🔎 Only unpaid invoices
        Invoice::query()
            ->whereNull('paid_at')
            ->chunkById(100, function ($invoices) {

                foreach ($invoices as $invoice) {

                    // Skip drafts
                    if ($invoice->status === 'draft') {
                        continue;
                    }

                    $dueDate = $invoice->due_date;

                    // 📅 Due tomorrow
                    if ($dueDate->isTomorrow()) {
                        SendInvoiceReminderJob::dispatch($invoice)
                            ->onQueue('emails');

                        logger('Reminder (due tomorrow): ' . $invoice->id);
                    }

                    // 📅 Due today
                    elseif ($dueDate->isToday()) {
                        SendInvoiceReminderJob::dispatch($invoice)
                            ->onQueue('emails');

                        logger('Reminder (due today): ' . $invoice->id);
                    }

                    // ⏰ Overdue
                    elseif ($dueDate->isPast()) {
                        SendInvoiceReminderJob::dispatch($invoice)
                            ->onQueue('emails');

                        logger('Reminder (overdue): ' . $invoice->id);
                    }
                }

            });

        $this->info('Invoice reminders processed successfully.');

        return Command::SUCCESS;
    }
}