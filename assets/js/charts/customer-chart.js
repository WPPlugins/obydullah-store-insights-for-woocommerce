/**
 * Obydullah Store Insights for WooCommerce - Customer Charts
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  var charts = { segments: null, ltv: null, geo: null, newReturning: null };

  OSIWOO.CustomerCharts = {
    renderSegments: function (data) {
      var ctx = document.getElementById('osiwoo-segments-chart');
      if (!ctx) return;

      charts.segments = OSIWOO.Utils.destroyChart(charts.segments);

      var labels = [];
      var values = [];
      (data.segments || []).forEach(function (s) {
        labels.push(s.segment);
        values.push(s.count);
      });

      charts.segments = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Customers',
              data: values,
              backgroundColor: OSIWOO.Utils.getChartColors(labels.length),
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
                  return ctx.parsed.x + ' customers';
                },
              },
            },
          },
          scales: {
            x: { beginAtZero: true },
          },
        },
      });
    },

    renderNewReturning: function (data) {
      var ctx = document.getElementById('osiwoo-new-returning-chart');
      if (!ctx) return;

      charts.newReturning = OSIWOO.Utils.destroyChart(charts.newReturning);

      var labels = [];
      var values = [];
      (data || []).forEach(function (item) {
        labels.push(item.type);
        values.push(item.count);
      });

      charts.newReturning = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [
            {
              data: values,
              backgroundColor: ['#00aadc', '#7f54b3'],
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
                  return ctx.label + ': ' + ctx.parsed + ' customers';
                },
              },
            },
          },
        },
      });
    },

    renderLTV: function (data) {
      var ctx = document.getElementById('osiwoo-ltv-chart');
      if (!ctx) return;

      charts.ltv = OSIWOO.Utils.destroyChart(charts.ltv);

      var labels = [];
      var values = [];
      (data.distribution || []).forEach(function (d) {
        labels.push(d.ltv_range);
        values.push(parseInt(d.customer_count, 10));
      });

      charts.ltv = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Customers',
              data: values,
              backgroundColor: '#7f54b3',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
          },
          scales: {
            y: { beginAtZero: true },
          },
        },
      });
    },

    renderGeography: function (data) {
      var ctx = document.getElementById('osiwoo-geo-chart');
      if (!ctx) return;

      charts.geo = OSIWOO.Utils.destroyChart(charts.geo);

      var labels = [];
      var values = [];
      (data || []).slice(0, 10).forEach(function (g) {
        labels.push(g.country);
        values.push(parseFloat(g.revenue));
      });

      charts.geo = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Revenue',
              data: values,
              backgroundColor: OSIWOO.Utils.getChartColors(labels.length),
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

    renderCohort: function (data) {
      var container = document.getElementById('osiwoo-cohort-table');
      if (!container || !data || !data.length) return;

      var maxMonths = 0;
      data.forEach(function (row) {
        if (row.retention) {
          maxMonths = Math.max(maxMonths, Object.keys(row.retention).length);
        }
      });

      var html =
        '<table class="osiwoo-table"><thead><tr><th>Cohort</th><th>Size</th>';
      for (var m = 0; m < maxMonths; m++) {
        html += '<th>M' + m + '</th>';
      }
      html += '</tr></thead><tbody>';

      data.forEach(function (row) {
        html +=
          '<tr><td>' +
          row.cohort_month +
          '</td><td>' +
          row.size +
          '</td>';
        for (var m = 0; m < maxMonths; m++) {
          var val = row.retention && row.retention[m] !== undefined ? row.retention[m] : null;
          var bg =
            val !== null
              ? 'background-color:rgba(127,84,179,' + (val / 100) * 0.5 + ')'
              : '';
          html +=
            '<td style="' +
            bg +
            '">' +
            (val !== null ? val + '%' : '-') +
            '</td>';
        }
        html += '</tr>';
      });

      html += '</tbody></table>';
      container.innerHTML = html;
    },
  };
})();
