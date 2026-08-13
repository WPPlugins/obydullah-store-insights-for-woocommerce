/**
 * Obydullah Store Insights for WooCommerce - Date Range Filters
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var rangeSelect = document.getElementById('osiwoo-date-range');
    var customDates = document.getElementById('osiwoo-custom-dates');
    var applyBtn = document.getElementById('osiwoo-apply-filter');
    var exportBtn = document.getElementById('osiwoo-export-csv');

    if (!rangeSelect) return;

    rangeSelect.addEventListener('change', function () {
      if (customDates) {
        customDates.style.display =
          this.value === 'custom' ? 'flex' : 'none';
      }
    });

    function getSelectedRange() {
      var val = rangeSelect.value;
      if (val === 'custom') {
        var fromEl = document.getElementById('osiwoo-date-from');
        var toEl = document.getElementById('osiwoo-date-to');
        return {
          date_from: fromEl ? fromEl.value : '',
          date_to: toEl ? toEl.value : '',
        };
      }
      return { period: val };
    }

    if (applyBtn) {
      applyBtn.addEventListener('click', function () {
        var params = getSelectedRange();
        if (typeof OSIWOO !== 'undefined' && OSIWOO.Dashboard) {
          OSIWOO.Dashboard.load(params);
        }
      });
    }

    if (exportBtn) {
      exportBtn.addEventListener('click', function () {
        var params = getSelectedRange();
        var activeTab =
          document
            .getElementById('osiwoo-dashboard-content')
            .getAttribute('data-tab') || 'overview';
        var query = Object.keys(params)
          .map(function (k) {
            return k + '=' + encodeURIComponent(params[k]);
          })
          .join('&');
        window.location.href =
          osiwooSettings.restUrl +
          'export/' +
          activeTab +
          '?' +
          query +
          '&_wpnonce=' +
          osiwooSettings.nonce;
      });
    }

    OSIWOO.Filters = {
      getParams: getSelectedRange,
    };
  });
})();
