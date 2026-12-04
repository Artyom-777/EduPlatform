<?php

namespace CustomWooCommerce\Payment;

use CustomWooCommerce\Orders\OrderManager;
use CustomWooCommerce\Orders\OrderTransactionManager;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use CustomWooCommerce\Cart\SessionManager;
use CustomWooCommerce\Orders\OrderItemManager;

defined('ABSPATH') || exit;

class StripeWebhookController
{
    private OrderManager $order_manager;
    private OrderTransactionManager $transaction_manager;
    private OrderItemManager $order_item_manager;

    public function __construct()
    {
        $this->order_manager = new OrderManager();
        $this->transaction_manager = new OrderTransactionManager();
        $this->order_item_manager = new OrderItemManager();
    }

    /**
     * Register Stripe webhook REST endpoint.
     */
    public function register_route(): void
    {
        register_rest_route(
            'cwc/v1',
            '/stripe-webhook',
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'handle_webhook'],
                'permission_callback' => '__return_true',
            ]
        );
    }

    /**
     * Verify and process Stripe webhook events.
     */
    public function handle_webhook(\WP_REST_Request $request)
    {
        $webhook_secret = defined('CWC_STRIPE_WEBHOOK_SECRET')
            ? CWC_STRIPE_WEBHOOK_SECRET
            : '';

        if ($webhook_secret === '') {
            return new \WP_REST_Response(
                ['message' => 'Webhook configuration is missing.'],
                500
            );
        }

        $payload = $request->get_body();
        $signature = $request->get_header('stripe-signature');

        if ($payload === '' || $signature === '') {
            return new \WP_REST_Response(
                ['message' => 'Missing webhook payload or signature.'],
                400
            );
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $webhook_secret
            );
        } catch (\UnexpectedValueException $exception) {
            return new \WP_REST_Response(
                ['message' => 'Invalid webhook payload.'],
                400
            );
        } catch (SignatureVerificationException $exception) {
            return new \WP_REST_Response(
                ['message' => 'Invalid webhook signature.'],
                400
            );
        } catch (\Throwable $exception) {
            error_log('CWC Webhook verification error: ' . $exception->getMessage());

            return new \WP_REST_Response(
                ['message' => 'Webhook verification failed.'],
                400
            );
        }

        $supported_events = [
            'payment_intent.succeeded',
            'payment_intent.payment_failed',
            'payment_intent.canceled',
        ];

        if (!in_array($event->type, $supported_events, true)) {
            return new \WP_REST_Response(
                ['received' => true, 'ignored' => true],
                200
            );
        }

        $intent = $event->data->object;

        $payment_intent_id = (string) ($intent->id ?? '');

        if ($payment_intent_id === '') {
            return new \WP_REST_Response(
                ['message' => 'PaymentIntent ID is missing.'],
                400
            );
        }

        $order = $this->order_manager->get_order_by_payment_intent(
            $payment_intent_id
        );

        if (!$order) {
            return new \WP_REST_Response(
                ['message' => 'Order not found.'],
                404
            );
        }

        $transaction = $this->transaction_manager->get_by_gateway_id(
            $payment_intent_id
        );

        if (
            !$transaction ||
            (int) $transaction['order_id'] !== (int) $order['order_id']
        ) {
            return new \WP_REST_Response(
                ['message' => 'Payment transaction does not match order.'],
                400
            );
        }

        // Verify amount and currency against the stored order.
        $expected_amount = (int) round(
            (float) $order['order_total'] * 100
        );

        $intent_amount = (int) ($intent->amount ?? 0);

        $expected_currency = strtolower((string) $order['currency']);
        $received_currency = strtolower((string) ($intent->currency ?? ''));
        
        if (
            $intent_amount !== $expected_amount ||
            $received_currency !== $expected_currency
        ) {
            error_log(
                'CWC Webhook amount/currency mismatch for order ' .
                (int) $order['order_id']
            );
        
            return new \WP_REST_Response(
                ['message' => 'Payment amount or currency mismatch.'],
                400
            );
        }
        
        // For successful payments, also verify the amount actually received.
        if ($event->type === 'payment_intent.succeeded') {
            $received_amount = (int) ($intent->amount_received ?? 0);
        
            if ($received_amount !== $expected_amount) {
                return new \WP_REST_Response(
                    ['message' => 'Received payment amount mismatch.'],
                    400
                );
            }
        }

        $transaction_status = null;
        $order_status = null;

        if ($event->type === 'payment_intent.succeeded') {
            $transaction_status = 'succeeded';
            $order_status = 'paid';
        } elseif ($event->type === 'payment_intent.payment_failed') {
            $transaction_status = 'failed';
            $order_status = 'failed';
        } elseif ($event->type === 'payment_intent.canceled') {
            $transaction_status = 'canceled';
            $order_status = 'canceled';
        }

        

        global $wpdb;

        $wpdb->query('START TRANSACTION');
        
        $updated = $this->transaction_manager->update_status(
            (int) $transaction['transaction_id'],
            $transaction_status,
            [
                'event_id' => $event->id,
                'event_type' => $event->type,
                'payment_intent_id' => $payment_intent_id,
            ]
        );

        if (!$updated) {
            $wpdb->query('ROLLBACK');
        
            return new \WP_REST_Response(
                ['message' => 'Unable to update payment transaction.'],
                500
            );
        }

        $order_id = (int) $order['order_id'];

        if ($event->type === 'payment_intent.succeeded') {
            // Mark the order as paid only once.
            $order_updated = $this->order_manager->mark_paid_once($order_id);
        
            if ($order_updated) {
                // Reduce stock only on the first successful payment.
                $stock_reduced = $this->order_item_manager->reduce_order_stock(
                    $order_id
                );
        
                if (!$stock_reduced) {
                    $wpdb->query('ROLLBACK');
        
                    error_log(
                        'CWC Webhook: Unable to reduce stock for order ' . $order_id
                    );
        
                    return new \WP_REST_Response(
                        ['message' => 'Unable to reduce order stock.'],
                        500
                    );
                }
            } else {
                // Repeated success event: verify that the order is already paid.
                $latest_order = $this->order_manager->get_order($order_id);
        
                if (($latest_order['payment_status'] ?? '') !== 'paid') {
                    $wpdb->query('ROLLBACK');
        
                    return new \WP_REST_Response(
                        ['message' => 'Unable to update order payment status.'],
                        500
                    );
                }
            }
        
            // Commit payment and stock changes before clearing the cart.
            $wpdb->query('COMMIT');
        
            // Clear the cart only after successful payment.
            $session_key = (string) ($order['session_key'] ?? '');
        
            if ($session_key !== '') {
                $cleared = SessionManager::clear_cart_by_session_key($session_key);
        
                if (!$cleared) {
                    error_log(
                        'CWC Webhook: Unable to clear cart for order ' . $order_id
                    );
                }
            }
        
            $user_id = (int) ($order['user_id'] ?? 0);
        
            if ($user_id > 0) {
                update_user_meta(
                    $user_id,
                    '_cwc_clear_cart_after_payment',
                    1
                );
            }
        } else {
            $order_updated = $this->order_manager->update_payment_status(
                $order_id,
                $order_status
            );
        
            if (!$order_updated) {
                $latest_order = $this->order_manager->get_order($order_id);
        
                if (($latest_order['payment_status'] ?? '') !== $order_status) {
                    $wpdb->query('ROLLBACK');
        
                    return new \WP_REST_Response(
                        ['message' => 'Unable to update order payment status.'],
                        500
                    );
                }
            }
        
            $wpdb->query('COMMIT');
        }
        
        return new \WP_REST_Response(
            ['received' => true],
            200
        );
    }
}