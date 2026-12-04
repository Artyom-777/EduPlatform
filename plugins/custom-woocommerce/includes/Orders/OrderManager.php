<?php

namespace CustomWooCommerce\Orders;

defined('ABSPATH') || exit;

class OrderManager
{
    /**
     * Create a new order.
     *
     * @param array $order_data
     * @return int|\WP_Error
     */
    public function create_order(array $order_data)
    {
        global $wpdb;

        $orders_table = $wpdb->prefix . 'cwc_orders';

        $required_fields = [
            'customer_email',
            'payment_method',
            'currency',
            'subtotal',
            'discount_total',
            'total_after_discount',
            'order_total',
            'session_key',
        ];

        foreach ($required_fields as $field) {
            if (!array_key_exists($field, $order_data)) {
                return new \WP_Error(
                    'cwc_missing_order_field',
                    sprintf('Missing required order field: %s', $field)
                );
            }
        }

        if (!is_email($order_data['customer_email'])) {
            return new \WP_Error(
                'cwc_invalid_customer_email',
                __('Invalid customer email.', 'custom-woocommerce')
            );
        }

        $order_number = $this->generate_order_number();

        $inserted = $wpdb->insert(
            $orders_table,
            [
                'order_number'        => $order_number,
                'user_id'             => get_current_user_id() ?: null,
                'customer_email'      => sanitize_email($order_data['customer_email']),
                'payment_method'      => sanitize_key($order_data['payment_method']),
                'payment_status'      => 'pending',
                'currency'            => strtoupper(sanitize_text_field($order_data['currency'])),
                'subtotal'            => $this->format_decimal($order_data['subtotal']),
                'discount_total'      => $this->format_decimal($order_data['discount_total']),
                'total_after_discount' => $this->format_decimal($order_data['total_after_discount']),
                'order_total'         => $this->format_decimal($order_data['order_total']),
                'created_at'          => current_time('mysql'),
                'session_key' => sanitize_text_field($order_data['session_key']),
            ],
            [
                '%s', '%d', '%s', '%s', '%s',
                '%s', '%f', '%f', '%f', '%f', '%s', '%s',
            ]
        );

        if ($inserted === false) {
            return new \WP_Error(
                'cwc_order_creation_failed',
                __('Unable to create order.', 'custom-woocommerce')
            );
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Save order metadata.
     *
     * @param int $order_id
     * @param array $meta_data
     * @return bool
     */
    public function save_order_meta(int $order_id, array $meta_data): bool
    {
        global $wpdb;

        if ($order_id <= 0) {
            return false;
        }

        $orders_table = $wpdb->prefix . 'cwc_orders';
        $meta_table   = $wpdb->prefix . 'cwc_orders_meta';

        $order_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT order_id FROM {$orders_table} WHERE order_id = %d",
                $order_id
            )
        );

        if (!$order_exists) {
            return false;
        }

        foreach ($meta_data as $meta_key => $meta_value) {
            $meta_key = sanitize_key($meta_key);

            if (is_array($meta_value) || is_object($meta_value)) {
                $meta_value = maybe_serialize($meta_value);
            } else {
                $meta_value = sanitize_text_field((string) $meta_value);
            }

            $inserted = $wpdb->insert(
                $meta_table,
                [
                    'order_id'   => $order_id,
                    'meta_key'   => $meta_key,
                    'meta_value' => $meta_value,
                ],
                ['%d', '%s', '%s']
            );

            if ($inserted === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate a unique order number.
     *
     * @return string
     */
    private function generate_order_number(): string
    {
        global $wpdb;

        $orders_table = $wpdb->prefix . 'cwc_orders';

        do {
            $order_number = 'CWC-' . strtoupper(wp_generate_password(10, false, false));

            $exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT order_id FROM {$orders_table} WHERE order_number = %s",
                    $order_number
                )
            );
        } while ($exists);

        return $order_number;
    }

    /**
     * Format monetary values without WooCommerce dependency.
     */
    private function format_decimal($value): string
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Invalid monetary value.');
        }

