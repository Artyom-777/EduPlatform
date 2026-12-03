<?php

namespace CustomWooCommerce\Orders;

defined('ABSPATH') || exit;

class OrderTransactionManager
{
    /**
     * Create a payment transaction.
     *
     * @return int|\WP_Error
     */
    public function create_transaction(array $data)
    {
        global $wpdb;
    
        $table = $wpdb->prefix . 'cwc_order_transactions';
    
        $required = [
            'order_id',
            'payment_method',
            'transaction_amount',
            'currency',
            'gateway_transaction_id',
        ];
    
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                return new \WP_Error(
                    'cwc_missing_transaction_field',
                    sprintf('Missing transaction field: %s', $field)
                );
            }
        }
    
        $order_id = absint($data['order_id']);
        $gateway_id = sanitize_text_field($data['gateway_transaction_id']);
        $payment_method = sanitize_key($data['payment_method']);
    
        if ($order_id <= 0 || $gateway_id === '') {
            return new \WP_Error(
                'cwc_invalid_transaction',
                'Invalid transaction data.'
            );
        }
    
        // Reuse an existing transaction for the same gateway ID.
        $existing = $this->get_by_gateway_id($gateway_id);
    
        if ($existing) {
            if (
                (int) $existing['order_id'] !== $order_id ||
                $existing['payment_method'] !== $payment_method
            ) {
                return new \WP_Error(
                    'cwc_transaction_conflict',
                    'Gateway transaction is already associated with another order.'
                );
            }
    
            return (int) $existing['transaction_id'];
        }
    
        $status = sanitize_key($data['transaction_status'] ?? 'pending');
    
        $allowed_statuses = [
            'pending',
            'succeeded',
            'failed',
            'canceled',
        ];
    
        if (!in_array($status, $allowed_statuses, true)) {
            return new \WP_Error(
                'cwc_invalid_transaction_status',
                'Invalid transaction status.'
            );
        }
    
        $inserted = $wpdb->insert(
            $table,
            [
                'order_id' => $order_id,
                'payment_method' => $payment_method,
                'transaction_type' => 'payment',
                'transaction_status' => $status,
                'transaction_amount' => number_format(
                    (float) $data['transaction_amount'],
                    6,
                    '.',
                    ''
                ),
                'currency' => strtoupper(
                    sanitize_text_field($data['currency'])
                ),
                'gateway_transaction_id' => $gateway_id,
                'gateway_response' => isset($data['gateway_response'])
                    ? wp_json_encode($data['gateway_response'])
                    : null,
                'created_at' => current_time('mysql', true),
            ],
            [
                '%d', '%s', '%s', '%s', '%s',
                '%s', '%s', '%s', '%s',
            ]
        );
    
        if ($inserted === false) {
            error_log('CWC transaction DB error: ' . $wpdb->last_error);
    
            return new \WP_Error(
                'cwc_transaction_creation_failed',
                __('Unable to create payment transaction.', 'custom-woocommerce')
            );
        }
    
        return (int) $wpdb->insert_id;
    }

    /**
     * Find a transaction by gateway transaction ID.
     */
    public function get_by_gateway_id(string $gateway_id): ?array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cwc_order_transactions';

        $transaction = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table}
                 WHERE gateway_transaction_id = %s
                 LIMIT 1",
                $gateway_id
            ),
            ARRAY_A
        );

        return $transaction ?: null;
    }

    /**
     * Update transaction status.
     */
    public function update_status(
        int $transaction_id,
        string $status,
        ?array $gateway_response = null
    ): bool {
        global $wpdb;
    
        $allowed_statuses = [
            'pending',
            'succeeded',
            'failed',
            'canceled',
        ];
    
        if (
            $transaction_id <= 0 ||
            !in_array($status, $allowed_statuses, true)
        ) {
            return false;
        }
    
        $table = $wpdb->prefix . 'cwc_order_transactions';
    
        $current_status = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT transaction_status
                 FROM {$table}
                 WHERE transaction_id = %d",
                $transaction_id
            )
        );
    
        if ($current_status === null) {
            return false;
        }
    
        $allowed_transitions = [
            'pending' => ['succeeded', 'failed', 'canceled'],
            'failed' => ['succeeded', 'canceled'],
        ];
    
        if ($current_status !== $status) {
            if (
                !in_array(
                    $status,
                    $allowed_transitions[$current_status] ?? [],
                    true
                )
            ) {
                return false;
            }
        }
    
        $data = [
            'transaction_status' => $status,
        ];
    
        $formats = ['%s'];
    
        if ($gateway_response !== null) {
            $data['gateway_response'] = wp_json_encode($gateway_response);
            $formats[] = '%s';
        }
    
        // Same status is an idempotent operation.
        if ($current_status === $status && $gateway_response === null) {
            return true;
        }
    
        $updated = $wpdb->update(
            $table,
            $data,
            [
                'transaction_id' => $transaction_id,
                'transaction_status' => $current_status,
            ],
            $formats,
            ['%d', '%s']
        );
    
        return $updated === 1;
    }
    
}
