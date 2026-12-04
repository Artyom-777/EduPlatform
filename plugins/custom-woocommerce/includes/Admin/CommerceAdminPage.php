<?php

namespace CustomWooCommerce\Admin;

use CustomWooCommerce\Orders\OrderManager;

defined('ABSPATH') || exit;

class CommerceAdminPage
{
    /**
     * Register Custom WooCommerce admin menu.
     */
    public function register_menu(): void
    {
        add_menu_page(
            __('Custom WooCommerce', 'custom-woocommerce'),
            __('Custom WooCommerce', 'custom-woocommerce'),
            'manage_options',
            'custom-woocommerce',
            [$this, 'render_home'],
            'dashicons-cart',
            56
        );

        add_submenu_page(
            'custom-woocommerce',
            __('Home', 'custom-woocommerce'),
            __('Home', 'custom-woocommerce'),
            'manage_options',
            'custom-woocommerce',
            [$this, 'render_home']
        );

        add_submenu_page(
            'custom-woocommerce',
            __('Orders', 'custom-woocommerce'),
            __('Orders', 'custom-woocommerce'),
            'manage_options',
            'custom-woocommerce-orders',
            [$this, 'render_orders']
        );

        add_submenu_page(
            null,
            __('Order Details', 'custom-woocommerce'),
            __('Order Details', 'custom-woocommerce'),
            'manage_options',
            'custom-woocommerce-order-details',
            [$this, 'render_order_details']
        );
    }

    /**
     * Render Home page.
     */
    public function render_home(): void
    {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Custom WooCommerce', 'custom-woocommerce') . '</h1>';
        echo '</div>';
    }