        return number_format((float) $value, 6, '.', '');
    }


    /**
     * Retrieve an order by ID.
     *
     * @param int $order_id
     * @return array|null
     */
    public function get_order(int $order_id): ?array
    {
        global $wpdb;

        if ($order_id <= 0) {
            return null;
        }

        $table = $wpdb->prefix . 'cwc_orders';

        $order = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE order_id = %d LIMIT 1",
                $order_id
            ),
            ARRAY_A
        );

        return $order ?: null;
    }

    /**
     * Attach Stripe PaymentIntent to an order.
     *
     * @param int    $order_id
     * @param string $payment_intent_id
     * @return bool
     */
    public function set_payment_intent(
        int $order_id,
        string $payment_intent_id
    ): bool {
        global $wpdb;

        if (
            $order_id <= 0 ||
            !preg_match('/^pi_[a-zA-Z0-9]+$/', $payment_intent_id)
        ) {
            return false;
        }

        $table = $wpdb->prefix . 'cwc_orders';

        $updated = $wpdb->update(
            $table,
            [
                'stripe_payment_intent_id' => $payment_intent_id,
            ],
            [
                'order_id' => $order_id,
                'payment_status' => 'pending',
                'stripe_payment_intent_id' => null,
            ],
            [
                '%s',
            ],
            [
                '%d',
                '%s',
                '%s',
            ]
        );

        return $updated === 1;
    }



    /**
     * Update order payment status.
     *
     * @param int    $order_id
     * @param string $status
     * @return bool
     */
    public function update_payment_status(
        int $order_id,
        string $status
    ): bool {
        global $wpdb;

        $allowed_statuses = [
            'pending',
            'paid',
            'failed',
            'canceled',
            'processing',
        ];

        if (
            $order_id <= 0 ||
            !in_array($status, $allowed_statuses, true)
        ) {
            return false;
        }

        $table = $wpdb->prefix . 'cwc_orders';

        $order = $this->get_order($order_id);

        if (!$order) {
            return false;
        }

        // Do not downgrade an already paid order.
        if ($order['payment_status'] === 'paid') {
            return $status === 'paid';
        }

        $update_data = [
            'payment_status' => $status,
        ];

        $formats = ['%s'];

        if ($status === 'paid') {
            $update_data['paid_at'] = current_time('mysql', true);
            $formats[] = '%s';
        }

        $updated = $wpdb->update(
            $table,
            $update_data,
            [
                'order_id' => $order_id,
                'payment_status' => $order['payment_status'],
            ],
            $formats,
            ['%d', '%s']
        );

        return $updated === 1;
    }


    /**
     * Retrieve an order by Stripe PaymentIntent ID.
     *
     * @param string $payment_intent_id
     * @return array|null
     */
    public function get_order_by_payment_intent(
        string $payment_intent_id
    ): ?array {
        global $wpdb;

        if (
            !preg_match('/^pi_[a-zA-Z0-9]+$/', $payment_intent_id)
        ) {
            return null;
        }

        $table = $wpdb->prefix . 'cwc_orders';

        $order = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table}
                WHERE stripe_payment_intent_id = %s
                LIMIT 1",
                $payment_intent_id
            ),
            ARRAY_A
        );

        return $order ?: null;
    }


    /**
     * Retrieve a single order metadata value.
     *
     * @param int    $order_id
     * @param string $meta_key
     * @return string|null
     */
    public function get_order_meta(
        int $order_id,
        string $meta_key
    ): ?string {
        global $wpdb;

        if ($order_id <= 0 || $meta_key === '') {
            return null;
        }

        $table = $wpdb->prefix . 'cwc_orders_meta';

        $value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT meta_value
                FROM {$table}
                WHERE order_id = %d
                AND meta_key = %s
                LIMIT 1",
                $order_id,
                $meta_key
            )
        );

        return $value !== null ? (string) $value : null;
    }

    /**
     * Mark an order as paid only once.
     *
     * @param int $order_id
     * @return bool
     */
    public function mark_paid_once(int $order_id): bool
    {
        global $wpdb;

        if ($order_id <= 0) {
            return false;
        }

        $table = $wpdb->prefix . 'cwc_orders';

        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table}
                SET payment_status = %s,
                    paid_at = %s
                WHERE order_id = %d
                AND payment_status = %s",
                'paid',
                current_time('mysql', true),
                $order_id,
                'pending'
            )
        );

        return $updated === 1;
    }

    /**
     * Retrieve all orders.
     *
     * @return array
     */
    /**
     * Retrieve paginated orders.
     *
     * @param int $per_page
     * @param int $page
     * @return array
     */
    public function get_orders(int $per_page = 20, int $page = 1): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cwc_orders';

        $per_page = max(1, min(100, $per_page));
        $page = max(1, $page);

        $offset = ($page - 1) * $per_page;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                FROM {$table}
                ORDER BY created_at DESC, order_id DESC
                LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ),
            ARRAY_A
        ) ?: [];
    }


    /**
     * Get total number of orders.
     *
     * @return int
     */
    public function get_orders_count(): int
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cwc_orders';

        return (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table}"
        );
    }


}
