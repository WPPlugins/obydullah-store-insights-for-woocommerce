<?php
/**
 * REST API route registration and handlers.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_REST_API {

    private const NAMESPACE = 'obydullah-store-insights-for-woocommerce/v1';

    public function osiwoo_register_routes(): void {
        $endpoints = array(
            'sales-summary'        => array( 'method' => 'GET', 'callback' => 'osiwoo_get_sales_summary' ),
            'sales-trend'          => array( 'method' => 'GET', 'callback' => 'osiwoo_get_sales_trend' ),
            'sales-comparison'     => array( 'method' => 'GET', 'callback' => 'osiwoo_get_sales_comparison' ),
            'sales-by-category'    => array( 'method' => 'GET', 'callback' => 'osiwoo_get_sales_by_category' ),
            'sales-by-payment'     => array( 'method' => 'GET', 'callback' => 'osiwoo_get_sales_by_payment' ),
            'customer-segments'    => array( 'method' => 'GET', 'callback' => 'osiwoo_get_customer_segments' ),
            'customer-ltv'         => array( 'method' => 'GET', 'callback' => 'osiwoo_get_customer_ltv' ),
            'customer-cohort'      => array( 'method' => 'GET', 'callback' => 'osiwoo_get_customer_cohort' ),
            'customer-geography'   => array( 'method' => 'GET', 'callback' => 'osiwoo_get_customer_geography' ),
            'inventory-status'     => array( 'method' => 'GET', 'callback' => 'osiwoo_get_inventory_status' ),
            'inventory-reorder'    => array( 'method' => 'GET', 'callback' => 'osiwoo_get_inventory_reorder' ),
            'inventory-dead-stock' => array( 'method' => 'GET', 'callback' => 'osiwoo_get_inventory_dead_stock' ),
            'inventory-velocity'   => array( 'method' => 'GET', 'callback' => 'osiwoo_get_inventory_velocity' ),
            'product-performance'  => array( 'method' => 'GET', 'callback' => 'osiwoo_get_product_performance' ),
            'product-abc'          => array( 'method' => 'GET', 'callback' => 'osiwoo_get_product_abc' ),
            'product-cross-sell'   => array( 'method' => 'GET', 'callback' => 'osiwoo_get_product_cross_sell' ),
            'product-margins'      => array( 'method' => 'GET', 'callback' => 'osiwoo_get_product_margins' ),
            'business-insights'    => array( 'method' => 'GET', 'callback' => 'osiwoo_get_business_insights' ),
            'export/(?P<report>[a-z-]+)' => array( 'method' => 'GET', 'callback' => 'osiwoo_export_report' ),
        );

        foreach ( $endpoints as $endpoint => $config ) {
            register_rest_route(
                self::NAMESPACE,
                '/' . $endpoint,
                array(
                    'methods'             => $config['method'],
                    'callback'            => array( $this, $config['callback'] ),
                    'permission_callback' => array( $this, 'osiwoo_check_permission' ),
                    'args'                => $this->osiwoo_get_default_args(),
                )
            );
        }
    }

    public function osiwoo_check_permission(): bool {
        return current_user_can( 'manage_woocommerce' );
    }

    private function osiwoo_get_range( WP_REST_Request $request ): array {
        $from = $request->get_param( 'date_from' );
        $to   = $request->get_param( 'date_to' );
        $period = $request->get_param( 'period' );

        if ( $from && $to ) {
            return array(
                'from' => sanitize_text_field( wp_unslash( $from ) ),
                'to'   => sanitize_text_field( wp_unslash( $to ) ),
            );
        }

        if ( $period ) {
            return OSIWOO_Helpers::osiwoo_get_date_range( sanitize_text_field( wp_unslash( $period ) ) );
        }

        return OSIWOO_Helpers::osiwoo_get_date_range( '30d' );
    }

    private function osiwoo_get_default_args(): array {
        return array(
            'date_from' => array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function ( $param ) {
                    return empty( $param ) || strtotime( $param ) !== false;
                },
            ),
            'date_to' => array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function ( $param ) {
                    return empty( $param ) || strtotime( $param ) !== false;
                },
            ),
            'period' => array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function ( $param ) {
                    return in_array( $param, array( 'today', '7d', '30d', '90d', 'this_month', 'last_month', 'this_year' ), true );
                },
            ),
        );
    }

    /* ----------------------------------------------------------------
     * Sales Endpoints
     * --------------------------------------------------------------- */

    public function osiwoo_get_sales_summary( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Sales_Analytics::osiwoo_get_summary( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_sales_trend( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Sales_Analytics::osiwoo_get_trend( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_sales_comparison( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Sales_Analytics::osiwoo_get_comparison( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_sales_by_category( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Sales_Analytics::osiwoo_get_by_category( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_sales_by_payment( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Sales_Analytics::osiwoo_get_by_payment( $range );
        return new WP_REST_Response( $data, 200 );
    }

    /* ----------------------------------------------------------------
     * Customer Endpoints
     * --------------------------------------------------------------- */

    public function osiwoo_get_customer_segments( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Customer_Analytics::osiwoo_get_segments( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_customer_ltv( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Customer_Analytics::osiwoo_get_ltv( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_customer_cohort( WP_REST_Request $request ): WP_REST_Response {
        $data = OSIWOO_Customer_Analytics::osiwoo_get_cohort();
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_customer_geography( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Customer_Analytics::osiwoo_get_geography( $range );
        return new WP_REST_Response( $data, 200 );
    }

    /* ----------------------------------------------------------------
     * Inventory Endpoints
     * --------------------------------------------------------------- */

    public function osiwoo_get_inventory_status( WP_REST_Request $request ): WP_REST_Response {
        $data = OSIWOO_Inventory_Analytics::osiwoo_get_status();
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_inventory_reorder( WP_REST_Request $request ): WP_REST_Response {
        $threshold = $request->get_param( 'threshold_days' );
        $threshold = $threshold ? absint( $threshold ) : (int) get_option( 'osiwoo_low_stock_days', 14 );
        $data = OSIWOO_Inventory_Analytics::osiwoo_get_reorder_alerts( $threshold );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_inventory_dead_stock( WP_REST_Request $request ): WP_REST_Response {
        $days = $request->get_param( 'days' );
        $days = $days ? absint( $days ) : (int) get_option( 'osiwoo_dead_stock_days', 60 );
        $data = OSIWOO_Inventory_Analytics::osiwoo_get_dead_stock( $days );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_inventory_velocity( WP_REST_Request $request ): WP_REST_Response {
        $range      = $this->osiwoo_get_range( $request );
        $product_id = $request->get_param( 'product_id' );
        $data       = OSIWOO_Inventory_Analytics::osiwoo_get_velocity( $range, $product_id ? absint( $product_id ) : 0 );
        return new WP_REST_Response( $data, 200 );
    }

    /* ----------------------------------------------------------------
     * Product Endpoints
     * --------------------------------------------------------------- */

    public function osiwoo_get_product_performance( WP_REST_Request $request ): WP_REST_Response {
        $range   = $this->osiwoo_get_range( $request );
        $sort_by = $request->get_param( 'sort_by' ) ?: 'revenue';
        $order   = $request->get_param( 'order' ) ?: 'desc';
        $data    = OSIWOO_Product_Analytics::osiwoo_get_performance( $range, sanitize_text_field( wp_unslash( $sort_by ) ), sanitize_text_field( wp_unslash( $order ) ) );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_product_abc( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Product_Analytics::osiwoo_get_abc_classification( $range );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_product_cross_sell( WP_REST_Request $request ): WP_REST_Response {
        $product_id = $request->get_param( 'product_id' );
        $limit      = $request->get_param( 'limit' ) ? absint( $request->get_param( 'limit' ) ) : 20;
        $data       = OSIWOO_Product_Analytics::osiwoo_get_cross_sell( $product_id ? absint( $product_id ) : 0, $limit );
        return new WP_REST_Response( $data, 200 );
    }

    public function osiwoo_get_product_margins( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Product_Analytics::osiwoo_get_margins( $range );
        return new WP_REST_Response( $data, 200 );
    }

    /* ----------------------------------------------------------------
     * Business Insights
     * --------------------------------------------------------------- */

    public function osiwoo_get_business_insights( WP_REST_Request $request ): WP_REST_Response {
        $range = $this->osiwoo_get_range( $request );
        $data  = OSIWOO_Business_Rules::osiwoo_evaluate_all( $range );
        return new WP_REST_Response( $data, 200 );
    }

    /* ----------------------------------------------------------------
     * Export
     * --------------------------------------------------------------- */

    public function osiwoo_export_report( WP_REST_Request $request ): void {
        $report = $request->get_param( 'report' );
        $range  = $this->osiwoo_get_range( $request );

        $reports_instance = new OSIWOO_Reports();
        $reports_instance->osiwoo_generate_csv( $report, array(
            'date_from' => $range['from'],
            'date_to'   => $range['to'],
        ) );
    }
}
