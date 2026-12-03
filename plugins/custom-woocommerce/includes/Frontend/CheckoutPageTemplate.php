<?php

namespace CustomWooCommerce\Frontend;

defined('ABSPATH') || exit;

class CheckoutPageTemplate
{
    /**
     * Register checkout page template.
     */
    public function register_page_template(array $templates): array
    {
        $templates['cwc-checkout.php'] = __(
            'Custom WooCommerce Checkout',
            'custom-woocommerce'
        );

        return $templates;
    }

    /**
     * Load checkout page template.
     */
    public function load_page_template(string $template): string
    {
        if (
            !is_page() ||
            get_page_template_slug(get_queried_object_id()) !== 'cwc-checkout.php'
        ) {
            return $template;
        }

        $plugin_template = CWC_PLUGIN_DIR . 'templates/checkout.php';

        if (!file_exists($plugin_template)) {
            return $template;
        }

        return $plugin_template;
    }
}

