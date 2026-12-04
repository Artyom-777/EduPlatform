<?php

namespace CustomWooCommerce\Database;

defined('ABSPATH') || exit;

class Tables
{
    /**
     * Get database table definitions.
     */
    public static function get_tables(): array
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sessions_table = $wpdb->prefix . 'cwc_sessions';
        $attributes_table = $wpdb->prefix . 'cwc_attributes';
        $attribute_terms_table = $wpdb->prefix . 'cwc_attribute_terms';
        $orders_table = $wpdb->prefix . 'cwc_orders';
        $order_items_table = $wpdb->prefix . 'cwc_order_items';
        $order_transactions_table = $wpdb->prefix . 'cwc_order_transactions';
        $orders_meta_table = $wpdb->prefix . 'cwc_orders_meta';
        $stripe_events_table = $wpdb->prefix . 'cwc_stripe_events';
        $user_carts_table = $wpdb->prefix . 'cwc_user_carts';

        return [

            // Sessions table.
            'sessions' => "
                CREATE TABLE {$sessions_table} (
                    session_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    session_key varchar(191) NOT NULL,
                    session_value longtext NOT NULL,
                    session_expiry bigint(20) unsigned NOT NULL,
                    PRIMARY KEY  (session_id),
                    UNIQUE KEY session_key (session_key),
                    KEY session_expiry (session_expiry)
                ) $charset_collate;
            ",

            // Logged-in user carts.
                'user_carts' => "
                CREATE TABLE {$user_carts_table} (
                    cart_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    user_id bigint(20) unsigned NOT NULL,
                    cart_data longtext NOT NULL,
                    updated_at datetime NOT NULL,
                    PRIMARY KEY  (cart_id),
                    UNIQUE KEY user_id (user_id)
                ) $charset_collate;
                ",

            // Global product attributes.
            'attributes' => "
                CREATE TABLE {$attributes_table} (
                    attribute_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    attribute_name varchar(200) NOT NULL,
                    attribute_label varchar(200) NOT NULL,
                    attribute_order int(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY  (attribute_id),
                    UNIQUE KEY attribute_name (attribute_name)
                ) $charset_collate;
            ",

            // Attribute options / terms.
            'attribute_terms' => "
                CREATE TABLE {$attribute_terms_table} (
                    term_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    attribute_id bigint(20) unsigned NOT NULL,
                    name varchar(200) NOT NULL,
                    slug varchar(200) NOT NULL,
                    term_order int(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY  (term_id),
                    UNIQUE KEY attribute_slug (attribute_id, slug),
                    KEY attribute_id (attribute_id)
                ) $charset_collate;
            ",

          // Orders table.
        'orders' => "
        CREATE TABLE {$orders_table} (
            order_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_number varchar(50) NOT NULL,
            user_id bigint(20) unsigned DEFAULT NULL,
            customer_email varchar(191) NOT NULL,

            payment_method varchar(50) NOT NULL,
            payment_status varchar(30) NOT NULL DEFAULT 'pending',
            stripe_payment_intent_id varchar(191) DEFAULT NULL,
            session_key varchar(191) DEFAULT NULL,

            currency varchar(10) NOT NULL DEFAULT 'USD',

            subtotal decimal(20,6) NOT NULL DEFAULT 0.000000,
            discount_total decimal(20,6) NOT NULL DEFAULT 0.000000,
            total_after_discount decimal(20,6) NOT NULL DEFAULT 0.000000,
            order_total decimal(20,6) NOT NULL DEFAULT 0.000000,

            created_at datetime NOT NULL,
            paid_at datetime DEFAULT NULL,

            PRIMARY KEY  (order_id),
            UNIQUE KEY order_number (order_number),
            KEY user_id (user_id),
            KEY customer_email (customer_email),
            KEY payment_status (payment_status),
            KEY stripe_payment_intent_id (stripe_payment_intent_id),
            KEY session_key (session_key)
        ) $charset_collate;
        ",
            // Order items table.
            'order_items' => "
            CREATE TABLE {$order_items_table} (
                order_item_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                order_id bigint(20) unsigned NOT NULL,
                product_id bigint(20) unsigned NOT NULL,
                variation_id bigint(20) unsigned DEFAULT NULL,
                product_name varchar(255) NOT NULL,
                quantity int(10) unsigned NOT NULL DEFAULT 1,
                regular_price decimal(20,6) NOT NULL DEFAULT 0.000000,
                sale_price decimal(20,6) DEFAULT NULL,
                discount_amount decimal(20,6) NOT NULL DEFAULT 0.000000,
                line_total decimal(20,6) NOT NULL DEFAULT 0.000000,

                PRIMARY KEY  (order_item_id),
                KEY order_id (order_id),
                KEY product_id (product_id),
                KEY variation_id (variation_id)
            ) $charset_collate;
            ",

            // Order transactions table.
            'order_transactions' => "
            CREATE TABLE {$order_transactions_table} (
                transaction_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                order_id bigint(20) unsigned NOT NULL,
                payment_method varchar(50) NOT NULL,
                transaction_type varchar(30) NOT NULL DEFAULT 'payment',
                transaction_status varchar(30) NOT NULL DEFAULT 'pending',
                transaction_amount decimal(20,6) NOT NULL DEFAULT 0.000000,
                currency varchar(10) NOT NULL DEFAULT 'USD',
                gateway_transaction_id varchar(191) DEFAULT NULL,
                gateway_response longtext DEFAULT NULL,
                created_at datetime NOT NULL,

                PRIMARY KEY  (transaction_id),
                KEY order_id (order_id),
                KEY gateway_transaction_id (gateway_transaction_id)
            ) $charset_collate;
            ",

            // Order meta table.
            'orders_meta' => "
            CREATE TABLE {$orders_meta_table} (
                meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                order_id bigint(20) unsigned NOT NULL,
                meta_key varchar(255) NOT NULL,
                meta_value longtext DEFAULT NULL,

                PRIMARY KEY  (meta_id),
                KEY order_id (order_id),
                KEY meta_key (meta_key)
            ) $charset_collate;
            ",

            // Stripe webhook events table.
            'stripe_events' => "
            CREATE TABLE {$stripe_events_table} (
                event_id varchar(191) NOT NULL,
                event_type varchar(100) NOT NULL,
                payment_intent_id varchar(191) DEFAULT NULL,
                processing_status varchar(20) NOT NULL DEFAULT 'processing',
                received_at datetime NOT NULL,
                processed_at datetime DEFAULT NULL,

                PRIMARY KEY  (event_id),
                KEY payment_intent_id (payment_intent_id),
                KEY processing_status (processing_status)
            ) $charset_collate;
            ",
        ];
    }
}

