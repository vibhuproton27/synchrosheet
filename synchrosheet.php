<?php
/**
 * Plugin Name: SynchroSheet
 * Plugin URI: https://github.com/yourusername/synchrosheet
 * Description: Two-way sync between WooCommerce orders and Google Sheets
 * Version: 0.1.0
 * Author: Your Name
 * Text Domain: synchrosheet
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * WC tested up to: 9.4
 * License: GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check WooCommerce is active.
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
	return;
}

// Plugin constants.
define( 'SYNCHROSHEET_VERSION', '0.1.0' );
define( 'SYNCHROSHEET_PATH', plugin_dir_path( __FILE__ ) );

// Load admin class.
require_once SYNCHROSHEET_PATH . 'includes/class-synchrosheet-admin.php';

// Initialize admin (only in admin context).
if ( is_admin() ) {
	SynchroSheet_Admin::instance();
}
