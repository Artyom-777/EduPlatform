<?php

namespace CustomWooCommerce\Cart;

defined('ABSPATH') || exit;

class CartController
{
    private Cart $cart;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
    }

    public function add_to_cart(): void
    {
        check_ajax_referer('cwc_add_to_cart', 'nonce');

        $product_id = isset($_POST['product_id'])
            ? absint($_POST['product_id'])
            : 0;

        $quantity = isset($_POST['quantity'])
            ? absint($_POST['quantity'])
            : 1;

        $variation_id = isset($_POST['variation_id'])
            ? absint($_POST['variation_id'])
            : 0;

        if ($product_id <= 0 || $quantity <= 0) {
            wp_send_json_error([
                'message' => __('Invalid product data.', 'custom-woocommerce'),
            ]);
        }

        $added = $this->cart->add_item(
            $product_id,
            $quantity,
            $variation_id
        );

        if (!$added) {
            wp_send_json_error([
                'message' => __('Product could not be added to cart. Please check availability and stock.', 'custom-woocommerce'),
            ]);
        }

        wp_send_json_success([
            'message' => __('Product added to cart.', 'custom-woocommerce'),
            'cart_count' => $this->cart->get_item_count(),
        ]);
    }

    /**
     * Update cart item quantity.
     */
    public function update_cart(): void
    {
        check_ajax_referer('cwc_update_cart', 'nonce');
    
        $cart_item_key = isset($_POST['cart_item_key'])
            ? sanitize_text_field(wp_unslash($_POST['cart_item_key']))
            : '';
    
        $quantity = isset($_POST['quantity'])
            ? absint($_POST['quantity'])
            : 0;
    
        if ($cart_item_key === '' || $quantity < 1) {
            wp_send_json_error([
                'message' => __('Invalid cart item or quantity.', 'custom-woocommerce'),
            ]);
        }
    
        $updated = $this->cart->update_quantity(
            $cart_item_key,
            $quantity
        );
    
        if (!$updated) {
            wp_send_json_error([
                'message' => __('Cart quantity could not be updated. Please check stock availability.', 'custom-woocommerce'),
            ]);
        }
    
        $presenter = new CartItemPresenter();
    
        $cart_items = $presenter->prepare_items(
            $this->cart->get_items()
        );
    
        $cart_totals = $presenter->calculate_totals($cart_items);
    
        wp_send_json_success([
            'message' => __('Cart updated successfully.', 'custom-woocommerce'),
            'cart_count' => $this->cart->get_item_count(),
            'cart_items' => $cart_items,
            'cart_totals' => $cart_totals,
        ]);
    }

    /**
     * Remove an item from the cart.
     */
    public function remove_from_cart(): void
    {
        check_ajax_referer('cwc_remove_from_cart', 'nonce');

        $cart_item_key = isset($_POST['cart_item_key'])
            ? sanitize_text_field(wp_unslash($_POST['cart_item_key']))
            : '';

        if ($cart_item_key === '') {
            wp_send_json_error([
                'message' => __('Invalid cart item.', 'custom-woocommerce'),
            ]);
        }

        $removed = $this->cart->remove_item($cart_item_key);

        if (!$removed) {
            wp_send_json_error([
                'message' => __('Cart item could not be removed.', 'custom-woocommerce'),
            ]);
        }

        wp_send_json_success([
            'message' => __('Product removed from cart.', 'custom-woocommerce'),
            'cart_count' => $this->cart->get_item_count(),
        ]);
    }
}
