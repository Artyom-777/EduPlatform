<?php

namespace CustomWooCommerce\Frontend;

use CustomWooCommerce\Cart\Cart;
use CustomWooCommerce\Cart\CartItemPresenter;

defined('ABSPATH') || exit;

class CartPageTemplate
{
    private Cart $cart;
    private CartItemPresenter $presenter;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
        $this->presenter = new CartItemPresenter();
    }

    /**
     * Register the Cart page template.
     */
    public function register_page_template(array $templates): array
    {
        $templates['cwc-cart.php'] = __(
            'Custom WooCommerce Cart',
            'custom-woocommerce'
        );

        return $templates;
    }

    /**
     * Load the plugin Cart page template.
     */
    public function load_page_template(string $template): string
    {
        if (
            !is_page() ||
            get_page_template_slug() !== 'cwc-cart.php'
        ) {
            return $template;
        }

        $plugin_template = CWC_PLUGIN_DIR . 'templates/cart.php';

        if (!file_exists($plugin_template)) {
            return $template;
        }

        // Prepare cart items.
        $cart_items = $this->presenter->prepare_items(
            $this->cart->get_items()
        );

        // Calculate cart totals.
        $cart_totals = $this->presenter->calculate_totals(
            $cart_items
        );

        // Pass data to the cart template.
        set_query_var('cwc_cart_items', $cart_items);
        set_query_var('cwc_cart_totals', $cart_totals);

        return $plugin_template;
    }
}