    /**
     * Render Orders page.
     */
    public function render_orders(): void
    {
        $order_manager = new OrderManager();

        $per_page = 20;
        $current_page = isset($_GET['paged'])
            ? max(1, absint($_GET['paged']))
            : 1;

        $total_orders = $order_manager->get_orders_count();
        $total_pages = (int) ceil($total_orders / $per_page);

        $orders = $order_manager->get_orders(
            $per_page,
            $current_page
        );

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Orders', 'custom-woocommerce') . '</h1>';

        if ($total_orders === 0) {
            echo '<p>' . esc_html__('No orders found.', 'custom-woocommerce') . '</p>';
            echo '</div>';
            return;
        }

        // Pagination links.
        if ($total_pages > 1) {
            $pagination = paginate_links([
                'base'      => add_query_arg('paged', '%#%'),
                'format'    => '',
                'current'   => $current_page,
                'total'     => $total_pages,
                'prev_text' => __('&laquo; Previous', 'custom-woocommerce'),
                'next_text' => __('Next &raquo;', 'custom-woocommerce'),
                'type'      => 'plain',
            ]);
        }

        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . esc_html__('Order', 'custom-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Date', 'custom-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Customer', 'custom-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Status', 'custom-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Payment Method', 'custom-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Total', 'custom-woocommerce') . '</th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';

        foreach ($orders as $order) {
            echo '<tr>';

            $order_url = add_query_arg(
                [
                    'page' => 'custom-woocommerce-order-details',
                    'order_id' => absint($order['order_id']),
                ],
                admin_url('admin.php')
            );

            echo '<td><strong><a href="' . esc_url($order_url) . '">#' .
                esc_html($order['order_number']) .
                '</a></strong></td>';

            echo '<td>' . esc_html($order['created_at']) . '</td>';
            echo '<td>' . esc_html($order['customer_email']) . '</td>';
            echo '<td>' . esc_html(ucfirst($order['payment_status'])) . '</td>';
            echo '<td>' . esc_html(ucfirst($order['payment_method'])) . '</td>';

            echo '<td>' . esc_html($order['order_total']) . ' ' .
                esc_html($order['currency']) . '</td>';

            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';

        // Pagination links below the table.
        if ($total_pages > 1 && $pagination) {
            echo '<div class="cwc-orders-pagination">';
            echo wp_kses_post($pagination);
            echo '</div>';
        }

        echo '</div>';
    }


    /**
     * Render Order Details page.
     */
   
public function render_order_details(): void
{
    $order_id = isset($_GET['order_id'])
        ? absint($_GET['order_id'])
        : 0;

    if ($order_id <= 0) {
        wp_die(
            esc_html__('Invalid order ID.', 'custom-woocommerce')
        );
    }

    $order_manager = new \CustomWooCommerce\Orders\OrderManager();
    $order = $order_manager->get_order($order_id);

    if (!$order) {
        wp_die(
            esc_html__('Order not found.', 'custom-woocommerce')
        );
    }

    $order_item_manager = new \CustomWooCommerce\Orders\OrderItemManager();
    $items = $order_item_manager->get_order_items($order_id);

    $currency = strtoupper($order['currency'] ?? 'USD');

    $format_price = static function ($amount) use ($currency): string {
        return number_format_i18n((float) $amount, 2) . ' ' . $currency;
    };

    $get_meta = static function (string $key) use ($order_manager, $order_id): string {
        return (string) ($order_manager->get_order_meta($order_id, $key) ?? '');
    };

    $billing_fields = [
        'first_name' => __('First Name', 'custom-woocommerce'),
        'last_name'  => __('Last Name', 'custom-woocommerce'),
        'company'    => __('Company', 'custom-woocommerce'),
        'country'    => __('Country', 'custom-woocommerce'),
        'address'    => __('Address', 'custom-woocommerce'),
        'city'       => __('City', 'custom-woocommerce'),
        'state'      => __('State', 'custom-woocommerce'),
        'postcode'   => __('Postcode', 'custom-woocommerce'),
        'phone'      => __('Phone', 'custom-woocommerce'),
        'email'      => __('Email', 'custom-woocommerce'),
    ];

    $shipping_fields = [
        'first_name' => __('First Name', 'custom-woocommerce'),
        'last_name'  => __('Last Name', 'custom-woocommerce'),
        'company'    => __('Company', 'custom-woocommerce'),
        'country'    => __('Country', 'custom-woocommerce'),
        'address'    => __('Address', 'custom-woocommerce'),
        'city'       => __('City', 'custom-woocommerce'),
        'state'      => __('State', 'custom-woocommerce'),
        'postcode'   => __('Postcode', 'custom-woocommerce'),
    ];

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__('Order Details', 'custom-woocommerce') . '</h1>';

    echo '<h2>#' . esc_html($order['order_number']) . '</h2>';

    echo '<h2>' . esc_html__('Order Information', 'custom-woocommerce') . '</h2>';
    echo '<table class="widefat striped" style="max-width:800px;">';
    echo '<tbody>';

    $order_info = [
        __('Order Date', 'custom-woocommerce') => mysql2date(
            get_option('date_format') . ' ' . get_option('time_format'),
            $order['created_at']
        ),
        __('Payment Status', 'custom-woocommerce') => $order['payment_status'],
        __('Payment Method', 'custom-woocommerce') => $order['payment_method'],
    ];

    foreach ($order_info as $label => $value) {
        echo '<tr>';
        echo '<th style="width:200px;">' . esc_html($label) . '</th>';
        echo '<td>' . esc_html((string) $value) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    echo '<h2>' . esc_html__('Billing Details', 'custom-woocommerce') . '</h2>';
    echo '<table class="widefat striped" style="max-width:800px;"><tbody>';

    foreach ($billing_fields as $key => $label) {
        $value = $get_meta('billing_' . $key);

        echo '<tr>';
        echo '<th style="width:200px;">' . esc_html($label) . '</th>';
        echo '<td>' . ($value !== '' ? esc_html($value) : '&mdash;') . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    echo '<h2>' . esc_html__('Shipping Details', 'custom-woocommerce') . '</h2>';
    echo '<table class="widefat striped" style="max-width:800px;"><tbody>';

    $has_shipping = false;

    foreach ($shipping_fields as $key => $label) {
        $value = $get_meta('shipping_' . $key);

        if ($value !== '') {
            $has_shipping = true;
        }

        echo '<tr>';
        echo '<th style="width:200px;">' . esc_html($label) . '</th>';
        echo '<td>' . ($value !== '' ? esc_html($value) : '&mdash;') . '</td>';
        echo '</tr>';
    }

    if (!$has_shipping) {
        echo '<tr><td colspan="2">';
        echo esc_html__('No separate shipping details provided.', 'custom-woocommerce');
        echo '</td></tr>';
    }

    echo '</tbody></table>';

    echo '<h2>' . esc_html__('Order Items', 'custom-woocommerce') . '</h2>';
    echo '<table class="widefat striped">';
    echo '<thead><tr>';
    echo '<th>' . esc_html__('Product', 'custom-woocommerce') . '</th>';
    echo '<th>' . esc_html__('Quantity', 'custom-woocommerce') . '</th>';
    echo '<th>' . esc_html__('Regular Price', 'custom-woocommerce') . '</th>';
    echo '<th>' . esc_html__('Sale Price', 'custom-woocommerce') . '</th>';
    echo '<th>' . esc_html__('Price Charged', 'custom-woocommerce') . '</th>';
    echo '<th>' . esc_html__('Line Total', 'custom-woocommerce') . '</th>';
    echo '</tr></thead><tbody>';

    if (!empty($items)) {
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $line_total = (float) $item['line_total'];
            $charged_price = $quantity > 0
                ? $line_total / $quantity
                : 0;

            echo '<tr>';
            echo '<td>' . esc_html($item['product_name']) . '</td>';
            echo '<td>' . esc_html((string) $quantity) . '</td>';
            echo '<td>' . esc_html($format_price($item['regular_price'])) . '</td>';
            echo '<td>' . (
                $item['sale_price'] !== null
                    ? esc_html($format_price($item['sale_price']))
                    : '&mdash;'
            ) . '</td>';
            echo '<td>' . esc_html($format_price($charged_price)) . '</td>';
            echo '<td>' . esc_html($format_price($line_total)) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="6">';
        echo esc_html__('No order items found.', 'custom-woocommerce');
        echo '</td></tr>';
    }

    echo '</tbody></table>';

    echo '<h2>' . esc_html__('Order Totals', 'custom-woocommerce') . '</h2>';
    echo '<table class="widefat striped" style="max-width:800px;"><tbody>';

    $totals = [
        __('Subtotal', 'custom-woocommerce') => $order['subtotal'],
        __('Discount', 'custom-woocommerce') => $order['discount_total'],
        __('Total', 'custom-woocommerce') => $order['order_total'],
    ];

    foreach ($totals as $label => $amount) {
        echo '<tr>';
        echo '<th style="width:200px;">' . esc_html($label) . '</th>';
        echo '<td>' . esc_html($format_price($amount)) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
}

}
