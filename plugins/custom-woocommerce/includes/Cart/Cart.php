<?php

namespace CustomWooCommerce\Cart;

use CustomWooCommerce\Products\ProductVariation;

defined('ABSPATH') || exit;

class Cart
{
    private SessionManager $session;

    private ProductVariation $variation_manager;

    private const SESSION_KEY = 'cart';

    private const CART_COOKIE = 'cwc_user_cart';
    private const CART_COOKIE_LIFETIME = 30 * DAY_IN_SECONDS;

    public function __construct(SessionManager $session)
    {
        $this->session = $session;
        $this->variation_manager = new ProductVariation();
    }

    /**
     * Check whether the current user is logged in.
     */
    private function is_logged_in(): bool
    {
        return is_user_logged_in();
    }

    /**
     * Read and verify logged-in user's cart cookie.
     */
    private function get_cookie_items(): array
    {
    if (empty($_COOKIE[self::CART_COOKIE])) {
        return [];
    }

    $cookie = sanitize_text_field(
        wp_unslash($_COOKIE[self::CART_COOKIE])
    );

    $parts = explode('.', $cookie, 2);

    if (count($parts) !== 2) {
        return [];
    }

    [$payload, $signature] = $parts;

    $expected_signature = hash_hmac(
        'sha256',
        $payload,
        wp_salt('auth')
    );

    if (!hash_equals($expected_signature, $signature)) {
        return [];
    }

    $json = base64_decode(
        strtr($payload, '-_', '+/')
    );

    if ($json === false) {
        return [];
    }

    $items = json_decode($json, true);

    if (!is_array($items)) {
        return [];
    }

    $valid_items = [];

    foreach ($items as $key => $item) {
        if (
            !is_array($item) ||
            empty($item['product_id']) ||
            !isset($item['quantity'])
        ) {
            continue;
        }

        $product_id = absint($item['product_id']);
        $variation_id = absint($item['variation_id'] ?? 0);
        $quantity = absint($item['quantity']);

        if (
            $product_id <= 0 ||
            $quantity <= 0 ||
            $key !== $this->generate_item_key(
                $product_id,
                $variation_id
            )
        ) {
            continue;
        }

        $valid_items[$key] = [
            'product_id'   => $product_id,
            'variation_id' => $variation_id,
            'quantity'     => $quantity,
        ];
    }

        return $valid_items;
    }

    /**
     * Save logged-in user's cart to cookie.
     */
    private function save_cookie_items(array $items): bool
    {
        $json = wp_json_encode($items);

        if ($json === false) {
            return false;
        }

        $payload = rtrim(
            strtr(base64_encode($json), '+/', '-_'),
            '='
        );

        $signature = hash_hmac(
            'sha256',
            $payload,
            wp_salt('auth')
        );

        $value = $payload . '.' . $signature;

        // Keep the cookie below the usual browser cookie size limit.
        if (strlen($value) > 3800 || headers_sent()) {
            return false;
        }

        $options = [
            'expires'  => time() + self::CART_COOKIE_LIFETIME,
            'path'     => COOKIEPATH ?: '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        if (defined('COOKIE_DOMAIN') && COOKIE_DOMAIN) {
            $options['domain'] = COOKIE_DOMAIN;
        }

        $saved = setcookie(
            self::CART_COOKIE,
            $value,
            $options
        );

        if ($saved) {
            $_COOKIE[self::CART_COOKIE] = $value;
        }

        return $saved;
    }

    /**
     * Save cart according to user type.
     */

    /**
     * Save cart according to user type.
     */
    private function save_items(array $items): bool
    {
        if ($this->is_logged_in()) {
            return $this->save_cookie_items($items);
        }

        return $this->session->set(self::SESSION_KEY, $items);
    }


