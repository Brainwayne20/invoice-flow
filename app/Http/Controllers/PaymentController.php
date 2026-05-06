<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StripeService;

class PaymentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | MANUAL PAYMENT
    |--------------------------------------------------------------------------
    */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount'     => 'required|numeric|min:0.01',
            'method'     => 'nullable|string|max:50',
            'reference'  => 'nullable|string|max:255',
            'notes'      => 'nullable|string',
        ]);

        Tenant::abortIfMissing();

        $invoice = Invoice::with('payments')
            ->where('company_id', Tenant::id())
            ->findOrFail($validated['invoice_id']);

        $this->authorize('update', $invoice);

        if ($validated['amount'] > $invoice->balance()) {
            return back()->withErrors([
                'amount' => 'Payment exceeds remaining balance.'
            ]);
        }

        DB::transaction(function () use ($validated, $invoice) {

            $payment = $invoice->payments()->create([
                'company_id'     => Tenant::id(),
                'amount'         => $validated['amount'],
                'payment_method' => $validated['method'] ?? 'manual',
                'reference'      => $validated['reference'] ?? null,
                'notes'          => $validated['notes'] ?? null,
                'paid_at'        => now(),
            ]);

            $invoice->refreshTotals();
            $invoice->syncStatus();

            // Real-time event
            event(new \App\Events\InvoicePaid($invoice));
        });

        return back()->with('success', 'Payment recorded successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | STRIPE PAYMENT INTENT
    |--------------------------------------------------------------------------
    */
    public function stripeIntent(Request $request, StripeService $stripe)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
        ]);

        Tenant::abortIfMissing();

        $invoice = Invoice::where('company_id', Tenant::id())
            ->findOrFail($validated['invoice_id']);

        if ($invoice->status === 'draft') {
            abort(403, 'Invoice not ready for payment.');
        }

        $balance = $invoice->balance();

        if (!$balance || $balance <= 0) {
            return response()->json([
                'error' => 'Invoice already paid.'
            ], 422);
        }

        $intent = $stripe->createPaymentIntent(
            $balance,
            $invoice->id
        );

        return response()->json([
            'client_secret' => $intent->client_secret,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LIST PAYMENTS
    |--------------------------------------------------------------------------
    */
    public function index($invoiceId)
    {
        Tenant::abortIfMissing();

        $invoice = Invoice::with('payments')
            ->where('company_id', Tenant::id())
            ->findOrFail($invoiceId);

        $this->authorize('view', $invoice);

        return response()->json([
            'data' => $invoice->payments
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE PAYMENT
    |--------------------------------------------------------------------------
    */
    public function destroy($id)
    {
        Tenant::abortIfMissing();

        $payment = Payment::where('company_id', Tenant::id())
            ->findOrFail($id);

        $invoice = Invoice::where('company_id', Tenant::id())
            ->findOrFail($payment->invoice_id);

        $this->authorize('update', $invoice);

        DB::transaction(function () use ($payment, $invoice) {

            $payment->delete();

            $invoice->refreshTotals();
            $invoice->syncStatus();
        });

        return back()->with('success', 'Payment deleted successfully.');
    }
}