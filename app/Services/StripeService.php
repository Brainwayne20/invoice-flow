<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeService
{
    protected string $currency;

    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $this->currency = config('services.stripe.currency', 'usd');
    }

    /**
     * Create Stripe PaymentIntent (InvoiceFlow Safe Version)
     */
    public function createPaymentIntent(
        float $amount,
        int $invoiceId,
        array $extraMetadata = [],
        ?string $currency = null
    ): PaymentIntent {

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be greater than 0');
        }

        $currency = $currency ?? $this->currency;

        return PaymentIntent::create([
            'amount' => (int) round($amount * 100),
            'currency' => $currency,

            'automatic_payment_methods' => [
                'enabled' => true,
            ],

            // 🔥 CRITICAL: webhook dependency
            'metadata' => array_merge([
                'invoice_id' => $invoiceId,
                'app' => 'InvoiceFlow',
            ], $extraMetadata),
        ]);
    }
}