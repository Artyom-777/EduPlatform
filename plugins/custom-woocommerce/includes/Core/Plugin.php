<?php

namespace CustomWooCommerce\Core;

use CustomWooCommerce\Database\Upgrader;
use CustomWooCommerce\Products\ProductPostType;
use CustomWooCommerce\Products\ProductTaxonomies;
use CustomWooCommerce\Products\ProductMeta;
use CustomWooCommerce\Products\ProductMetaBox;
use CustomWooCommerce\Products\ProductSaleScheduler;
use CustomWooCommerce\Products\ProductAdminColumns;
use CustomWooCommerce\Products\ProductSorting;
use CustomWooCommerce\Products\ProductSearch;
use CustomWooCommerce\Products\ProductAdminFilters;
use CustomWooCommerce\Products\ProductVariation;
use CustomWooCommerce\Products\ProductVariationMeta;
use CustomWooCommerce\Products\ProductVariationMetaBox;
use CustomWooCommerce\Products\ProductAttributeMetaBox;
use CustomWooCommerce\Admin\AttributeAdminPage;
use CustomWooCommerce\Admin\CommerceAdminPage;
use CustomWooCommerce\Frontend\ProductCatalogTemplate;
use CustomWooCommerce\Frontend\ProductQuickView;
use CustomWooCommerce\Cart\SessionManager;
use CustomWooCommerce\Cart\Cart;
use CustomWooCommerce\Cart\CartController;
use CustomWooCommerce\Frontend\CartPageTemplate;
use CustomWooCommerce\Frontend\CheckoutPageTemplate;
use CustomWooCommerce\Payment\PaymentController;
use CustomWooCommerce\Checkout\CheckoutController;

defined('ABSPATH') || exit;

