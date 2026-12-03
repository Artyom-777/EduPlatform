<?php

namespace CustomWooCommerce\Frontend;

defined('ABSPATH') || exit;

class ThankYouPageTemplate
{
    /**
     * Register thank you page template.
     */
    public function register_page_template(array $templates): array
    {
        $templates['cwc-thank-you.php'] = __(
            'Custom WooCommerce Thank You',
            'custom-woocommerce'
        );

        return $templates;
    }

    /**
     * Load thank you page template.
     */
    public function load_page_template(string $template): string
    {
        if (
            !is_page() ||
            get_page_template_slug(get_queried_object_id()) !== 'cwc-thank-you.php'
        ) {
            return $template;
        }

        $plugin_template = CWC_PLUGIN_DIR . 'templates/thank-you.php';

        if (!file_exists($plugin_template)) {
            return $template;
        }

        return $plugin_template;
    }
}
