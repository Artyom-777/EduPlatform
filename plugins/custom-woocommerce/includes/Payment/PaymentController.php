<?php

namespace CustomWooCommerce\Payment;

use CustomWooCommerce\Cart\Cart;
use CustomWooCommerce\Orders\OrderManager;
use Stripe\Exception\ApiErrorException;
use CustomWooCommerce\Orders\OrderTransactionManager;

defined('ABSPATH') || exit;

class PaymentController
{
    private Cart $cart;
    private OrderManager $order_manager;
    private OrderTransactionManager $transaction_manager;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
        $this->order_manager = new OrderManager();
        $this->transaction_manager = new OrderTransactionManager();
    }

    /**
     * Create Stripe PaymentIntent for an existing order.
     */
    public function create_payment_intent(): void
    {
        check_ajax_referer(
            'cwc_create_payment_intent',
            'nonce'
        );

        try {
            $order_id = isset($_POST['order_id'])
                ? absint($_POST['order_id'])
                : 0;

            if ($order_id <= 0) {
                wp_send_json_error([
                    'message' => 'Invalid order ID.',
                ], 400);
            }

            // Retrieve order from database.
            $order = $this->order_manager->get_order($order_id);

            $checkout_token = isset($_POST['checkout_token'])
            ? strtolower(sanitize_text_field(wp_unslash($_POST['checkout_token'])))
            : '';

        if (!preg_match('/^[a-f0-9]{64}$/', $checkout_token)) {
            wp_send_json_error([
                'message' => 'Invalid checkout authorization.',
            ], 403);
        }

        $stored_token_hash = $this->order_manager->get_order_meta(
            $order_id,
            'checkout_token_hash'
        );

        $provided_token_hash = hash('sha256', $checkout_token);

        if (
            !$stored_token_hash ||
            !hash_equals($stored_token_hash, $provided_token_hash)
        ) {
            wp_send_json_error([
                'message' => 'Invalid checkout authorization.',
            ], 403);
        }

            if (!$order) {
                wp_send_json_error([
                    'message' => 'Order not found.',
                ], 404);
            }

            // Only pending orders without an existing PaymentIntent.
            if ($order['payment_status'] !== 'pending') {
                wp_send_json_error([
                    'message' => 'Order is not available for payment.',
                ], 400);
            }

            // Calculate payment amount from stored order total.
            $amount = (int) round(
                (float) $order['order_total'] * 100
            );

            if ($amount <= 0) {
                wp_send_json_error([
                    'message' => 'Invalid order payment amount.',
                ], 400);
            }

            $currency = strtolower($order['currency']);

            $secret_key = defined('CWC_STRIPE_SECRET_KEY')
                ? CWC_STRIPE_SECRET_KEY
                : '';

            if ($secret_key === '') {
                wp_send_json_error([
                    'message' => 'Payment configuration is missing.',
                ], 500);
            }

            $stripe = new StripeService($secret_key);

            $existing_payment_intent_id =
            $order['stripe_payment_intent_id'] ?? '';

        if (!empty($existing_payment_intent_id)) {
            $payment_intent = $stripe->retrieve_payment_intent(
                $existing_payment_intent_id
            );

            if (
                (string) ($payment_intent->metadata->order_id ?? '') !==
                (string) $order_id
            ) {
                wp_send_json_error([
                    'message' => 'Payment verification failed.',
                ], 403);
            }

            if (
                !in_array(
                    $payment_intent->status,
                    [
                        'requires_payment_method',
                        'requires_confirmation',
                        'requires_action',
                    ],
                    true
                )
            ) {
                wp_send_json_error([
                    'message' => 'This payment is already being processed or completed.',
                ], 409);
            }

            $transaction_id = $this->transaction_manager->create_transaction([
                'order_id' => $order_id,
                'payment_method' => 'stripe',
                'transaction_type' => 'payment',
                'transaction_status' => 'pending',
                'transaction_amount' => $amount / 100,
                'currency' => strtoupper($currency),
                'gateway_transaction_id' => $payment_intent->id,
                'gateway_response' => [
                    'payment_intent_id' => $payment_intent->id,
                    'status' => $payment_intent->status,
                ],
            ]);
            
            if (is_wp_error($transaction_id)) {
                wp_send_json_error([
                    'message' => 'Could not initialize payment transaction.',
                ], 500);
            }

            wp_send_json_success([
                'clientSecret' => $payment_intent->client_secret,
                'orderId' => $order_id,
            ]);
        }

            // Create PaymentIntent linked to this order.
            $payment_intent = $stripe->create_payment_intent(
                $amount,
                $currency,
                [
                    'order_id' => (string) $order_id,
                    'order_number' => (string) $order['order_number'],
                ],
                'cwc_order_' . $order_id
            );

            // Save Stripe PaymentIntent ID to the order.
            $saved = $this->order_manager->set_payment_intent(
                $order_id,
                $payment_intent->id
            );

            $transaction_id = $this->transaction_manager->create_transaction([
                'order_id'               => $order_id,
                'payment_method'         => 'stripe',
                'transaction_type'       => 'payment',
                'transaction_status'     => 'pending',
                'transaction_amount'     => $amount / 100,
                'currency'               => strtoupper($currency),
                'gateway_transaction_id' => $payment_intent->id,
                'gateway_response'       => [
                    'payment_intent_id' => $payment_intent->id,
                    'status'            => $payment_intent->status,
                ],
            ]);
            
            if (is_wp_error($transaction_id)) {
                error_log(
                    'CWC transaction creation failed: ' .
                    $transaction_id->get_error_message()
                );
            
                wp_send_json_error([
                    'message' => 'Unable to register payment transaction.',
                ], 500);
            }

            if (!$saved) {
                error_log(
                    'CWC: Could not attach PaymentIntent to order ' . $order_id
                );

                wp_send_json_error([
                    'message' => 'Unable to link payment to order.',
                ], 500);
            }

            wp_send_json_success([
                'clientSecret' => $payment_intent->client_secret,
                'orderId' => $order_id,
            ]);

        } catch (ApiErrorException $exception) {
            error_log(
                'CWC Stripe API error: ' . $exception->getMessage()
            );

            wp_send_json_error([
                'message' => 'Unable to initialize payment.',
            ], 500);

        } catch (\Throwable $exception) {
            error_log(
                'CWC Payment error: ' . $exception->getMessage()
            );

            wp_send_json_error([
                'message' => 'An unexpected payment error occurred.',
            ], 500);
        }
    }
}
