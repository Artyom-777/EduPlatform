<?php

/**
 * Cart template.
 *
 * @package Custom_WooCommerce
 */
defined('ABSPATH') || exit;

get_header();

$cart_items = get_query_var('cwc_cart_items', []);
$cart_totals = get_query_var('cwc_cart_totals', []);

$cart_items = is_array($cart_items) ? $cart_items : [];
$cart_totals = is_array($cart_totals) ? $cart_totals : [];

?>

<div class="cwc-cart-page">
    <div class="cwc-cart-container">

        <h1 class="cwc-cart-title">
            <?php esc_html_e('Shopping Cart', 'custom-woocommerce'); ?>
        </h1>

        <?php if (empty($cart_items)) : ?>

            <div class="cwc-cart-empty">
                <p>
                    <?php esc_html_e('Your cart is currently empty.', 'custom-woocommerce'); ?>
                </p>

                <a href="<?php echo esc_url(get_post_type_archive_link('cwc_product')); ?>"
                   class="cwc-continue-shopping">
                    <?php esc_html_e('Continue Shopping', 'custom-woocommerce'); ?>
                </a>
            </div>

        <?php else : ?>

            <div class="cwc-cart-content">

                <div class="cwc-cart-items">

                    <?php foreach ($cart_items as $item) : ?>

                        <div
                            class="cwc-cart-item"
                            data-cart-item-key="<?php echo esc_attr($item['cart_item_key']); ?>"
                        >

                            <div class="cwc-cart-item-image">
                                <?php if (!empty($item['image_url'])) : ?>
                                    <img
                                        src="<?php echo esc_url($item['image_url']); ?>"
                                        alt="<?php echo esc_attr($item['name']); ?>"
                                    >
                                <?php endif; ?>
                            </div>

                            <div class="cwc-cart-item-details">

                                <h3 class="cwc-cart-item-name">
                                    <?php echo esc_html($item['name']); ?>
                                </h3>

                                <?php if (!empty($item['attributes'])) : ?>
                                    <div class="cwc-cart-item-attributes">
                                        <?php foreach ($item['attributes'] as $attribute => $value) : ?>
                                            <p>
                                                <strong>
                                                    <?php echo esc_html(ucwords(str_replace(['_', '-'], ' ', (string) $attribute))); ?>:
                                                </strong>

                                                <?php echo esc_html((string) $value); ?>
                                            </p>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="cwc-cart-item-price">

                                    <?php if (
                                        $item['sale_price'] !== '' &&
                                        (float) $item['sale_price'] < (float) $item['regular_price']
                                    ) : ?>

                                        <del>
                                            <?php echo esc_html(number_format_i18n((float) $item['regular_price'], 2)); ?>
                                        </del>

                                        <strong>
                                            <?php echo esc_html(number_format_i18n((float) $item['active_price'], 2)); ?>
                                        </strong>

                                    <?php else : ?>

                                        <strong>
                                            <?php echo esc_html(number_format_i18n((float) $item['active_price'], 2)); ?>
                                        </strong>

                                    <?php endif; ?>

                                </div>
                                <div class="cwc-cart-item-quantity">
                                    <label>
                                        <?php esc_html_e('Quantity', 'custom-woocommerce'); ?>
                                    </label>

                                    <input
                                        type="number"
                                        class="cwc-cart-quantity"
                                        min="1"
                                        step="1"
                                        value="<?php echo esc_attr($item['quantity']); ?>"
                                    >
                                </div>

                                <div class="cwc-cart-item-subtotal">
                                    <span>
                                        <?php esc_html_e('Subtotal:', 'custom-woocommerce'); ?>
                                    </span>

                                    <strong data-role="line-subtotal">
                                        <?php echo esc_html(number_format_i18n((float) $item['line_subtotal'], 2)); ?>
                                    </strong>
                                </div>

                                <button
                                    type="button"
                                    class="cwc-remove-item"
                                >
                                    <?php esc_html_e('Remove', 'custom-woocommerce'); ?>
                                </button>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="cwc-cart-summary">

                    <h2>
                        <?php esc_html_e('Cart Totals', 'custom-woocommerce'); ?>
                    </h2>

                    <div class="cwc-cart-summary-row">
                        <span>
                            <?php esc_html_e('Subtotal', 'custom-woocommerce'); ?>
                        </span>

                        <strong data-role="cart-subtotal">
                            <?php echo esc_html(number_format_i18n((float) ($cart_totals['subtotal'] ?? 0), 2)); ?>
                        </strong>
                    </div>

                    <div class="cwc-cart-summary-row cwc-cart-total">
                        <span>
                            <?php esc_html_e('Total', 'custom-woocommerce'); ?>
                        </span>

                        <strong data-role="cart-total">
                            <?php echo esc_html(number_format_i18n((float) ($cart_totals['total'] ?? 0), 2)); ?>
                        </strong>
                    </div>

                    <a
                        href="<?php echo esc_url(get_permalink(get_page_by_path('checkout'))); ?>"
                        class="cwc-checkout-button"
                    >
                        <?php esc_html_e('Proceed to Checkout', 'custom-woocommerce'); ?>
                    </a>

                </div>

            </div>

        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>      