<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\WebhookEvent;

class WebhookController extends Controller
{
    public function stripe(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        /*
        |--------------------------------------------------------------------------
        | SECURITY CHECK
        |--------------------------------------------------------------------------
        */
        if (!$webhookSecret) {
            Log::critical('Stripe webhook secret not configured.');
            return response('Webhook misconfigured', 500);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );
        } catch (\Throwable $e) {
            Log::warning('Stripe webhook verification failed.');
            return response('Invalid webhook', 400);
        }

        /*
        |--------------------------------------------------------------------------
        | REPLAY PROTECTION
        |--------------------------------------------------------------------------
        */
        $storedEvent = WebhookEvent::firstOrCreate(
            ['event_id' => $event->id],
            [
                'type' => $event->type,
                'payload' => $event->toArray(),
                'status' => 'received',
            ]
        );

        if ($storedEvent->isProcessed()) {
            return response('Already processed', 200);
        }

        /*
        |--------------------------------------------------------------------------
        | PROCESS EVENT
        |--------------------------------------------------------------------------
        */
        try {

            switch ($event->type) {

                /*
                |--------------------------------------------------------------------------
                | PAYMENT SUCCESS
                |--------------------------------------------------------------------------
                */
                case 'payment_intent.succeeded':

                    $intent = $event->data->object;
                    $invoiceId = $intent->metadata->invoice_id ?? null;

                    if (!$invoiceId) {
                        $storedEvent->markAsFailed('Missing invoice ID');
                        break;
                    }

                    $invoice = Invoice::where('id', $invoiceId)
                        ->with('payments')
                        ->first();

                    if (!$invoice) {
                        $storedEvent->markAsFailed('Invoice not found');
                        break;
                    }

                    DB::transaction(function () use ($invoice, $intent) {

                        // Hard idempotency (DB-level safe check)
                        $payment = Payment::firstOrCreate(
                            ['reference' => $intent->id],
                            [
                                'company_id'     => $invoice->company_id,
                                'invoice_id'     => $invoice->id,
                                'amount'         => $intent->amount_received / 100,
                                'payment_method' => 'stripe',
                                'notes'          => 'Stripe payment',
                                'paid_at'        => now(),
                            ]
                        );

                        if (!$payment->wasRecentlyCreated) {
                            return;
                        }

                        $invoice->refreshTotals();
                        $invoice->syncStatus();
                    });

                    $storedEvent->markAsProcessed();

                    Log::info("Payment processed for invoice {$invoiceId}");
                    break;

                /*
                |--------------------------------------------------------------------------
                | PAYMENT FAILED
                |--------------------------------------------------------------------------
                */
                case 'payment_intent.payment_failed':

                    Log::warning('Payment failed event received.');
                    $storedEvent->markAsProcessed();
                    break;

                /*
                |--------------------------------------------------------------------------
                | REFUND
                |--------------------------------------------------------------------------
                */
                case 'charge.refunded':

                    $charge = $event->data->object;
                    $paymentReference = $charge->payment_intent ?? null;

                    if (!$paymentReference) {
                        $storedEvent->markAsFailed('Missing payment reference');
                        break;
                    }

                    $payment = Payment::where('reference', $paymentReference)->first();

                    if (!$payment) {
                        $storedEvent->markAsFailed('Payment not found');
                        break;
                    }

                    DB::transaction(function () use ($payment) {

                        $invoice = $payment->invoice;

                        $payment->delete();

                        if ($invoice) {
                            $invoice->refreshTotals();
                            $invoice->syncStatus();
                        }
                    });

                    $storedEvent->markAsProcessed();

                    Log::info("Refund processed: {$paymentReference}");
                    break;

                default:
                    Log::info("Unhandled event: {$event->type}");
                    $storedEvent->markAsProcessed();
            }

        } catch (\Throwable $e) {
            Log::error('Webhook failure: ' . $e->getMessage());

            $storedEvent->markAsFailed($e->getMessage());
        }

        return response('Webhook handled', 200);
    }
}