/**
 * Obydullah Store Insights for WooCommerce - JS Utilities
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  OSIWOO.Utils = {
    formatCurrency: function (amount) {
      return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: osiwooSettings.currencyCode || 'USD',
      }).format(amount);
    },

    formatNumber: function (num, decimals) {
      decimals = decimals || 0;
      return Number(num).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
      });
    },

    formatPercent: function (value) {
      return Number(value).toFixed(1) + '%';
    },

    formatCompact: function (num) {
      if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
      }
      if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
      }
      return num.toString();
    },

    apiFetch: function (endpoint, params) {
      params = params || {};
      var url = osiwooSettings.restUrl + endpoint;
      var query = [];
      Object.keys(params).forEach(function (key) {
        if (params[key] !== undefined && params[key] !== null) {
          query.push(
            encodeURIComponent(key) + '=' + encodeURIComponent(params[key])
          );
        }
      });
      if (query.length) {
        url += '?' + query.join('&');
      }
      return fetch(url, {
        method: 'GET',
        headers: {
          'X-WP-Nonce': osiwooSettings.nonce,
          'Content-Type': 'application/json',
        },
        credentials: 'same-origin',
      }).then(function (response) {
        if (!response.ok) {
          throw new Error('Network response was not ok');
        }
        return response.json();
      });
    },

    showLoading: function () {
      var el = document.getElementById('osiwoo-loading');
      if (el) el.style.display = 'block';
    },

    hideLoading: function () {
      var el = document.getElementById('osiwoo-loading');
      if (el) el.style.display = 'none';
    },

    updateKPI: function (cardId, value, change) {
      var card = document.getElementById(cardId);
      if (!card) return;

      var valueEl = card.querySelector('.osiwoo-kpi-value');
      var trendEl = card.querySelector('.osiwoo-kpi-trend');

      if (valueEl) valueEl.textContent = value;

      if (trendEl && change !== undefined) {
        var pct = Number(change).toFixed(1);
        if (change > 0) {
          trendEl.className = 'osiwoo-kpi-trend up';
          trendEl.textContent = '\u25B2 +' + pct + '%';
        } else if (change < 0) {
          trendEl.className = 'osiwoo-kpi-trend down';
          trendEl.textContent = '\u25BC ' + pct + '%';
        } else {
          trendEl.className = 'osiwoo-kpi-trend neutral';
          trendEl.textContent = '\u2014 0%';
        }
      }
    },

    destroyChart: function (chart) {
      if (chart && typeof chart.destroy === 'function') {
        chart.destroy();
      }
      return null;
    },

    getChartColors: function (count) {
      var palette = [
        '#7f54b3',
        '#96588a',
        '#46b450',
        '#ffb33b',
        '#00aadc',
        '#dc3232',
        '#0073aa',
        '#d54e21',
        '#826eb4',
        '#2ea2cc',
      ];
      var colors = [];
      for (var i = 0; i < count; i++) {
        colors.push(palette[i % palette.length]);
      }
      return colors;
    },

    buildTable: function (headers, rows) {
      var html = '<table class="osiwoo-table"><thead><tr>';
      headers.forEach(function (h) {
        html += '<th>' + h.label + '</th>';
      });
      html += '</tr></thead><tbody>';
      rows.forEach(function (row) {
        html += '<tr>';
        headers.forEach(function (h) {
          html += '<td>' + (row[h.key] !== undefined ? row[h.key] : '') + '</td>';
        });
        html += '</tr>';
      });
      html += '</tbody></table>';
      return html;
    },
  };
})();
