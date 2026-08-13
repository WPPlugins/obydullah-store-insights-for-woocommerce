/**
 * Obydullah Store Insights for WooCommerce - Sales Charts
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  var charts = { revenue: null, category: null, payment: null, comparison: null };

  OSIWOO.SalesCharts = {
    renderRevenueTrend: function (data) {
      var ctx = document.getElementById('osiwoo-revenue-trend-chart');
      if (!ctx) return;

      charts.revenue = OSIWOO.Utils.destroyChart(charts.revenue);

      charts.revenue = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.labels || [],
          datasets: [
            {
              label: 'Revenue',
              data: data.revenues || [],
              borderColor: '#7f54b3',
              backgroundColor: 'rgba(127, 84, 179, 0.1)',
              fill: true,
              tension: 0.3,
              pointRadius: 2,
            },
            {
              label: '7-day Avg',
              data: data.moving_avg || [],
              borderColor: '#96588a',
              borderDash: [5, 5],
              fill: false,
              tension: 0.3,
              pointRadius: 0,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            tooltip: {
              mode: 'index',
              intersect: false,
              callbacks: {
                label: function (ctx) {
                  return ctx.dataset.label + ': ' + OSIWOO.Utils.formatCurrency(ctx.parsed.y);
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

    renderCategory: function (data) {
      var ctx = document.getElementById('osiwoo-category-chart');
      if (!ctx) return;

      charts.category = OSIWOO.Utils.destroyChart(charts.category);

      var labels = [];
      var values = [];
      data.forEach(function (item) {
        labels.push(item.category_name);
        values.push(parseFloat(item.revenue));
      });

      charts.category = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [
            {
              data: values,
              backgroundColor: OSIWOO.Utils.getChartColors(data.length),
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

    renderPayment: function (data) {
      var ctx = document.getElementById('osiwoo-payment-chart');
      if (!ctx) return;

      charts.payment = OSIWOO.Utils.destroyChart(charts.payment);

      var labels = [];
      var values = [];
      data.forEach(function (item) {
        labels.push(item.payment_method);
        values.push(parseFloat(item.revenue));
      });

      charts.payment = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Revenue',
              data: values,
              backgroundColor: OSIWOO.Utils.getChartColors(data.length),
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

    renderComparison: function (data) {
      var ctx = document.getElementById('osiwoo-comparison-chart');
      if (!ctx) return;

      charts.comparison = OSIWOO.Utils.destroyChart(charts.comparison);

      charts.comparison = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.current ? data.current.labels : [],
          datasets: [
            {
              label: 'This Period',
              data: data.current ? data.current.revenues : [],
              borderColor: '#7f54b3',
              fill: false,
              tension: 0.3,
              pointRadius: 2,
            },
            {
              label: 'Previous Period',
              data: data.previous ? data.previous.revenues : [],
              borderColor: '#cccccc',
              borderDash: [5, 5],
              fill: false,
              tension: 0.3,
              pointRadius: 2,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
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
  };
})();
