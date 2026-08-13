<?php
/**
 * Plugin Name: Obydullah Store Insights for WooCommerce
 * Author URI: https://obydullah.com
 * Plugin URI: https://obydullah.com/project/woo-intelligence-wordpress-plugin
 * Description: Obydullah Store Insights for WooCommerce — sales analytics, customer insights, inventory analysis, product performance, and smart business rules.
 * Author: obydullah
 * Text Domain: obydullah-store-insights-for-woocommerce
 * Version: 1.1.0
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WooCommerce requires at least: 8.0
 * WooCommerce tested up to: 11.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'OSIWOO_VERSION', '1.1.0' );
define( 'OSIWOO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'OSIWOO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'OSIWOO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once OSIWOO_PLUGIN_DIR . 'includes/class-loader.php';
require_once OSIWOO_PLUGIN_DIR . 'includes/class-activator.php';
require_once OSIWOO_PLUGIN_DIR . 'includes/class-deactivator.php';
require_once OSIWOO_PLUGIN_DIR . 'includes/class-obydullah-store-insights-for-woocommerce.php';
require_once OSIWOO_PLUGIN_DIR . 'includes/utils/class-helpers.php';
require_once OSIWOO_PLUGIN_DIR . 'includes/utils/class-cache.php';

register_activation_hook( __FILE__, array( 'OSIWOO_Activator', 'osiwoo_activate' ) );
register_deactivation_hook( __FILE__, array( 'OSIWOO_Deactivator', 'osiwoo_deactivate' ) );

function osiwoo(): OSIWOO_Main {
    return OSIWOO_Main::osiwoo_instance();
}

osiwoo();