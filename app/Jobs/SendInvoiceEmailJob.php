<?php

namespace App\Jobs;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendInvoiceEmailJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Invoice $invoice;

    /**
     * Prevent duplicate job dispatching
     */
    public int $uniqueFor = 300;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    /**
     * Unique job key
     */
    public function uniqueId(): string
    {
        return (string) $this->invoice->id;
    }

    public function handle(): void
    {
        /*
        |--------------------------------------------------------------------------
        | REFRESH STATE
        |--------------------------------------------------------------------------
        */
        $invoice = Invoice::with('client')->find($this->invoice->id);

        if (! $invoice) {
            Log::warning("Invoice not found for email job: {$this->invoice->id}");
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | SAFETY CHECKS
        |--------------------------------------------------------------------------
        */
        $client = $invoice->client;

        if (! $client?->email) {
            Log::warning('Invoice email skipped (missing client email)', [
                'invoice_id' => $invoice->id,
            ]);
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | IDEMPOTENCY CHECK (DB SOURCE OF TRUTH)
        |--------------------------------------------------------------------------
        */
        if ($invoice->sent_at) {
            Log::info('Invoice already sent (skipped)', [
                'invoice_id' => $invoice->id,
            ]);
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | DISTRIBUTED LOCK (MULTI-WORKER SAFETY)
        |--------------------------------------------------------------------------
        */
        $lock = Cache::lock("invoice-send:{$invoice->id}", 120);

        if (! $lock->get()) {
            Log::warning("Invoice send locked (duplicate prevented): {$invoice->id}");
            return;
        }

        try {

            /*
            |--------------------------------------------------------------------------
            | SEND EMAIL
            |--------------------------------------------------------------------------
            */
            Mail::to($client->email)
                ->send(new InvoiceMail($invoice));

            /*
            |--------------------------------------------------------------------------
            | MARK AS SENT
            |--------------------------------------------------------------------------
            */
            $invoice->markAsSent();

            Log::info('Invoice email sent successfully', [
                'invoice_id' => $invoice->id,
                'client_id' => $client->id,
            ]);

        } catch (\Throwable $e) {

            Log::error('Invoice email failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            // optional: rethrow for queue retry
            throw $e;

        } finally {
            optional($lock)->release();
        }
    }
}