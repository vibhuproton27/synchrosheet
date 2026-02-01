<?php
/**
 * Plugin Name: WC Sheets Sync
 * Plugin URI: https://github.com/yourusername/wc-sheets-sync
 * Description: Two-way sync between WooCommerce orders and Google Sheets
 * Version: 0.1.0
 * Author: Your Name
 * Text Domain: wc-sheets-sync
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * WC tested up to: 9.4
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) exit;

// Check WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

// Plugin constants
define('WC_SHEETS_SYNC_VERSION', '0.1.0');
define('WC_SHEETS_SYNC_PATH', plugin_dir_path(__FILE__));

// Simple test to confirm plugin loads
add_action('admin_menu', function() {
    add_menu_page(
        'WC Sheets Sync',
        'Sheets Sync',
        'manage_options',
        'wc-sheets-sync',
        function() {
            echo '<div class="wrap"><h1>WC Sheets Sync</h1><p>Plugin loaded successfully! ✅</p></div>';
        },
        'dashicons-update'
    );
});
