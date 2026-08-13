/**
 * Obydullah Store Insights for WooCommerce - Main Dashboard Controller
 */
(function () {
  'use strict';

  window.OSIWOO = window.OSIWOO || {};

  OSIWOO.Dashboard = {
    currentTab: 'overview',
    loaded: false,

    init: function () {
      var content = document.getElementById('osiwoo-dashboard-content');
      if (!content) return;

      this.currentTab = content.getAttribute('data-tab') || 'overview';
      this.load({ period: '30d' });
    },

    load: function (params) {
      params = params || { period: '30d' };
      var self = this;
      var tab = this.currentTab;

      OSIWOO.Utils.showLoading();

      var endpoint = this.getEndpointForTab(tab);
      if (!endpoint) {
        OSIWOO.Utils.hideLoading();
        return;
      }

      OSIWOO.Utils.apiFetch(endpoint, params)
        .then(function (data) {
          self.renderTab(tab, data);
          OSIWOO.Utils.hideLoading();
          self.loaded = true;
        })
        .catch(function (err) {
          console.error('OSIWOO Dashboard Error:', err);
          OSIWOO.Utils.hideLoading();
        });
    },

    getEndpointForTab: function (tab) {
      var map = {
        overview: 'sales-summary',
        sales: 'sales-trend',
        customers: 'customer-segments',
        inventory: 'inventory-status',
        products: 'product-performance',
        insights: 'business-insights',
      };
      return map[tab] || 'sales-summary';
    },

    renderTab: function (tab, data) {
      switch (tab) {
        case 'overview':
          this.renderOverview(data);
          break;
        case 'sales':
          this.renderSales(data);
          break;
        case 'customers':
          this.renderCustomers(data);
          break;
        case 'inventory':
          this.renderInventory(data);
          break;
        case 'products':
          this.renderProducts(data);
          break;
        case 'insights':
          this.renderInsights(data);
          break;
      }
    },

    renderOverview: function (data) {
      var s = data || {};

      OSIWOO.Utils.updateKPI(
        'osiwoo-kpi-revenue',
        OSIWOO.Utils.formatCurrency(s.net_revenue || 0),
        s.revenue_change
      );
      OSIWOO.Utils.updateKPI(
        'osiwoo-kpi-orders',
        OSIWOO.Utils.formatNumber(s.total_orders || 0),
        s.orders_change
      );
      OSIWOO.Utils.updateKPI(
        'osiwoo-kpi-aov',
        OSIWOO.Utils.formatCurrency(s.avg_order_value || 0)
      );
      OSIWOO.Utils.updateKPI(
        'osiwoo-kpi-customers',
        OSIWOO.Utils.formatNumber(s.unique_customers || 0)
      );

      var params = OSIWOO.Filters ? OSIWOO.Filters.getParams() : { period: '30d' };

      OSIWOO.Utils.apiFetch('sales-trend', params).then(function (trendData) {
        if (OSIWOO.SalesCharts) {
          OSIWOO.SalesCharts.renderRevenueTrend(trendData);
        }
      });

      OSIWOO.Utils.apiFetch('sales-by-category', params).then(function (catData) {
        if (OSIWOO.SalesCharts) {
          OSIWOO.SalesCharts.renderCategory(catData);
        }
      });

      OSIWOO.Utils.apiFetch('product-performance', params).then(function (prodData) {
        if (OSIWOO.ProductCharts) {
          OSIWOO.ProductCharts.renderTopProducts(prodData);
        }
      });

      OSIWOO.Utils.apiFetch('business-insights', params).then(function (insightData) {
        OSIWOO.Dashboard.renderInsightsList(insightData);
      });
    },

    renderSales: function (data) {
      if (data.labels && data.revenues) {
        if (OSIWOO.SalesCharts) {
          OSIWOO.SalesCharts.renderRevenueTrend(data);
        }

        if (data.anomalies && data.anomalies.length > 0) {
          var anomalyInfo =
            data.anomalies.length +
            ' anomalous day(s) detected in this period';
          var container = document.getElementById('osiwoo-dashboard-content');
          if (container) {
            var note = document.createElement('div');
            note.className = 'osiwoo-insight-card severity-info';
            note.style.marginBottom = '16px';
            note.innerHTML =
              '<div class="osiwoo-insight-title">Anomaly Detection</div>' +
              '<div class="osiwoo-insight-description">' +
              anomalyInfo +
              '</div>';
            container.insertBefore(note, container.firstChild.nextSibling);
          }
        }
      }

      var params = OSIWOO.Filters ? OSIWOO.Filters.getParams() : { period: '30d' };

      OSIWOO.Utils.apiFetch('sales-summary', params).then(function (summary) {
        OSIWOO.Utils.updateKPI(
          'osiwoo-kpi-revenue',
          OSIWOO.Utils.formatCurrency(summary.net_revenue || 0),
          summary.revenue_change
        );
        OSIWOO.Utils.updateKPI(
          'osiwoo-kpi-orders',
          OSIWOO.Utils.formatNumber(summary.total_orders || 0),
          summary.orders_change
        );
        OSIWOO.Utils.updateKPI(
          'osiwoo-kpi-aov',
          OSIWOO.Utils.formatCurrency(summary.avg_order_value || 0)
        );
        var refundRate = summary.total_orders > 0
          ? ((summary.total_refunds || 0) / summary.total_orders * 100)
          : 0;
        OSIWOO.Utils.updateKPI(
          'osiwoo-kpi-refunds',
          OSIWOO.Utils.formatPercent(refundRate)
        );
      });

      OSIWOO.Utils.apiFetch('sales-by-category', params).then(function (catData) {
        if (OSIWOO.SalesCharts && Array.isArray(catData)) {
          OSIWOO.SalesCharts.renderCategory(catData);
        }
      });

      OSIWOO.Utils.apiFetch('sales-by-payment', params).then(function (payData) {
        if (OSIWOO.SalesCharts && Array.isArray(payData)) {
          OSIWOO.SalesCharts.renderPayment(payData);
        }
      });

      OSIWOO.Utils.apiFetch('sales-comparison', params).then(function (compData) {
        if (OSIWOO.SalesCharts) {
          OSIWOO.SalesCharts.renderComparison(compData);
        }
      });
    },

    renderCustomers: function (data) {
      if (data.segments) {
        if (OSIWOO.CustomerCharts) {
          OSIWOO.CustomerCharts.renderSegments(data);
        }
      }

      if (data.new_vs_returning && OSIWOO.CustomerCharts) {
        OSIWOO.CustomerCharts.renderNewReturning(data.new_vs_returning);
      }

      var params = OSIWOO.Filters ? OSIWOO.Filters.getParams() : { period: '30d' };

      OSIWOO.Utils.apiFetch('customer-ltv', params).then(function (ltvData) {
        if (OSIWOO.CustomerCharts) {
          OSIWOO.CustomerCharts.renderLTV(ltvData);
        }
      });

      OSIWOO.Utils.apiFetch('customer-geography', params).then(function (geoData) {
        if (OSIWOO.CustomerCharts) {
          OSIWOO.CustomerCharts.renderGeography(geoData);
        }
      });

      OSIWOO.Utils.apiFetch('customer-cohort').then(function (cohortData) {
        if (OSIWOO.CustomerCharts) {
          OSIWOO.CustomerCharts.renderCohort(cohortData);
        }
      });
    },

    renderInventory: function (data) {
      if (OSIWOO.InventoryCharts) {
        OSIWOO.InventoryCharts.updateKPIs(data);
        OSIWOO.InventoryCharts.renderStockStatus(data);
      }

      var params = OSIWOO.Filters ? OSIWOO.Filters.getParams() : { period: '30d' };

      OSIWOO.Utils.apiFetch('inventory-reorder').then(function (reorderData) {
        if (OSIWOO.InventoryCharts) {
          OSIWOO.InventoryCharts.renderReorderTable(reorderData);
        }
      });

      OSIWOO.Utils.apiFetch('inventory-dead-stock').then(function (deadData) {
        if (OSIWOO.InventoryCharts) {
          OSIWOO.InventoryCharts.renderDeadStockTable(deadData);
        }
      });
    },

    renderProducts: function (data) {
      if (OSIWOO.ProductCharts) {
        OSIWOO.ProductCharts.renderTopProducts(data);
      }

      var params = OSIWOO.Filters ? OSIWOO.Filters.getParams() : { period: '30d' };

      OSIWOO.Utils.apiFetch('product-margins', params).then(function (marginData) {
        if (OSIWOO.ProductCharts) {
          OSIWOO.ProductCharts.renderMargins(marginData);
        }
      });

      OSIWOO.Utils.apiFetch('product-abc', params).then(function (abcData) {
        if (OSIWOO.ProductCharts) {
          OSIWOO.ProductCharts.renderABC(abcData);
        }
      });

      OSIWOO.Utils.apiFetch('product-cross-sell').then(function (crossData) {
        if (OSIWOO.ProductCharts) {
          OSIWOO.ProductCharts.renderCrossSell(crossData);
        }
      });
    },

    renderInsights: function (data) {
      var container = document.getElementById('osiwoo-insights-container');
      if (!container) return;

      if (!data || !data.length) {
        container.innerHTML =
          '<p style="color:#757575;padding:20px;">No insights available for this period. Data will appear as more orders are processed.</p>';
        return;
      }

      var html = '';
      data.forEach(function (insight) {
        html +=
          '<div class="osiwoo-insight-card severity-' + insight.severity + '">' +
          '<div class="osiwoo-insight-title">' +
          '<span class="osiwoo-insight-badge ' +
          insight.severity +
          '">' +
          insight.severity +
          '</span>' +
          (insight.title || '') +
          '</div>' +
          '<div class="osiwoo-insight-description">' +
          (insight.description || '') +
          '</div>' +
          (insight.action
            ? '<div class="osiwoo-insight-action">\u2192 ' + insight.action + '</div>'
            : '') +
          '</div>';
      });

      container.innerHTML = html;
    },

    renderInsightsList: function (data) {
      var container = document.getElementById('osiwoo-recent-insights');
      if (!container) return;

      if (!data || !data.length) {
        container.innerHTML =
          '<p style="color:#757575;">No insights available.</p>';
        return;
      }

      var html = '';
      data.slice(0, 5).forEach(function (insight) {
        html +=
          '<div class="osiwoo-insight-item">' +
          '<span class="osiwoo-insight-badge ' +
          insight.severity +
          '">' +
          insight.severity +
          '</span>' +
          (insight.title || '') +
          '</div>';
      });

      container.innerHTML = html;
    },
  };

  document.addEventListener('DOMContentLoaded', function () {
    OSIWOO.Dashboard.init();
  });
})();
