<?php
/**
 * Dashboard template.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

$osiwoo_tabs = array(
    'overview'   => __( 'Overview', 'obydullah-store-insights-for-woocommerce' ),
    'sales'      => __( 'Sales', 'obydullah-store-insights-for-woocommerce' ),
    'customers'  => __( 'Customers', 'obydullah-store-insights-for-woocommerce' ),
    'inventory'  => __( 'Inventory', 'obydullah-store-insights-for-woocommerce' ),
    'products'   => __( 'Products', 'obydullah-store-insights-for-woocommerce' ),
    'insights'   => __( 'Insights', 'obydullah-store-insights-for-woocommerce' ),
);

$osiwoo_show_tabs = get_option( 'osiwoo_show_tabs', array_keys( $osiwoo_tabs ) );
$osiwoo_show_tabs = array_intersect( $osiwoo_show_tabs, array_keys( $osiwoo_tabs ) );
?>
<div class="wrap osiwoo-wrap">
    <h1 class="osiwoo-page-title">
        <span class="osiwoo-logo">&#x1f4ca;</span>
        <?php esc_html_e( 'Obydullah Store Insights for WooCommerce', 'obydullah-store-insights-for-woocommerce' ); ?>
    </h1>

    <nav class="osiwoo-tabs">
        <?php foreach ( $osiwoo_show_tabs as $osiwoo_tab_key ) : ?>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=obydullah-store-insights-for-woocommerce&tab=' . $osiwoo_tab_key ), 'osiwoo_tab_nonce', '_osiwoo_nonce' ) ); ?>"
               class="osiwoo-tab <?php echo ( $active_tab === $osiwoo_tab_key ) ? 'osiwoo-tab--active' : ''; ?>">
                <?php echo esc_html( $osiwoo_tabs[ $osiwoo_tab_key ] ); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="osiwoo-filters">
        <div class="osiwoo-filter-group">
            <label for="osiwoo-date-range"><?php esc_html_e( 'Period:', 'obydullah-store-insights-for-woocommerce' ); ?></label>
            <select id="osiwoo-date-range" class="osiwoo-select">
                <option value="today"><?php esc_html_e( 'Today', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="7d"><?php esc_html_e( 'Last 7 days', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="30d" selected><?php esc_html_e( 'Last 30 days', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="90d"><?php esc_html_e( 'Last 90 days', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="this_month"><?php esc_html_e( 'This month', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="last_month"><?php esc_html_e( 'Last month', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="this_year"><?php esc_html_e( 'This year', 'obydullah-store-insights-for-woocommerce' ); ?></option>
                <option value="custom"><?php esc_html_e( 'Custom range', 'obydullah-store-insights-for-woocommerce' ); ?></option>
            </select>

            <div id="osiwoo-custom-dates" class="osiwoo-custom-dates" style="display:none;">
                <input type="date" id="osiwoo-date-from" class="osiwoo-input" />
                <span>&mdash;</span>
                <input type="date" id="osiwoo-date-to" class="osiwoo-input" />
            </div>
        </div>

        <div class="osiwoo-filter-actions">
            <button id="osiwoo-apply-filter" class="button button-primary">
                <?php esc_html_e( 'Apply', 'obydullah-store-insights-for-woocommerce' ); ?>
            </button>
            <button id="osiwoo-export-csv" class="button">
                <?php esc_html_e( 'Export CSV', 'obydullah-store-insights-for-woocommerce' ); ?>
            </button>
        </div>
    </div>

    <div id="osiwoo-loading" class="osiwoo-loading" style="display:none;">
        <div class="osiwoo-spinner"></div>
        <p><?php esc_html_e( 'Loading analytics data...', 'obydullah-store-insights-for-woocommerce' ); ?></p>
    </div>

    <div id="osiwoo-dashboard-content" class="osiwoo-dashboard" data-tab="<?php echo esc_attr( $active_tab ); ?>">
        <?php if ( 'overview' === $active_tab ) : ?>
            <div class="osiwoo-kpi-row">
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-revenue">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Total Revenue', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-orders">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Total Orders', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-aov">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Average Order Value', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-customers">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Active Customers', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
            </div>

            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-wide">
                    <h3><?php esc_html_e( 'Revenue Trend', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-revenue-trend-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Sales by Category', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-category-chart"></canvas>
                </div>
            </div>

            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-wide">
                    <h3><?php esc_html_e( 'Top Products', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-top-products-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Recent Insights', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <div id="osiwoo-recent-insights" class="osiwoo-insights-list"></div>
                </div>
            </div>

        <?php elseif ( 'sales' === $active_tab ) : ?>
            <div class="osiwoo-kpi-row">
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-revenue">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Net Revenue', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-orders">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Orders', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-aov">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'AOV', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-refunds">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Refund Rate', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                    <div class="osiwoo-kpi-trend"></div>
                </div>
            </div>

            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Revenue Trend', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-revenue-trend-chart"></canvas>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Sales by Category', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-category-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Sales by Payment Method', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-payment-chart"></canvas>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Period Comparison', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-comparison-chart"></canvas>
                </div>
            </div>

        <?php elseif ( 'customers' === $active_tab ) : ?>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Customer Segments (RFM)', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-segments-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'New vs Returning', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-new-returning-chart"></canvas>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Cohort Retention', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <div id="osiwoo-cohort-table" class="osiwoo-table-wrapper"></div>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Customer Lifetime Value', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-ltv-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Geographic Breakdown', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-geo-chart"></canvas>
                </div>
            </div>

        <?php elseif ( 'inventory' === $active_tab ) : ?>
            <div class="osiwoo-kpi-row">
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-instock">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'In Stock', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-lowstock">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Low Stock', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                </div>
                <div class="osiwoo-kpi-card" id="osiwoo-kpi-outofstock">
                    <div class="osiwoo-kpi-label"><?php esc_html_e( 'Out of Stock', 'obydullah-store-insights-for-woocommerce' ); ?></div>
                    <div class="osiwoo-kpi-value">--</div>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Reorder Alerts', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <div id="osiwoo-reorder-table" class="osiwoo-table-wrapper"></div>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Stock Status Distribution', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-stock-status-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Dead Stock', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <div id="osiwoo-dead-stock-table" class="osiwoo-table-wrapper"></div>
                </div>
            </div>

        <?php elseif ( 'products' === $active_tab ) : ?>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Top Products by Revenue', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-top-products-chart"></canvas>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'ABC Classification', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-abc-chart"></canvas>
                </div>
                <div class="osiwoo-chart-container">
                    <h3><?php esc_html_e( 'Profit Margins', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <canvas id="osiwoo-margins-chart"></canvas>
                </div>
            </div>
            <div class="osiwoo-charts-row">
                <div class="osiwoo-chart-container osiwoo-chart-full">
                    <h3><?php esc_html_e( 'Frequently Bought Together', 'obydullah-store-insights-for-woocommerce' ); ?></h3>
                    <div id="osiwoo-cross-sell-table" class="osiwoo-table-wrapper"></div>
                </div>
            </div>

        <?php elseif ( 'insights' === $active_tab ) : ?>
            <div class="osiwoo-insights-grid" id="osiwoo-insights-container">
                <div class="osiwoo-loading">
                    <div class="osiwoo-spinner"></div>
                    <p><?php esc_html_e( 'Generating insights...', 'obydullah-store-insights-for-woocommerce' ); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
