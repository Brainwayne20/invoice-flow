<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\AuditLog;

#[Signature('app:run-recurring-invoices')]
#[Description('Generate recurring invoices automatically')]
class RunRecurringInvoices extends Command
{
    public function handle()
    {
        $this->info('Running recurring invoice engine...');

        $invoices = Invoice::where('is_recurring', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->get();

        if ($invoices->isEmpty()) {
            $this->info('No recurring invoices due.');
            return;
        }

        foreach ($invoices as $invoice) {

            DB::transaction(function () use ($invoice) {

                // 🔒 prevent duplicate generation
                $existing = Invoice::where('source_invoice_id', $invoice->id)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if ($existing) {
                    return;
                }

                // 🧾 clone invoice
                $newInvoice = $invoice->replicate([
                    'status',
                    'paid_at',
                ]);

                $newInvoice->status = 'draft';
                $newInvoice->issue_date = now();
                $newInvoice->due_date = now()->addDays(7);
                $newInvoice->source_invoice_id = $invoice->id;

                $newInvoice->next_run_at = match ($invoice->recurring_frequency) {
                    'weekly' => now()->addWeek(),
                    'monthly' => now()->addMonth(),
                    'yearly' => now()->addYear(),
                    default => now()->addMonth(),
                };

                $newInvoice->save();

                // clone items
                foreach ($invoice->items as $item) {
                    $newInvoice->items()->create([
                        'description' => $item->description,
                        'qty' => $item->qty,
                        'price' => $item->price,
                    ]);
                }

                $newInvoice->refreshTotals();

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
                        'source_invoice_id' => $invoice->id,
                        'frequency' => $invoice->recurring_frequency,
                    ],
                ]);
            });

            $this->info("Generated invoice from #{$invoice->id}");
        }

        $this->info('Recurring invoice processing complete.');
    }
}