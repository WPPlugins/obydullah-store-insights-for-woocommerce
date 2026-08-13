/**
 * Obydullah Store Insights for WooCommerce - Inventory Charts
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  var charts = { stockStatus: null };

  OSIWOO.InventoryCharts = {
    renderStockStatus: function (data) {
      var ctx = document.getElementById('osiwoo-stock-status-chart');
      if (!ctx) return;

      charts.stockStatus = OSIWOO.Utils.destroyChart(charts.stockStatus);

      charts.stockStatus = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: ['In Stock', 'Low Stock', 'Out of Stock'],
          datasets: [
            {
              data: [data.in_stock || 0, data.low_stock || 0, data.out_of_stock || 0],
              backgroundColor: ['#46b450', '#ffb33b', '#dc3232'],
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
        },
      });
    },

    renderReorderTable: function (data) {
      var container = document.getElementById('osiwoo-reorder-table');
      if (!container) return;

      if (!data || !data.length) {
        container.innerHTML =
          '<p style="color:#757575;">No reorder alerts at this time.</p>';
        return;
      }

      var headers = [
        { key: 'product_name', label: 'Product' },
        { key: 'current_stock', label: 'Stock' },
        { key: 'avg_daily_sales', label: 'Avg Daily' },
        { key: 'days_of_supply', label: 'Days of Supply' },
        { key: 'severity', label: 'Status' },
      ];

      var rows = data.map(function (item) {
        return {
          product_name: item.product_name,
          current_stock: item.current_stock,
          avg_daily_sales: item.avg_daily_sales,
          days_of_supply: item.days_of_supply,
          severity:
            '<span class="osiwoo-insight-badge ' + item.severity + '">' +
            item.severity +
            '</span>',
        };
      });

      container.innerHTML = OSIWOO.Utils.buildTable(headers, rows);
    },

    renderDeadStockTable: function (data) {
      var container = document.getElementById('osiwoo-dead-stock-table');
      if (!container) return;

      if (!data || !data.length) {
        container.innerHTML =
          '<p style="color:#757575;">No dead stock detected.</p>';
        return;
      }

      var headers = [
        { key: 'product_name', label: 'Product' },
        { key: 'price', label: 'Price' },
        { key: 'stock', label: 'Stock' },
        { key: 'value_at_risk', label: 'Value at Risk' },
      ];

      var rows = data.map(function (item) {
        return {
          product_name: item.product_name,
          price: OSIWOO.Utils.formatCurrency(item.price),
          stock: item.stock,
          value_at_risk: OSIWOO.Utils.formatCurrency(item.value_at_risk),
        };
      });

      container.innerHTML = OSIWOO.Utils.buildTable(headers, rows);
    },

    updateKPIs: function (data) {
      OSIWOO.Utils.updateKPI('osiwoo-kpi-instock', OSIWOO.Utils.formatNumber(data.in_stock || 0));
      OSIWOO.Utils.updateKPI('osiwoo-kpi-lowstock', OSIWOO.Utils.formatNumber(data.low_stock || 0));
      OSIWOO.Utils.updateKPI('osiwoo-kpi-outofstock', OSIWOO.Utils.formatNumber(data.out_of_stock || 0));
    },
  };
})();
