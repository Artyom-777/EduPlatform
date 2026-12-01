<?php

namespace CustomWooCommerce\Admin;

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
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Orders', 'custom-woocommerce') . '</h1>';
        echo '</div>';
    }
}
