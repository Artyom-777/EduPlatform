<?php

namespace CustomWooCommerce\Checkout;

use CustomWooCommerce\Cart\Cart;
use CustomWooCommerce\Cart\CartItemPresenter;
use CustomWooCommerce\Orders\OrderManager;
use CustomWooCommerce\Orders\OrderItemManager;

defined('ABSPATH') || exit;

class CheckoutController
{
    private Cart $cart;
    private CartItemPresenter $presenter;
    private CheckoutData $checkout_data;
    private OrderManager $order_manager;
    private OrderItemManager $order_item_manager;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
        $this->presenter = new CartItemPresenter();
        $this->checkout_data = new CheckoutData();
        $this->order_manager = new OrderManager();
        $this->order_item_manager = new OrderItemManager();
    }

    /**
     * Create an order from checkout form data.
     */
    public function create_order(): void
    {
        check_ajax_referer('cwc_create_payment_intent', 'nonce');

        try {
            $validated_data = $this->checkout_data->validate($_POST);

            if (is_wp_error($validated_data)) {
                wp_send_json_error([
                    'message' => $validated_data->get_error_message(),
                ], 400);
            }

            $cart_items = $this->cart->get_items();

            if (empty($cart_items)) {
                wp_send_json_error([
                    'message' => __('Your cart is empty.', 'custom-woocommerce'),
                ], 400);
            }

            $prepared_items = $this->presenter->prepare_items($cart_items);

            if (count($prepared_items) !== count($cart_items)) {
                wp_send_json_error([
                    'message' => __('Some cart items are no longer available.', 'custom-woocommerce'),
                ], 400);
            }

            $totals = $this->presenter->calculate_totals($prepared_items);

            $regular_subtotal = 0.0;

            foreach ($prepared_items as $item) {
                $regular_subtotal +=
                    (float) $item['regular_price'] * (int) $item['quantity'];
            }

            $discount_total = max(
                0,
                $regular_subtotal - (float) $totals['total']
            );

            global $wpdb;

            // Keep order, items and customer metadata together.
            $wpdb->query('START TRANSACTION');

            $order_id = $this->order_manager->create_order([
                'customer_email'       => $validated_data['billing']['email'],
                'payment_method'       => 'stripe',
                'currency'             => 'USD',
                'subtotal'             => $regular_subtotal,
                'discount_total'       => $discount_total,
                'total_after_discount' => $totals['total'],
                'order_total'          => $totals['total'],
                'session_key' => $this->cart->get_session_key(),
            ]);

            if (is_wp_error($order_id)) {
                $wpdb->query('ROLLBACK');

                wp_send_json_error([
                    'message' => $order_id->get_error_message(),
                ], 500);
            }

            $items_saved = $this->order_item_manager->create_order_items(
                $order_id,
                $prepared_items
            );

            if (is_wp_error($items_saved)) {
                $wpdb->query('ROLLBACK');

                wp_send_json_error([
                    'message' => $items_saved->get_error_message(),
                ], 500);
            }

            // Generate a cryptographically secure checkout token.
            $checkout_token = bin2hex(random_bytes(32));

            // Store only the token hash in the database.
            $checkout_token_hash = hash('sha256', $checkout_token);

            $meta_data = [];

            $meta_data['checkout_token_hash'] = $checkout_token_hash;

            foreach ($validated_data['billing'] as $field => $value) {
                $meta_data['billing_' . $field] = $value;
            }

            foreach ($validated_data['shipping'] as $field => $value) {
                $meta_data['shipping_' . $field] = $value;
            }

            $meta_saved = $this->order_manager->save_order_meta(
                $order_id,
                $meta_data
            );

            if (!$meta_saved) {
                $wpdb->query('ROLLBACK');

                wp_send_json_error([
                    'message' => __('Unable to save customer address details.', 'custom-woocommerce'),
                ], 500);
            }

            $wpdb->query('COMMIT');

            wp_send_json_success([
                'orderId'       => $order_id,
                'checkoutToken' => $checkout_token,
                'message'       => __('Order created successfully.', 'custom-woocommerce'),
            ]);

        } catch (\Throwable $exception) {
            global $wpdb;

            $wpdb->query('ROLLBACK');

            error_log(
                'CWC Checkout error: ' . $exception->getMessage()
            );

            wp_send_json_error([
                'message' => __('An unexpected checkout error occurred.', 'custom-woocommerce'),
            ], 500);
        }
    }

    /**
     * Check order payment status securely.
     */
    public function check_order_status(): void
    {
        check_ajax_referer('cwc_create_payment_intent', 'nonce');

        $order_id = isset($_POST['order_id'])
            ? absint(wp_unslash($_POST['order_id']))
            : 0;

        $checkout_token = isset($_POST['checkout_token'])
            ? sanitize_text_field(wp_unslash($_POST['checkout_token']))
            : '';

        if (
            $order_id <= 0 ||
            !preg_match('/^[a-f0-9]{64}$/', $checkout_token)
        ) {
            wp_send_json_error([
                'message' => __('Invalid order information.', 'custom-woocommerce'),
            ], 400);
        }

        $order = $this->order_manager->get_order($order_id);

        if (!$order) {
            wp_send_json_error([
                'message' => __('Order not found.', 'custom-woocommerce'),
            ], 404);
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
                'message' => __('You are not authorized to view this order.', 'custom-woocommerce'),
            ], 403);
        }

        wp_send_json_success([
            'paymentStatus' => sanitize_key($order['payment_status']),
        ]);
    }

}
