<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Notifications\InvoiceReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendInvoiceReminderJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 300;

    /**
     * Prevent duplicate runs globally
     */
    public function uniqueId(): string
    {
        return 'invoice-reminders-global';
    }

    public function handle(): void
    {
        /*
        |--------------------------------------------------------------------------
        | TENANT-SAFE QUERY (FIXED)
        |--------------------------------------------------------------------------
        */
        Invoice::query()
            ->with(['client', 'company'])
            ->whereIn('status', ['sent', 'viewed', 'overdue'])
            ->whereNull('paid_at')
            ->whereDate('due_date', '<=', now()->addDays(2))
            ->chunkById(100, function ($invoices) {

                foreach ($invoices as $invoice) {

                    /*
                    |--------------------------------------------------------------------------
                    | TENANT SAFETY CHECK
                    |--------------------------------------------------------------------------
                    */
                    if (!$invoice->company_id) {
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | VALIDATION
                    |--------------------------------------------------------------------------
                    */
                    $client = $invoice->client;

                    if (!$client || !$client->email) {
                        Log::warning('Reminder skipped (missing client/email)', [
                            'invoice_id' => $invoice->id,
                        ]);
                        continue;
                    }

                    if ($invoice->paid_at) {
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | DISTRIBUTED LOCK (SHORT + SAFE)
                    |--------------------------------------------------------------------------
                    */
                    $lock = Cache::lock("invoice-reminder:{$invoice->id}", 120);

                    if (!$lock->get()) {
                        continue;
                    }

                    try {

                        /*
                        |--------------------------------------------------------------------------
                        | AUTO OVERDUE SYNC
                        |--------------------------------------------------------------------------
                        */
                        if ($invoice->isOverdue()) {
                            $invoice->markAsOverdue();
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | ESCALATION LEVEL
                        |--------------------------------------------------------------------------
                        */
                        $level = $invoice->getReminderLevel();

                        $levelName = match ($level) {
                            0 => 'initial',
                            1 => 'friendly',
                            2 => 'warning',
                            default => 'final_notice',
                        };

                        /*
                        |--------------------------------------------------------------------------
                        | SEND NOTIFICATION
                        |--------------------------------------------------------------------------
                        */
                        $client->notify(
                            new InvoiceReminderNotification($invoice, $levelName)
                        );

                        /*
                        |--------------------------------------------------------------------------
                        | TRACKING
                        |--------------------------------------------------------------------------
                        */
                        $invoice->markReminderSent();

                        Log::info('Invoice reminder sent', [
                            'invoice_id' => $invoice->id,
                            'company_id' => $invoice->company_id,
                            'level' => $levelName,
                        ]);

                    } catch (\Throwable $e) {

                        Log::error('Invoice reminder failed', [
                            'invoice_id' => $invoice->id,
                            'error' => $e->getMessage(),
                        ]);

                        throw $e;

                    } finally {
                        optional($lock)->release();
                    }
                }
            });
    }
}