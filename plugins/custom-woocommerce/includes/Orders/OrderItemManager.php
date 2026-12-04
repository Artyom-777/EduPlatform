<?php

namespace CustomWooCommerce\Orders;

defined('ABSPATH') || exit;

class OrderItemManager
{
    /**
     * Save order items.
     *
     * @param int   $order_id
     * @param array $items
     * @return bool|\WP_Error
     */
    public function create_order_items(int $order_id, array $items)
    {
        global $wpdb;

        if ($order_id <= 0 || empty($items)) {
            return new \WP_Error(
                'cwc_invalid_order_items',
                __('Invalid order or empty order items.', 'custom-woocommerce')
            );
        }

        $table = $wpdb->prefix . 'cwc_order_items';
        
        foreach ($items as $item) {
            $product_id = absint($item['product_id'] ?? 0);
            $variation_id = absint($item['variation_id'] ?? 0);
            $quantity = absint($item['quantity'] ?? 0);

            $regular_price = (float) ($item['regular_price'] ?? 0);
            $sale_price = $item['sale_price'] ?? null;
            $active_price = (float) ($item['active_price'] ?? 0);

            if (
                $product_id <= 0 ||
                $quantity <= 0 ||
                $active_price < 0
            ) {
                return new \WP_Error(
                    'cwc_invalid_order_item',
                    __('Invalid order item data.', 'custom-woocommerce')
                );
            }

            $discount_per_unit = max(
                0,
                $regular_price - $active_price
            );

            $discount_amount = $discount_per_unit * $quantity;

            $line_total = $active_price * $quantity;

            $valid_sale_price = (
                $sale_price !== null &&
                $sale_price !== '' &&
                is_numeric($sale_price) &&
                (float) $sale_price < $regular_price
            );

            $inserted = $wpdb->insert(
                $table,
                [
                    'order_id'       => $order_id,
                    'product_id'     => $product_id,
                    'variation_id'   => $variation_id ?: null,
                    'product_name'   => sanitize_text_field(
                        $item['name'] ?? ''
                    ),
                    'quantity'       => $quantity,
                    'regular_price'  => number_format($regular_price, 6, '.', ''),
                    'sale_price'     => $valid_sale_price
                        ? number_format((float) $sale_price, 6, '.', '')
                        : null,
                    'discount_amount' => number_format(
                        $discount_amount,
                        6,
                        '.',
                        ''
                    ),
                    'line_total'     => number_format(
                        $line_total,
                        6,
                        '.',
                        ''
                    ),
                ],
                [
                    '%d',
                    '%d',
                    '%d',
                    '%s',
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                ]
            );

            if ($inserted === false) {
                error_log(
                    'CWC OrderItemManager DB error: ' . $wpdb->last_error
                );

                return new \WP_Error(
                    'cwc_order_item_save_failed',
                    __('Unable to save order items.', 'custom-woocommerce')
                );
            }
        }

        return true;
    }

    /**
     * Retrieve all items belonging to an order.
     *
     * @param int $order_id
     * @return array
     */
    public function get_order_items(int $order_id): array
    {
        global $wpdb;

        if ($order_id <= 0) {
            return [];
        }

        $table = $wpdb->prefix . 'cwc_order_items';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    product_id,
                    variation_id,
                    product_name,
                    quantity,
                    regular_price,
                    sale_price,
                    discount_amount,
                    line_total
                FROM {$table}
                WHERE order_id = %d",
                $order_id
            ),
            ARRAY_A
        ) ?: [];
    }

    /**
 * Reduce stock for all products in an order.
 *
 * @param int $order_id
 * @return bool
 */
public function reduce_order_stock(int $order_id): bool
{
    global $wpdb;

    $items = $this->get_order_items($order_id);

    if (empty($items)) {
        return false;
    }

    $table = $wpdb->postmeta;

    foreach ($items as $item) {
        $product_id   = (int) $item['product_id'];
        $variation_id = (int) ($item['variation_id'] ?? 0);
        $quantity     = (int) $item['quantity'];

        if ($quantity <= 0) {
            return false;
        }

        // Variation: use its own stock quantity.
        if ($variation_id > 0) {
            $stock_post_id = $variation_id;
            $stock_meta_key = '_cwc_variation_stock_quantity';
        } else {
            // Simple product: reduce stock only when stock management is enabled.
            if (get_post_meta($product_id, '_cwc_manage_stock', true) !== 'yes') {
                continue;
            }

            $stock_post_id = $product_id;
            $stock_meta_key = '_cwc_stock_quantity';
        }

        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table}
                SET meta_value = CAST(meta_value AS UNSIGNED) - %d
                WHERE post_id = %d
                AND meta_key = %s
                AND CAST(meta_value AS UNSIGNED) >= %d
                LIMIT 1",
                $quantity,
                $stock_post_id,
                $stock_meta_key,
                $quantity
            )
        );

        if ($updated !== 1) {
            return false;
        }
    }

    return true;
}   

}
