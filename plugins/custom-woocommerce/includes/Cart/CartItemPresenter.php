<?php

namespace CustomWooCommerce\Cart;

defined('ABSPATH') || exit;

use CustomWooCommerce\Products\ProductPricing;
use CustomWooCommerce\Products\ProductVariation;

class CartItemPresenter
{
    private ProductPricing $product_pricing;
    private ProductVariation $product_variation;

    public function __construct()
    {
        $this->product_pricing = new ProductPricing();
        $this->product_variation = new ProductVariation();
    }

    /**
     * Prepare cart item data for frontend display.
     */
    public function prepare_item(array $cart_item): ?array
    {
    $product_id = absint($cart_item['product_id'] ?? 0);
    $variation_id = absint($cart_item['variation_id'] ?? 0);
    $quantity = absint($cart_item['quantity'] ?? 0);

    if ($product_id <= 0 || $quantity <= 0) {
        error_log('CWC Cart Debug: Invalid product_id or quantity.');
        return null;
    }

    $product = get_post($product_id);

    if (
        !$product ||
        $product->post_type !== 'cwc_product' ||
        $product->post_status !== 'publish'
    ) {
        error_log(
            'CWC Cart Debug: Product unavailable. Product ID: ' .
            $product_id
        );
    
        return null;
    }

    $regular_price = '';
    $sale_price = '';
    $active_price = '';
    $attributes = [];
    $stock_quantity = null;

    if ($variation_id > 0) {
        $variation = $this->product_variation->get_variation(
            $variation_id
        );
    
        if (
            !$variation ||
            (int) $variation['parent_product_id'] !== $product_id
        ) {
            error_log(
                'CWC Cart Debug: Invalid variation. Product ID: ' .
                $product_id .
                ', Variation ID: ' . $variation_id
            );
        
            return null;
        }
    
        $stock_quantity = $variation['stock_quantity'] ?? null;

        $regular_price = (string) $variation['regular_price'];
        $sale_price = (string) $variation['sale_price'];

        $active_price = $regular_price;

        if (
            $sale_price !== '' &&
            is_numeric($sale_price) &&
            is_numeric($regular_price) &&
            (float) $sale_price < (float) $regular_price
        ) {
            $active_price = $sale_price;
        }

        $attributes = is_array($variation['attributes'])
            ? $variation['attributes']
            : [];
    } else {
        $regular_price = (string) get_post_meta(
            $product_id,
            '_cwc_regular_price',
            true
        );

        $sale_price = (string) get_post_meta(
            $product_id,
            '_cwc_sale_price',
            true
        );

        $active_price = $this->product_pricing->get_active_price(
            $product_id
        );

        $manage_stock = get_post_meta(
            $product_id,
            '_cwc_manage_stock',
            true
        );
        
        if ($manage_stock === 'yes') {
            $stock_quantity = get_post_meta(
                $product_id,
                '_cwc_stock_quantity',
                true
            );
        }
    }
    if ($active_price === '' || !is_numeric($active_price)) {
        error_log(
            'CWC Cart Debug: Invalid active price. Product ID: ' .
            $product_id .
            ', Active price: ' . var_export($active_price, true)
        );
    
        return null;
    }

    $image_url = '';

    if ($variation_id > 0) {
        $variation_image_id = absint(
            get_post_meta(
                $variation_id,
                '_cwc_variation_image_id',
                true
            )
        );
    
        if ($variation_image_id) {
            $image_url = wp_get_attachment_image_url(
                $variation_image_id,
                'thumbnail'
            );
        }
    }
    
    if (!$image_url) {
        $image_url = get_the_post_thumbnail_url(
            $product_id,
            'thumbnail'
        );
    }

    return [
        'product_id' => $product_id,
        'variation_id' => $variation_id,
        'name' => get_the_title($product_id),
        'image_url' => $image_url ?: '',
        'quantity' => $quantity,
        'regular_price' => $regular_price,
        'sale_price' => $sale_price,
        'active_price' => (float) $active_price,
        'line_subtotal' => (float) $active_price * $quantity,
        'attributes' => $attributes,
        'stock_quantity' => $stock_quantity,
    ];
}

/**
 * Prepare all cart items for frontend display.
 */
public function prepare_items(array $cart_items): array
{
    $prepared_items = [];

    foreach ($cart_items as $cart_item_key => $cart_item) {
        $item = $this->prepare_item($cart_item);

        if ($item === null) {
            continue;
        }

        $item['cart_item_key'] = $cart_item_key;

        $prepared_items[$cart_item_key] = $item;
    }

    return $prepared_items;
}

/**
 * Calculate cart totals.
 */
public function calculate_totals(array $prepared_items): array
{
    $subtotal = 0.0;
    $item_count = 0;

    foreach ($prepared_items as $item) {
        $subtotal += (float) $item['line_subtotal'];
        $item_count += (int) $item['quantity'];
    }

    return [
        'subtotal' => $subtotal,
        'total' => $subtotal,
        'item_count' => $item_count,
    ];
}

}