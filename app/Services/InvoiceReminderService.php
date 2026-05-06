<?php

namespace App\Services;

use App\Models\Invoice;
use App\Jobs\SendInvoiceReminderJob;

class InvoiceReminderService
{
    public function process(): void
    {
        Invoice::with('client')
            ->whereIn('status', ['sent', 'viewed', 'overdue'])
            ->whereNull('paid_at')
            ->chunkById(100, function ($invoices) {

                foreach ($invoices as $invoice) {

                    if (! $invoice->client || ! $invoice->client->email) {
                        continue;
                    }

                    dispatch(new SendInvoiceReminderJob($invoice))
                        ->onQueue('emails');
                }
            });
    }
}