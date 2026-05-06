<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'app:mark-overdue-invoices';

    protected $description = 'Mark invoices as overdue if past due date and unpaid';

    public function handle(): int
    {
        $this->info('Checking overdue invoices...');

        Invoice::query()
            ->whereNull('paid_at')
            ->whereDate('due_date', '<', now())
            ->where('status', '!=', 'overdue') // 🔒 avoid unnecessary processing
            ->chunkById(200, function ($invoices) {

                foreach ($invoices as $invoice) {

                    // 🔒 Cache lock prevents duplicate processing across workers
                    $lockKey = 'overdue-lock-' . $invoice->id;

                    if (cache()->has($lockKey)) {
                        continue;
                    }

                    cache()->put($lockKey, true, now()->addMinutes(10));

                    // 🔥 Use domain method (single source of truth)
                    $invoice->markAsOverdue();

                    $this->line("Marked overdue: Invoice #{$invoice->invoice_number}");

                    logger()->info('Invoice marked overdue', [
                        'invoice_id' => $invoice->id,
                        'status' => $invoice->status,
                    ]);

                    // optional cleanup (prevents long cache growth)
                    cache()->forget($lockKey);
                }
            });

        $this->info('Overdue invoice check completed.');

        return Command::SUCCESS;
    }
}