<?php

namespace CustomWooCommerce\Cart;

use CustomWooCommerce\Products\ProductVariation;

defined('ABSPATH') || exit;

class Cart
{
    private SessionManager $session;

    private ProductVariation $variation_manager;

    private const SESSION_KEY = 'cart';

    public function __construct(SessionManager $session)
    {
        $this->session = $session;
        $this->variation_manager = new ProductVariation();
    }

    /**
     * Get all cart items.
     */
    public function get_items(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        return is_array($items) ? $items : [];
    }

    /**
     * Add a product to the cart.
     */
    public function add_item(
        int $product_id,
        int $quantity = 1,
        int $variation_id = 0
    ): bool {
        if ($product_id <= 0 || $quantity <= 0) {
            return false;
        }

        $product = get_post($product_id);

        if (
            !$product ||
            $product->post_type !== 'cwc_product' ||
            $product->post_status !== 'publish'
        ) {
            return false;
        }

        $product_type = get_post_meta(
            $product_id,
            '_cwc_product_type',
            true
        );

        $variation = null;

        if ($product_type === '') {
            $product_type = 'simple';
        }

        // Validate simple product.
        if ($product_type === 'simple') {
            if ($variation_id !== 0) {
                return false;
            }

            if (!$this->has_stock($product_id, $quantity)) {
                return false;
            }
        }

        // Validate variable product.
        elseif ($product_type === 'variable') {

            if ($variation_id > 0) {
                $variation = $this->variation_manager->get_variation(
                    $variation_id
                );
        
                if (
                    !$variation ||
                    (int) $variation['parent_product_id'] !== $product_id
                ) {
                    return false;
                }
        
                if (!$this->has_variation_stock($variation, $quantity)) {
                    return false;
                }
            } else {
                // Add the main variable product without selecting a variation.
                if (!$this->has_stock($product_id, $quantity)) {
                    return false;
                }
            }
        }

        $items = $this->get_items();

        $cart_item_key = $this->generate_item_key(
            $product_id,
            $variation_id
        );

        $current_quantity = isset($items[$cart_item_key])
            ? (int) $items[$cart_item_key]['quantity']
            : 0;

        $new_quantity = $current_quantity + $quantity;
        
        // Validate the total quantity already in the cart.
        if ($product_type === 'simple') {
            if (!$this->has_stock($product_id, $new_quantity)) {
                return false;
            }
        } elseif ($product_type === 'variable') {

            if (is_array($variation)) {
                if (!$this->has_variation_stock($variation, $new_quantity)) {
                    return false;
                }
            } else {
                if (!$this->has_stock($product_id, $new_quantity)) {
                    return false;
                }
            }
        }

        $items[$cart_item_key] = [
            'product_id'   => $product_id,
            'variation_id' => $variation_id,
            'quantity'     => $new_quantity,
        ];

        return $this->session->set(
            self::SESSION_KEY,
            $items
        );
    }

    /**
     * Check simple product stock.
     */
    private function has_stock(
        int $product_id,
        int $requested_quantity
    ): bool {
        $stock_status = get_post_meta(
            $product_id,
            '_cwc_stock_status',
            true
        );

        if ($stock_status === 'outofstock') {
            return false;
        }

        $manage_stock = get_post_meta(
            $product_id,
            '_cwc_manage_stock',
            true
        );

        // If stock management is disabled, do not limit quantity.
        if ($manage_stock !== 'yes') {
            return true;
        }

        $stock_quantity = get_post_meta(
            $product_id,
            '_cwc_stock_quantity',
            true
        );

        return $stock_quantity !== ''
            && (int) $stock_quantity >= $requested_quantity;
    }

    /**
     * Check variation stock.
     */
    private function has_variation_stock(
        array $variation,
        int $requested_quantity
    ): bool {
        if (($variation['stock_status'] ?? '') === 'outofstock') {
            return false;
        }

        $stock_quantity = $variation['stock_quantity'] ?? 0;

        return (int) $stock_quantity >= $requested_quantity;
    }

    /**
     * Update cart item quantity.
     */
    public function update_quantity(
        string $cart_item_key,
        int $quantity
    ): bool {
        $items = $this->get_items();

        if (!isset($items[$cart_item_key])) {
            return false;
        }

        if ($quantity <= 0) {
            return $this->remove_item($cart_item_key);
        }

        $item = $items[$cart_item_key];

        $product_id = (int) $item['product_id'];
        $variation_id = (int) $item['variation_id'];

        if ($variation_id > 0) {
            $variation = $this->variation_manager->get_variation(
                $variation_id
            );

            if (
                !$variation ||
                (int) $variation['parent_product_id'] !== $product_id ||
                !$this->has_variation_stock($variation, $quantity)
            ) {
                return false;
            }
        } else {
            if (!$this->has_stock($product_id, $quantity)) {
                return false;
            }
        }

        $items[$cart_item_key]['quantity'] = $quantity;

        return $this->session->set(
            self::SESSION_KEY,
            $items
        );
    }

    /**
     * Remove an item from the cart.
     */
    public function remove_item(string $cart_item_key): bool
    {
        $items = $this->get_items();

        if (!isset($items[$cart_item_key])) {
            return false;
        }

        unset($items[$cart_item_key]);

        return $this->session->set(
            self::SESSION_KEY,
            $items
        );
    }

    /**
     * Empty the cart.
     */
    public function clear(): bool
    {
        return $this->session->delete(self::SESSION_KEY);
    }

    /**
     * Generate cart item key.
     */
    private function generate_item_key(
        int $product_id,
        int $variation_id
    ): string {
        return md5($product_id . ':' . $variation_id);
    }

    /**
     * Get total quantity of cart items.
     */
    public function get_item_count(): int
    {
        $count = 0;

        foreach ($this->get_items() as $item) {
            $count += (int) ($item['quantity'] ?? 0);
        }

        return $count;
    }
    /**
     * Get current session key.
     */
    public function get_session_key(): string
    {
        return $this->session->get_session_key();
    }
}
