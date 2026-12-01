<?php

namespace CustomWooCommerce\Frontend;

defined('ABSPATH') || exit;

class ProductCatalogTemplate
{
    /**
     * Register the Product Catalog page template.
     */
    public function register_page_template(array $templates): array
    {
        $templates['cwc-product-catalog.php'] = __(
            'Custom WooCommerce Products',
            'custom-woocommerce'
        );

        return $templates;
    }

    /**
     * Load the plugin page template.
     */
    public function load_page_template(string $template): string
    {
        if (
            !is_page() ||
            get_page_template_slug() !== 'cwc-product-catalog.php'
        ) {
            return $template;
        }

        $plugin_template = CWC_PLUGIN_DIR . 'templates/page-products.php';

        if (file_exists($plugin_template)) {
            return $plugin_template;
        }

        return $template;
    }
}

