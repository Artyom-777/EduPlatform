<?php

namespace CustomWooCommerce\Payment;

use Stripe\StripeClient;
use Stripe\PaymentIntent;

defined('ABSPATH') || exit;

class StripeService
{
    private StripeClient $client;

    /**
     * Initialize Stripe client.
     */
    public function __construct(string $secret_key)
    {
        if (empty($secret_key)) {
            throw new \InvalidArgumentException(
                'Stripe secret key is required.'
            );
        }

        $this->client = new StripeClient($secret_key);
    }

    /**
     * Create a Stripe PaymentIntent.
     *
     * @param int    $amount   Amount in the smallest currency unit.
     * @param string $currency Currency code, e.g. usd.
     * @param array  $metadata Additional payment metadata.
     */
    public function create_payment_intent(
        int $amount,
        string $currency,
        array $metadata = [],
        string $idempotency_key = ''
    ): PaymentIntent {
        if ($amount <= 0) {
            throw new \InvalidArgumentException(
                'Payment amount must be greater than zero.'
            );
        }

        $currency = strtolower($currency);

        if (!preg_match('/^[a-z]{3}$/', $currency)) {
            throw new \InvalidArgumentException(
                'Invalid currency code.'
            );
        }

        $options = [];

        if ($idempotency_key !== '') {
            $options['idempotency_key'] = $idempotency_key;
        }
        
        return $this->client->paymentIntents->create([
            'amount' => $amount,
            'currency' => $currency,
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
            'metadata' => $metadata,
        ], $options);
    }

    /**
     * Retrieve an existing Stripe PaymentIntent.
     */
    public function retrieve_payment_intent(
        string $payment_intent_id
    ): PaymentIntent {
        if (!preg_match('/^pi_[a-zA-Z0-9]+$/', $payment_intent_id)) {
            throw new \InvalidArgumentException(
                'Invalid PaymentIntent ID.'
            );
        }

        return $this->client->paymentIntents->retrieve(
            $payment_intent_id
        );
    }
}
