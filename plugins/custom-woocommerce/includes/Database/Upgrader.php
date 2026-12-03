<?php

namespace CustomWooCommerce\Database;

defined('ABSPATH') || exit;

class Upgrader
{
    /**
     * Check whether database upgrade is required.
     */
    public static function maybe_upgrade(): void
    {
        $installed_version = get_option(
            'cwc_db_version',
            '0.0.0'
        );

        if (
            version_compare(
                $installed_version,
                CWC_DB_VERSION,
                '>='
            )
        ) {
            return;
        }

        self::run_upgrade();
    }

    /**
     * Run database upgrade.
     */

     private static function run_upgrade(): void
     {
         if (!self::migrate_orders_table()) {
             return;
         }
     
         if (!self::migrate_session_key_column()) {
             return;
         }
     
         Installer::install();
     }
     

    private static function migrate_orders_table(): bool
    {
        global $wpdb;
    
        $orders_table = $wpdb->prefix . 'cwc_orders';
    
        // Check whether the orders table exists.
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $orders_table
            )
        );
    
        if ($table_exists !== $orders_table) {
            return true;
        }
    
        $columns = [
            'billing_first_name',
            'billing_last_name',
            'billing_company',
            'billing_country',
            'billing_address',
            'billing_city',
            'billing_state',
            'billing_postcode',
            'billing_phone',
            'billing_email',
            'shipping_first_name',
            'shipping_last_name',
            'shipping_company',
            'shipping_country',
            'shipping_address',
            'shipping_city',
            'shipping_state',
            'shipping_postcode',
        ];
    
        foreach ($columns as $column) {
            $column_exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SHOW COLUMNS FROM {$orders_table} LIKE %s",
                    $column
                )
            );
    
            if ($column_exists === null) {
                continue;
            }
    
            $result = $wpdb->query(
                "ALTER TABLE {$orders_table} DROP COLUMN `{$column}`"
            );
    
            if ($result === false) {
                return false;
            }
        }
    
        return true;
    }

    private static function migrate_session_key_column(): bool
    {
        global $wpdb;

        $orders_table = $wpdb->prefix . 'cwc_orders';

        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $orders_table
            )
        );

        if ($table_exists !== $orders_table) {
            return true;
        }

        $column_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SHOW COLUMNS FROM {$orders_table} LIKE %s",
                'session_key'
            )
        );

        if ($column_exists !== null) {
            return true;
        }

        $result = $wpdb->query(
            "ALTER TABLE {$orders_table}
            ADD COLUMN session_key varchar(191) DEFAULT NULL"
        );

        return $result !== false;
    }

}
