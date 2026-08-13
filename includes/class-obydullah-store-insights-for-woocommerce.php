<?php
/**
 * Main plugin class (Singleton).
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Main {

    private static ?OSIWOO_Main $instance = null;

    public OSIWOO_Loader $loader;

    public static function osiwoo_instance(): OSIWOO_Main {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->loader = new OSIWOO_Loader();
        $this->osiwoo_check_dependencies();
        $this->osiwoo_load_dependencies();
        $this->osiwoo_define_hooks();
    }

    private function osiwoo_check_dependencies(): void {
        add_action( 'admin_notices', array( $this, 'osiwoo_missing_wc_notice' ) );
        add_action( 'plugins_loaded', array( $this, 'osiwoo_verify_wc' ), 5 );
    }

    public function osiwoo_missing_wc_notice(): void {
        if ( ! class_exists( 'WooCommerce' ) ) {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__( 'Obydullah Store Insights for WooCommerce requires WooCommerce to be installed and active.', 'obydullah-store-insights-for-woocommerce' )
            );
        }
    }

    public function osiwoo_verify_wc(): void {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }
        remove_action( 'admin_notices', array( $this, 'osiwoo_missing_wc_notice' ) );
        $this->loader->osiwoo_run();
    }

    private function osiwoo_load_dependencies(): void {
        $analytics_dir = OSIWOO_PLUGIN_DIR . 'includes/analytics/';
        require_once $analytics_dir . 'class-sales-analytics.php';
        require_once $analytics_dir . 'class-customer-analytics.php';
        require_once $analytics_dir . 'class-inventory-analytics.php';
        require_once $analytics_dir . 'class-product-analytics.php';
        require_once $analytics_dir . 'class-business-rules.php';

        $admin_dir = OSIWOO_PLUGIN_DIR . 'includes/admin/';
        require_once $admin_dir . 'class-admin-page.php';
        require_once $admin_dir . 'class-dashboard.php';
        require_once $admin_dir . 'class-settings.php';
        require_once $admin_dir . 'class-reports.php';

        require_once OSIWOO_PLUGIN_DIR . 'includes/api/class-rest-api.php';
    }

    private function osiwoo_define_hooks(): void {
        $admin_page = new OSIWOO_Admin_Page();
        $dashboard  = new OSIWOO_Dashboard();
        $settings   = new OSIWOO_Settings();
        $reports    = new OSIWOO_Reports();
        $rest_api   = new OSIWOO_REST_API();

        $this->loader->osiwoo_add_action( 'admin_menu', $admin_page, 'osiwoo_register_menu' );
        $this->loader->osiwoo_add_action( 'admin_enqueue_scripts', $admin_page, 'osiwoo_enqueue_assets' );
        $this->loader->osiwoo_add_action( 'rest_api_init', $rest_api, 'osiwoo_register_routes' );
        $this->loader->osiwoo_add_action( 'admin_init', $settings, 'osiwoo_register_settings' );
        $this->loader->osiwoo_add_action( 'woocommerce_order_status_changed', 'OSIWOO_Cache', 'osiwoo_invalidate_all' );
        $this->loader->osiwoo_add_action( 'woocommerce_update_product', 'OSIWOO_Cache', 'osiwoo_invalidate_inventory' );

        if ( defined( 'ACTION_SCHEDULER_VERSION' ) ) {
            $this->loader->osiwoo_add_action( 'osiwoo_cache_warm', 'OSIWOO_Cache', 'osiwoo_warm_cache' );
        }
    }
}
