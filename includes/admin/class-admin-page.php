<?php
/**
 * Admin menu and asset enqueuing.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Admin_Page {

    public function osiwoo_register_menu(): void {
        add_submenu_page(
            'woocommerce',
            __( 'Obydullah Store Insights for WooCommerce', 'obydullah-store-insights-for-woocommerce' ),
            __( 'Store Insights', 'obydullah-store-insights-for-woocommerce' ),
            'manage_woocommerce',
            'obydullah-store-insights-for-woocommerce',
            array( $this, 'osiwoo_render_page' )
        );
    }

    public function osiwoo_render_page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'obydullah-store-insights-for-woocommerce' ) );
        }

        $nonce = sanitize_text_field( wp_unslash( $_GET['_osiwoo_nonce'] ?? '' ) );
        if ( ! wp_verify_nonce( $nonce, 'osiwoo_tab_nonce' ) ) {
            $active_tab = 'overview';
        } else {
            $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'overview';
        }

        $allowed_tabs = array( 'overview', 'sales', 'customers', 'inventory', 'products', 'insights' );
        if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
            $active_tab = 'overview';
        }

        include OSIWOO_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }

    public function osiwoo_enqueue_assets( string $hook ): void {
        if ( 'woocommerce_page_obydullah-store-insights-for-woocommerce' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'osiwoo-admin',
            OSIWOO_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            OSIWOO_VERSION
        );

        wp_enqueue_script(
            'osiwoo-chart-js',
            OSIWOO_PLUGIN_URL . 'assets/js/vendor/chart.min.js',
            array(),
            '4.5.1',
            true
        );

        $js_files = array(
            'utils'        => array(),
            'filters'      => array(),
            'sales-chart'  => array( 'osiwoo-chart-js', 'osiwoo-utils' ),
            'customer-chart' => array( 'osiwoo-chart-js', 'osiwoo-utils' ),
            'inventory-chart' => array( 'osiwoo-chart-js', 'osiwoo-utils' ),
            'product-chart' => array( 'osiwoo-chart-js', 'osiwoo-utils' ),
            'dashboard'    => array( 'osiwoo-chart-js', 'osiwoo-utils', 'osiwoo-filters', 'osiwoo-sales-chart', 'osiwoo-customer-chart', 'osiwoo-inventory-chart', 'osiwoo-product-chart' ),
        );

        foreach ( $js_files as $name => $deps ) {
            wp_enqueue_script(
                'osiwoo-' . $name,
                OSIWOO_PLUGIN_URL . 'assets/js/' . ( in_array( $name, array( 'sales-chart', 'customer-chart', 'inventory-chart', 'product-chart' ), true ) ? 'charts/' : '' ) . $name . '.js',
                $deps,
                OSIWOO_VERSION,
                true
            );
        }

        wp_localize_script(
            'osiwoo-dashboard',
            'osiwooSettings',
            array(
                'restUrl'       => esc_url_raw( rest_url( 'obydullah-store-insights-for-woocommerce/v1/' ) ),
                'nonce'         => wp_create_nonce( 'wp_rest' ),
                'currency'      => get_woocommerce_currency_symbol(),
                'currencyCode'  => get_woocommerce_currency(),
                'dateFormat'    => get_option( 'date_format', 'Y-m-d' ),
                'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
                'i18n'          => array(
                    'loading'    => __( 'Loading...', 'obydullah-store-insights-for-woocommerce' ),
                    'noData'     => __( 'No data available for this period.', 'obydullah-store-insights-for-woocommerce' ),
                    'exportCsv'  => __( 'Export CSV', 'obydullah-store-insights-for-woocommerce' ),
                    'refresh'    => __( 'Refresh Data', 'obydullah-store-insights-for-woocommerce' ),
                ),
            )
        );
    }
}
