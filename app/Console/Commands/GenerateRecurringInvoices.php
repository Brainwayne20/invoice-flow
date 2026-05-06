<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;

#[Signature('app:generate-recurring-invoices')]
#[Description('Generate recurring invoices safely for SaaS tenants')]
class GenerateRecurringInvoices extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Running recurring invoice generator...');

        $invoices = Invoice::where('is_recurring', true)
            ->whereNotNull('next_run_at')
            ->whereDate('next_run_at', '<=', now())
            ->get();

        foreach ($invoices as $invoice) {

            // ⛔ Stop if recurrence expired
            if ($invoice->recurring_end_at && now()->gt($invoice->recurring_end_at)) {
                continue;
            }

            // 🛡 Extra tenant safety (defensive layer)
            if (!$invoice->company_id) {
                continue;
            }

            DB::transaction(function () use ($invoice) {

                // 🚨 Prevent duplicate generation for same cycle
                $alreadyGenerated = Invoice::where('source_invoice_id', $invoice->id)
                    ->whereDate('issue_date', now()->toDateString())
                    ->exists();

                if ($alreadyGenerated) {
                    return;
                }

                // 🧾 Clone invoice (WITHOUT relations)
                $newInvoice = $invoice->replicate([
                    'invoice_number',
                    'status',
                    'next_run_at',
                ]);

                $newInvoice->status = 'draft';
                $newInvoice->issue_date = now();
                $newInvoice->due_date = now()->addDays(7);
                $newInvoice->source_invoice_id = $invoice->id;

                $newInvoice->save();

                // 📦 Clone items
                foreach ($invoice->items as $item) {
                    $newInvoice->items()->create([
                        'description' => $item->description,
                        'qty' => $item->qty,
                        'price' => $item->price,
                    ]);
                }

                // 🔁 Recalculate totals
                $newInvoice->refreshTotals();

                // 📅 Update scheduling
                $invoice->next_run_at = $invoice->getNextRunDate();
                $invoice->save();
            });
        }

        $this->info('Recurring invoices generated successfully.');

        return Command::SUCCESS;
    }
}