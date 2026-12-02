=== Obydullah Store Insights for WooCommerce ===
Contributors: obydullah
Plugin URI: https://obydullah.com/project/woo-intelligence-wordpress-plugin
Tags: analytics, woocommerce, business-intelligence, reports, dashboard
Text Domain: obydullah-store-insights-for-woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
WooCommerce requires at least: 8.0
WooCommerce tested up to: 11.0
Stable tag: 1.1.1
Domain Path: /languages
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Obydullah Store Insights for WooCommerce — sales analytics, customer insights, inventory management, and smart business rules.

== Description ==

Obydullah Store Insights for WooCommerce turns your store data into actionable business insights, all processed locally on your server with zero external calls.

= Features =

* **Sales Analytics** — Revenue tracking, trends, growth rates, anomaly detection, moving averages
* **Customer Intelligence** — RFM segmentation, lifetime value analysis, cohort retention, geographic breakdown
* **Inventory Management** — Stock status, reorder alerts, dead stock detection, sell-through rates, ABC classification
* **Product Performance** — Top/bottom sellers, profit margins, cross-sell analysis, category breakdown
* **Business Rules** — Automated insights for revenue concentration, discount dependency, refund spikes, and more
* **Interactive Dashboard** — Charts, tables, and KPI cards with date range filtering and CSV export

= Privacy =

This plugin processes all data locally on your WordPress installation. No data is sent to external servers. No tracking or telemetry is collected.

== Installation ==

1. Upload the `obydullah-store-insights-for-woocommerce` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins menu
3. Navigate to WooCommerce > Store Insights in your admin menu

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. WooCommerce must be installed and active.

= Does this plugin send data to external servers? =

No. All analytics are processed locally using your WooCommerce database. Zero external HTTP calls are made.

= Does this work with High-Performance Order Storage (HPOS)? =

Yes. The plugin uses the WooCommerce CRUD API and is fully HPOS-compatible.

== Screenshots ==

1. Dashboard Overview with KPI cards and charts
2. Sales Analytics with revenue trends and comparisons
3. Customer Segmentation with RFM analysis
4. Inventory Alerts and stock analysis
5. Product Performance rankings
6. Business Insights and recommendations

== Changelog ==

= 1.1.1 =
* General maintenance and compatibility updates

= 1.1.0 =
* Renamed all function, class, constant, option, hook, transient, and handle prefixes to OSIWOO for collision safety
* Fixed "Today" date range returning an empty one-second window

= 1.0.0 =
* Initial release
* Sales analytics with revenue tracking, trends, anomaly detection
* Customer analytics with RFM segmentation, LTV, cohort analysis
* Inventory analytics with reorder alerts, dead stock detection
* Product performance with margins and cross-sell analysis
* Business rules engine with 10 insight rules
* Interactive Chart.js dashboard
* CSV export
* Full WordPress.org compliance