class Plugin
{
    /**
     * Hook manager instance.
     */
    private HookManager $hook_manager;
    private AssetManager $asset_manager;
    private ?Cart $cart = null;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->hook_manager = new HookManager();
        $this->asset_manager = new AssetManager();
    }

    /**
     * Initialize plugin.
     */
    public function init(): void
    {
        Upgrader::maybe_upgrade();
    
        $this->define_hooks();
    
        $this->hook_manager->register();
    }

    /**
     * Define plugin hooks.
     */
    private function define_hooks(): void
    {
        $this->hook_manager->add_action(
            'init',
            $this,
            'load_textdomain'
        );

        $this->hook_manager->add_action(
            'init',
            new ProductPostType(),
            'register'
        );

        $this->hook_manager->add_action(
            'init',
            new ProductTaxonomies(),
            'register'
        );
    
        $this->hook_manager->add_action(
            'admin_enqueue_scripts',
            $this->asset_manager,
            'enqueue_admin_assets'
        );
    
        $this->hook_manager->add_action(
            'wp_enqueue_scripts',
            $this->asset_manager,
            'enqueue_frontend_assets'
        );

        $this->hook_manager->add_action(
            'init',
            new ProductMeta(),
            'register'
        );

        $this->hook_manager->add_action(
            'add_meta_boxes_cwc_product',
            new ProductMetaBox(),
            'register'
        );

        $this->hook_manager->add_action(
            'save_post_cwc_product',
            new ProductMetaBox(),
            'save',
            20,
            1
        );

        $this->hook_manager->add_action(
            'admin_notices',
            new ProductMetaBox(),
            'render_sku_error_notice'
        );

        $this->hook_manager->add_filter(
            'redirect_post_location',
            new ProductMetaBox(),
            'add_sku_error_to_redirect',
            10,
            2
        );

        // Schedule product sale events when product is saved.
        $this->hook_manager->add_action(
            'save_post_cwc_product',
            new ProductSaleScheduler(),
            'schedule',
            20,
            1
        );

        // Refresh product price when scheduled event runs.
        $this->hook_manager->add_action(
            'cwc_refresh_product_price',
            new ProductSaleScheduler(),
            'refresh_product_price',
            10,
            1
        );

        $product_admin_columns = new ProductAdminColumns();

        // Register custom columns.
        $this->hook_manager->add_filter(
            'manage_cwc_product_posts_columns',
            $product_admin_columns,
            'register_columns'
        );

        // Render custom column values.
        $this->hook_manager->add_action(
            'manage_cwc_product_posts_custom_column',
            $product_admin_columns,
            'render_column',
            10,
            2
        );

        $product_sorting = new ProductSorting();

        // Make Price column sortable.
        $this->hook_manager->add_filter(
            'manage_edit-cwc_product_sortable_columns',
            $product_sorting,
            'register_sortable_columns'
        );

        // Handle price sorting.
        $this->hook_manager->add_action(
            'pre_get_posts',
            $product_sorting,
            'sort_by_price'
        );

        $product_search = new ProductSearch();
        $this->hook_manager->add_filter(
            'posts_search',
            $product_search,
            'search_by_sku',
            10,
            2
        );

        $product_admin_filters = new ProductAdminFilters();

        $this->hook_manager->add_action(
            'restrict_manage_posts',
            $product_admin_filters,
            'render_stock_filter'
        );

        $this->hook_manager->add_action(
            'pre_get_posts',
            $product_admin_filters,
            'filter_products_by_stock'
        );

        $product_variation = new ProductVariation();
        $this->hook_manager->add_action(
            'init',
            $product_variation,
            'register_post_type'
        );

        $product_variation_meta = new ProductVariationMeta();
        $this->hook_manager->add_action(
            'init',
            $product_variation_meta,
            'register_meta'
        );

        $product_variation_meta_box = new ProductVariationMetaBox();
        $this->hook_manager->add_action(
            'add_meta_boxes',
            $product_variation_meta_box,
            'register'
        );

        // Register variation deletion AJAX handler.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_delete_variation',
            $product_variation_meta_box,
            'delete_variation_ajax'
        );

        $this->hook_manager->add_action(
            'admin_post_cwc_create_variation',
            $product_variation_meta_box,
            'create_variation'
        );
        
        $this->hook_manager->add_action(
            'admin_notices',
            $product_variation_meta_box,
            'render_variation_notice'
        );

        $product_attribute_meta_box = new ProductAttributeMetaBox();
        $this->hook_manager->add_action(
            'save_post_cwc_product',
            $product_attribute_meta_box,
            'save',
            10,
            1
        );

        $attribute_admin_page = new AttributeAdminPage();

        $this->hook_manager->add_action(
            'admin_menu',
            $attribute_admin_page,
            'register_menu'
        );
        
        $this->hook_manager->add_action(
            'admin_post_cwc_create_attribute',
            $attribute_admin_page,
            'create_attribute'
        );

        $this->hook_manager->add_action(
            'admin_post_cwc_create_attribute_term',
            $attribute_admin_page,
            'create_term'
        );

        $commerce_admin_page = new CommerceAdminPage();
        $this->hook_manager->add_action(
            'admin_menu',
            $commerce_admin_page,
            'register_menu'
        );

      
        $product_catalog_template = new ProductCatalogTemplate();

        // Register Product Catalog page template.
        $this->hook_manager->add_filter(
            'theme_page_templates',
            $product_catalog_template,
            'register_page_template'
        );

        // Load Product Catalog template.
        $this->hook_manager->add_filter(
            'template_include',
            $product_catalog_template,
            'load_page_template'
        );

        // Initialize Cart session.
        $session_manager = new SessionManager();

        $this->hook_manager->add_action(
            'init',
            $session_manager,
            'initialize',
            1
        );

        // Create Cart instance.
        $this->cart = new Cart($session_manager);


        // Save and restore logged-in user's cart.
        $this->hook_manager->add_action(
            'wp_login',
            $this->cart,
            'handle_user_login',
            10,
            2
        );

        $this->hook_manager->add_action(
            'wp_logout',
            $this->cart,
            'handle_user_logout',
            10,
            1
        );


        // Initialize Cart page template only after Cart exists.
        $cart_page_template = new CartPageTemplate($this->cart);

        // Register Cart page template.
        $this->hook_manager->add_filter(
            'theme_page_templates',
            $cart_page_template,
            'register_page_template'
        );

        // Load Cart page template.
        $this->hook_manager->add_filter(
            'template_include',
            $cart_page_template,
            'load_page_template'
        );

        $checkout_template = new CheckoutPageTemplate();
        add_filter(
            'theme_page_templates',
            [$checkout_template, 'register_page_template']
        );

        add_filter(
            'template_include',
            [$checkout_template, 'load_page_template']
        );

        $thank_you_template = new \CustomWooCommerce\Frontend\ThankYouPageTemplate();
        add_filter(
            'theme_page_templates',
            [$thank_you_template, 'register_page_template']
        );

        add_filter(
            'template_include',
            [$thank_you_template, 'load_page_template']
        );

        // Initialize Cart Controller.
        $cart_controller = new CartController($this->cart);

        // Initialize Payment Controller.
        $payment_controller = new PaymentController($this->cart);

        // Initialize Stripe Webhook Controller.
        $webhook_controller = new \CustomWooCommerce\Payment\StripeWebhookController();

        $this->hook_manager->add_action(
            'rest_api_init',
            $webhook_controller,
            'register_route'
        );

        // Initialize Checkout Controller.
        $checkout_controller = new CheckoutController($this->cart);

        // Create order from checkout form.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_create_order',
            $checkout_controller,
            'create_order'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_create_order',
            $checkout_controller,
            'create_order'
        );

        // Check order payment status.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_check_order_status',
            $checkout_controller,
            'check_order_status'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_check_order_status',
            $checkout_controller,
            'check_order_status'
        );

        // Create Stripe PaymentIntent.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_create_payment_intent',
            $payment_controller,
            'create_payment_intent'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_create_payment_intent',
            $payment_controller,
            'create_payment_intent'
        );

        // Add to Cart.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_add_to_cart',
            $cart_controller,
            'add_to_cart'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_add_to_cart',
            $cart_controller,
            'add_to_cart'
        );

        // Update Cart.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_update_cart',
            $cart_controller,
            'update_cart'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_update_cart',
            $cart_controller,
            'update_cart'
        );

        // Remove Cart Item.
        $this->hook_manager->add_action(
            'wp_ajax_cwc_remove_from_cart',
            $cart_controller,
            'remove_from_cart'
        );

        $this->hook_manager->add_action(
            'wp_ajax_nopriv_cwc_remove_from_cart',
            $cart_controller,
            'remove_from_cart'
        );

        $this->hook_manager->add_action(
            'before_delete_post',
            new ProductVariation(),
            'delete_product_variations',
            10,
            2
        );

        new ProductQuickView();


    }

    /**
     * Load translations.
     */
    public function load_textdomain(): void
    {
        load_plugin_textdomain(
            'custom-woocommerce',
            false,
            dirname(CWC_PLUGIN_BASENAME) . '/languages'
        );
    }
}
