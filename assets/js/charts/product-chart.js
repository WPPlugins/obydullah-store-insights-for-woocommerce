/**
 * Obydullah Store Insights for WooCommerce - Product Charts
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  var charts = { topProducts: null, abc: null, margins: null };

  OSIWOO.ProductCharts = {
    renderTopProducts: function (data) {
      var ctx = document.getElementById('osiwoo-top-products-chart');
      if (!ctx) return;

      charts.topProducts = OSIWOO.Utils.destroyChart(charts.topProducts);

      var labels = [];
      var values = [];
      (data || []).slice(0, 10).forEach(function (p) {
        labels.push(p.product_name);
        values.push(parseFloat(p.revenue));
      });

      charts.topProducts = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Revenue',
              data: values,
              backgroundColor: '#7f54b3',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            tooltip: {
              callbacks: {
                label: function (ctx) {
                  return OSIWOO.Utils.formatCurrency(ctx.parsed.y);
                },
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                callback: function (v) {
                  return '$' + OSIWOO.Utils.formatCompact(v);
                },
              },
            },
          },
        },
      });
    },

    renderABC: function (data) {
      var ctx = document.getElementById('osiwoo-abc-chart');
      if (!ctx) return;

      charts.abc = OSIWOO.Utils.destroyChart(charts.abc);

      charts.abc = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: ['A (Top 80%)', 'B (Next 15%)', 'C (Bottom 5%)'],
          datasets: [
            {
              data: [
                data.A ? data.A.revenue : 0,
                data.B ? data.B.revenue : 0,
                data.C ? data.C.revenue : 0,
              ],
              backgroundColor: ['#46b450', '#ffb33b', '#dc3232'],
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            tooltip: {
              callbacks: {
                label: function (ctx) {
                  return ctx.label + ': ' + OSIWOO.Utils.formatCurrency(ctx.parsed);
                },
              },
            },
          },
        },
      });
    },

    renderMargins: function (data) {
      var ctx = document.getElementById('osiwoo-margins-chart');
      if (!ctx) return;

      charts.margins = OSIWOO.Utils.destroyChart(charts.margins);

      var labels = [];
      var values = [];
      (data || []).slice(0, 15).forEach(function (p) {
        labels.push(p.product_name);
        values.push(parseFloat(p.margin_pct));
      });

      charts.margins = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Margin %',
              data: values,
              backgroundColor: values.map(function (v) {
                return v >= 0 ? '#46b450' : '#dc3232';
              }),
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          indexAxis: 'y',
          plugins: {
            tooltip: {
              callbacks: {
                label: function (ctx) {
                  return ctx.parsed.x + '%';
                },
              },
            },
          },
          scales: {
            x: {
              ticks: {
                callback: function (v) {
                  return v + '%';
                },
              },
            },
          },
        },
      });
    },

    renderCrossSell: function (data) {
      var container = document.getElementById('osiwoo-cross-sell-table');
      if (!container) return;

      if (!data || !data.length) {
        container.innerHTML =
          '<p style="color:#757575;">Not enough data for cross-sell analysis.</p>';
        return;
      }

      var headers = [
        { key: 'product_1_name', label: 'Product 1' },
        { key: 'product_2_name', label: 'Product 2' },
        { key: 'times_bought', label: 'Times Bought Together' },
      ];

      var rows = data.map(function (item) {
        return {
          product_1_name: item.product_1_name,
          product_2_name: item.product_2_name,
          times_bought: item.times_bought,
        };
      });

      container.innerHTML = OSIWOO.Utils.buildTable(headers, rows);
    },
  };
})();
