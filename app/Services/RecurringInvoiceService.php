<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecurringInvoiceService
{
    public function process(): void
    {
        /*
        |--------------------------------------------------------------------------
        | FETCH ONLY DUE RECURRING INVOICES (TENANT SAFE)
        |--------------------------------------------------------------------------
        */
        $invoices = Invoice::where('is_recurring', true)
            ->whereNotNull('company_id')
            ->whereDate('next_run_at', '<=', now())
            ->with(['items'])
            ->get();

        foreach ($invoices as $invoice) {

            /*
            |--------------------------------------------------------------------------
            | SAFETY CHECKS
            |--------------------------------------------------------------------------
            */
            if (!$invoice->company_id) {
                continue;
            }

            try {

                DB::transaction(function () use ($invoice) {

                    /*
                    |--------------------------------------------------------------------------
                    | IDENTITY GUARD (PREVENT DUPLICATE GENERATION)
                    |--------------------------------------------------------------------------
                    */
                    $alreadyGenerated = Invoice::where('parent_invoice_id', $invoice->id)
                        ->whereDate('issue_date', now()->toDateString())
                        ->exists();

                    if ($alreadyGenerated) {
                        return;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | CREATE NEW INVOICE
                    |--------------------------------------------------------------------------
                    */
                    $newInvoice = $invoice->replicate([
                        'status',
                        'next_run_at',
                        'recurring_end_at',
                    ]);

                    $newInvoice->status = 'draft';
                    $newInvoice->issue_date = now();
                    $newInvoice->due_date = now()->addDays(7);
                    $newInvoice->is_recurring = false;
                    $newInvoice->parent_invoice_id = $invoice->id;
                    $newInvoice->save();

                    /*
                    |--------------------------------------------------------------------------
                    | COPY ITEMS
                    |--------------------------------------------------------------------------
                    */
                    foreach ($invoice->items as $item) {
                        $newInvoice->items()->create([
                            'description' => $item->description,
                            'qty'         => $item->qty,
                            'price'       => $item->price,
                        ]);
                    }

                    $newInvoice->refreshTotals();

                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE NEXT RUN DATE
                    |--------------------------------------------------------------------------
                    */
                    $invoice->next_run_at = match ($invoice->recurring_frequency) {
                        'monthly' => Carbon::parse($invoice->next_run_at)->addMonth(),
                        'weekly'  => Carbon::parse($invoice->next_run_at)->addWeek(),
                        default   => null,
                    };

                    $invoice->save();

                    /*
                    |--------------------------------------------------------------------------
                    | AUDIT LOG
                    |--------------------------------------------------------------------------
                    */
                    AuditLog::create([
                        'company_id' => $invoice->company_id,
                        'user_id' => null,
                        'action' => 'recurring_invoice_generated',
                        'model_type' => Invoice::class,
                        'model_id' => $newInvoice->id,
                        'meta' => [
                            'parent_invoice_id' => $invoice->id,
                        ],
                    ]);

                    Log::info('Recurring invoice generated', [
                        'parent_invoice' => $invoice->id,
                        'new_invoice' => $newInvoice->id,
                    ]);
                });

            } catch (\Throwable $e) {

                Log::error('Recurring invoice failed', [
                    'invoice_id' => $invoice->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}