<?php

namespace CustomWooCommerce\Core;

defined('ABSPATH') || exit;

class AssetManager
{
    /**
     * Enqueue admin assets.
     */
   /**
     * Enqueue admin assets.
     */
    public function enqueue_admin_assets(string $hook_suffix): void
    {
        $screen = get_current_screen();

        // Load assets on Custom WooCommerce pages
        // and product editing screens.
        if (
            !str_contains($hook_suffix, 'cwc-') &&
            (!$screen || $screen->post_type !== 'cwc_product')
        ) {
            return;
        }

        // Load WordPress Media Library on product editing screens.
        if ($screen && $screen->post_type === 'cwc_product') {
            wp_enqueue_media();
        }

        wp_enqueue_style(
            'cwc-admin',
            CWC_PLUGIN_URL . 'assets/css/admin.css',
            [],
            CWC_VERSION
        );

        wp_enqueue_script(      
            'cwc-admin',
            CWC_PLUGIN_URL . 'assets/js/admin.js',
            [],
            CWC_VERSION,
            true
        );
        
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_frontend_assets(): void
    {
        // Product Catalog page.
        $is_product_catalog_page = (
            is_page() &&
            get_page_template_slug(get_queried_object_id()) === 'cwc-product-catalog.php'
        );
    
        // Cart page.
        $is_cart_page = (
            is_page() &&
            get_page_template_slug(get_queried_object_id()) === 'cwc-cart.php'
        );
    
        // Load assets only on supported pages.
        if (
            !is_singular('cwc_product') &&
            !$is_product_catalog_page &&
            !$is_cart_page
        ) {
            return;
        }
    
        wp_enqueue_style(
            'cwc-frontend',
            CWC_PLUGIN_URL . 'assets/css/frontend.css',
            [],
            CWC_VERSION
        );

        wp_enqueue_script(
            'cwc-frontend',
            CWC_PLUGIN_URL . 'assets/js/frontend.js',
            [],
            CWC_VERSION,
            true
        );
        
        wp_enqueue_script(
            'cwc-cart',
            CWC_PLUGIN_URL . 'assets/js/cart.js',
            ['cwc-frontend'],
            CWC_VERSION,
            true
        );

        wp_localize_script('cwc-frontend', 'cwcCart', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cwc_add_to_cart'),
            'updateNonce' => wp_create_nonce('cwc_update_cart'),
            'removeNonce' => wp_create_nonce('cwc_remove_from_cart'),
        ]);

        wp_localize_script(
            'cwc-frontend',
            'cwcQuickView',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('cwc_quick_view'),
            ]
        );
    }
}
