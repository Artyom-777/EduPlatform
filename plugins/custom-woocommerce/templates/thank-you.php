<?php

use CustomWooCommerce\Orders\OrderManager;

defined('ABSPATH') || exit;

get_header();

$order_id = isset($_GET['order_id'])
    ? absint(wp_unslash($_GET['order_id']))
    : 0;

$checkout_token = isset($_GET['key'])
    ? sanitize_text_field(wp_unslash($_GET['key'])) 
    : '';

$order = null;
$error_message = '';

if (
    $order_id <= 0 ||
    !preg_match('/^[a-f0-9]{64}$/', $checkout_token)
) {
    $error_message = __(
        'Invalid order information.',
        'custom-woocommerce'
    );
} else {
    $order_manager = new OrderManager();

    $order = $order_manager->get_order($order_id);

    if (!$order) {
        $error_message = __(
            'Order not found.',
            'custom-woocommerce'
        );
    } else {
        $stored_token_hash = $order_manager->get_order_meta(
            $order_id,
            'checkout_token_hash'
        );

        $provided_token_hash = hash('sha256', $checkout_token);

        if (
            !$stored_token_hash ||
            !hash_equals($stored_token_hash, $provided_token_hash)
        ) {
            $order = null;

            $error_message = __(
                'You are not authorized to view this order.',
                'custom-woocommerce'
            );
        }
    }
}

?>

    <div
        class="cwc-thank-you-page"
        <?php if ($order) : ?>
            data-order-id="<?php echo esc_attr($order_id); ?>"
            data-checkout-token="<?php echo esc_attr($checkout_token); ?>"
        <?php endif; ?>
    >

    <div class="cwc-thank-you-container">

        <?php if ($error_message) : ?>

            <div class="cwc-thank-you-error">
                <h1>
                    <?php esc_html_e('Unable to display your order', 'custom-woocommerce'); ?>
                </h1>

                <p>
                    <?php echo esc_html($error_message); ?>
                </p>
            </div>

        <?php elseif ($order) : ?>

            <?php
            $payment_status = sanitize_key($order['payment_status']);
            ?>

            <?php if ($payment_status === 'paid') : ?>

                <div class="cwc-thank-you-success" id="cwc-payment-status">

                    <h1>
                        <?php esc_html_e('Thank you for your order!', 'custom-woocommerce'); ?>
                    </h1>

                    <p>
                        <?php esc_html_e('Your payment has been successfully received.', 'custom-woocommerce'); ?>
                    </p>

                </div>

            <?php elseif (in_array($payment_status, ['pending', 'processing'], true)) : ?>

                <div class="cwc-thank-you-pending" id="cwc-payment-status">

                    <h1>
                        <?php esc_html_e('Your payment is being processed', 'custom-woocommerce'); ?>
                    </h1>

                    <p>
                        <?php esc_html_e('We are waiting for payment confirmation. Please check this page again shortly.', 'custom-woocommerce'); ?>
                    </p>

                </div>

            <?php else : ?>

                <div class="cwc-thank-you-failed" id="cwc-payment-status">

                    <h1>
                        <?php esc_html_e('Payment not completed', 'custom-woocommerce'); ?>
                    </h1>

                    <p>
                        <?php esc_html_e('Your payment was not successful.', 'custom-woocommerce'); ?>
                    </p>

                </div>

            <?php endif; ?>

            <div class="cwc-thank-you-order-details">

                <h2>
                    <?php esc_html_e('Order details', 'custom-woocommerce'); ?>
                </h2>

                <p>
                    <strong>
                        <?php esc_html_e('Order number:', 'custom-woocommerce'); ?>
                    </strong>

                    <?php echo esc_html($order['order_number']); ?>
                </p>

                <p>
                    <strong>
                        <?php esc_html_e('Order total:', 'custom-woocommerce'); ?>
                    </strong>

                    <?php
                    echo esc_html(
                        number_format((float) $order['order_total'], 2)
                        . ' '
                        . strtoupper($order['currency'])
                    );
                    ?>
                </p>

                <p>
                    <strong>
                        <?php esc_html_e('Payment status:', 'custom-woocommerce'); ?>
                    </strong>

                    <span id="cwc-payment-status-label">
                        <?php echo esc_html(ucfirst($payment_status)); ?>
                    </span>
                </p>

            </div>


            <div class="cwc-thank-you-actions">

                <a
                    href="<?php
                        echo esc_url(
                            get_post_type_archive_link('cwc_product')
                            ?: home_url('/')
                        );
                    ?>"
                    class="cwc-thank-you-shop-button"
                >
                    <?php esc_html_e('Continue Shopping', 'custom-woocommerce'); ?>

                    <span aria-hidden="true">→</span>
                </a>

            </div>


        <?php endif; ?>

    </div>

</div>

<?php get_footer(); ?>
