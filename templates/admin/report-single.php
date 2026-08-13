<?php
/**
 * Single report template.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

if ( ! current_user_can( 'manage_woocommerce' ) ) {
    wp_die( esc_html__( 'You do not have sufficient permissions.', 'obydullah-store-insights-for-woocommerce' ) );
}

$osiwoo_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
if ( ! wp_verify_nonce( $osiwoo_nonce, 'wp_rest' ) ) {
   wp_die( esc_html__( 'Security check failed.', 'obydullah-store-insights-for-woocommerce' ) );
}

$osiwoo_report_type = isset( $_GET['report'] ) ? sanitize_text_field( wp_unslash( $_GET['report'] ) ) : '';
?>
<div class="wrap osiwoo-wrap">
    <h1 class="osiwoo-page-title">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=obydullah-store-insights-for-woocommerce' ) ); ?>"
            class="osiwoo-back-link">&larr;</a>
        <?php echo esc_html( ucfirst( $osiwoo_report_type ) ); ?>
        <?php esc_html_e( 'Report', 'obydullah-store-insights-for-woocommerce' ); ?>
    </h1>

    <div class="osiwoo-filters">
        <div class="osiwoo-filter-group">
            <label
                for="osiwoo-date-range"><?php esc_html_e( 'Period:', 'obydullah-store-insights-for-woocommerce' ); ?></label>
            <select id="osiwoo-date-range" class="osiwoo-select">
                <option value="7d"><?php esc_html_e( 'Last 7 days', 'obydullah-store-insights-for-woocommerce' ); ?>
                </option>
                <option value="30d" selected>
                    <?php esc_html_e( 'Last 30 days', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="90d"><?php esc_html_e( 'Last 90 days', 'obydullah-store-insights-for-woocommerce' ); ?>
                </option>
                <option value="this_year">
                    <?php esc_html_e( 'This year', 'obydullah-store-insights-for-woocommerce' ); ?></option>
            </select>
        </div>
    </div>

    <div class="osiwoo-chart-container osiwoo-chart-full">
        <canvas id="osiwoo-report-chart"></canvas>
    </div>

    <div id="osiwoo-report-table" class="osiwoo-table-wrapper"></div>
</div>