    /**
     * Save logged-in user's cart to the database.
     */
    public function save_user_cart_to_database(int $user_id): bool
    {
        if ($user_id <= 0) {
            return false;
        }

        global $wpdb;

        $table_name = $wpdb->prefix . 'cwc_user_carts';

        $items = $this->get_cookie_items();

        $cart_data = wp_json_encode($items);

        if ($cart_data === false) {
            return false;
        }

        $result = $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table_name}
                    (user_id, cart_data, updated_at)
                VALUES (%d, %s, %s)
                ON DUPLICATE KEY UPDATE
                    cart_data = VALUES(cart_data),
                    updated_at = VALUES(updated_at)",
                $user_id,
                $cart_data,
                current_time('mysql', true)
            )
        );

        return $result !== false;
    }


    /**
     * Restore logged-in user's cart from the database.
     * Delete the database record only after the cookie is saved successfully.
     */
    public function restore_user_cart_from_database(int $user_id): bool
    {
        if ($user_id <= 0) {
            return false;
        }

        global $wpdb;

        $table_name = $wpdb->prefix . 'cwc_user_carts';

        $cart_data = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT cart_data
                FROM {$table_name}
                WHERE user_id = %d
                LIMIT 1",
                $user_id
            )
        );

        if ($cart_data === null || $cart_data === false) {
            return false;
        }

        $items = json_decode($cart_data, true);

        if (!is_array($items)) {
            return false;
        }

        $valid_items = [];

        foreach ($items as $key => $item) {
            if (
                !is_string($key) ||
                !is_array($item) ||
                empty($item['product_id']) ||
                !isset($item['quantity'])
            ) {
                return false;
            }

            $product_id = absint($item['product_id']);
            $variation_id = absint($item['variation_id'] ?? 0);
            $quantity = absint($item['quantity']);

            if (
                $product_id <= 0 ||
                $quantity <= 0 ||
                $key !== $this->generate_item_key(
                    $product_id,
                    $variation_id
                )
            ) {
                return false;
            }

            $valid_items[$key] = [
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'quantity'     => $quantity,
            ];
        }

        // Do not delete the database record if cookie saving fails.
        if (!$this->save_cookie_items($valid_items)) {
            return false;
        }

        $deleted = $wpdb->delete(
            $table_name,
            ['user_id' => $user_id],
            ['%d']
        );

        return $deleted !== false;
    }


    /**
     * Handle successful user login.
     */
    public function handle_user_login(
        string $user_login,
        \WP_User $user
    ): void {
        $this->restore_user_cart_from_database(
            (int) $user->ID
        );
    }

    /**
     * Handle user logout.
     */
    public function handle_user_logout(
        int $user_id
    ): void {
        if ($this->save_user_cart_to_database($user_id)) {
            $this->clear();
        }
    }





    /**
     * Get all cart items.
     */
    public function get_items(): array
{
    if (!$this->is_logged_in()) {
        $items = $this->session->get(self::SESSION_KEY, []);

        return is_array($items) ? $items : [];
    }

    // Clear cart after successful payment.
    $user_id = get_current_user_id();

    if (get_user_meta($user_id, '_cwc_clear_cart_after_payment', true)) {
        if ($this->clear()) {
            delete_user_meta(
                $user_id,
                '_cwc_clear_cart_after_payment'
            );
        }

        return [];
    }

    // Read logged-in user's cart.
    $items = $this->get_cookie_items();
    $valid_items = [];

    foreach ($items as $key => $item) {
        $product_id = (int) ($item['product_id'] ?? 0);
        $variation_id = (int) ($item['variation_id'] ?? 0);

        $product = get_post($product_id);

        if (
            !$product ||
            $product->post_type !== 'cwc_product' ||
            $product->post_status !== 'publish'
        ) {
            continue;
        }

        if ($variation_id > 0) {
            $variation = $this->variation_manager->get_variation(
                $variation_id
            );

            if (
                !$variation ||
                (int) $variation['parent_product_id'] !== $product_id
            ) {
                continue;
            }
        }

        $valid_items[$key] = $item;
    }

    // Save cleaned cart cookie.
    if ($valid_items !== $items) {
        $this->save_cookie_items($valid_items);
    }

    return $valid_items;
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

        return $this->save_items($items);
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

        return $this->save_items($items);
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

        return $this->save_items($items);
    }

    /**
     * Empty the cart.
     */
        public function clear(): bool
        {
            if (!$this->is_logged_in()) {
                return $this->session->delete(self::SESSION_KEY);
            }

            if (headers_sent()) {
                return false;
            }

            $cookie_options = [
                'expires'  => time() - 3600,
                'path'     => COOKIEPATH ?: '/',
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ];

            if (defined('COOKIE_DOMAIN') && COOKIE_DOMAIN !== '') {
                $cookie_options['domain'] = COOKIE_DOMAIN;
            }

            $result = setcookie(
                self::CART_COOKIE,
                '',
                $cookie_options
            );

            if ($result) {
                unset($_COOKIE[self::CART_COOKIE]);
            }

            return $result;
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
