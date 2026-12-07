/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Reporting dashboard widget; Home supplies the dashboard route and layout. */
Vtiger_Widget_Js('Reporting_Report_Js', {}, {
    postLoadWidget() {
        this._super();
        this.registerConfiguration();
        Reporting_Table_Js.getInstance().registerEvents(this.getContainer());
    },
    loadChart() {
        const container = this.getContainer(),
            canvas = container.find('.reportingChart canvas')[0],
            data = container.find('.reportingChartData'),
            palette = ['#0d6efd', '#6f42c1', '#d63384', '#dc3545', '#fd7e14', '#ffc107', '#198754', '#20c997', '#0dcaf0'];

        if (!canvas || !data.length) {
            return;
        }

        const existingChart = Chart.getChart(canvas);

        if (existingChart) {
            existingChart.resize();
            return;
        }

        const chart = JSON.parse(data.val());

        chart.options.maintainAspectRatio = false;

        if (chart.options?.scales?.y?.title) {
            chart.options.scales.y.title.display = false;
        }

        chart.data.datasets.forEach(function (dataset, index) {
            if (chart.type === 'pie' || chart.type === 'doughnut') {
                dataset.backgroundColor = palette.slice(0, dataset.data.length);
            } else {
                dataset.backgroundColor = palette[index % palette.length] + '40';
                dataset.borderColor = palette[index % palette.length];
                dataset.borderWidth = 2;
            }
        });
        app.helper.showChart(jQuery(canvas), chart);
    },
    registerConfiguration() {
        const self = this,
            container = this.getContainer();

        container.off('.reportingDashboard');
        container.on('click.reportingDashboard', '.reportingDashboardSettings', function (event) {
            event.preventDefault();
            container.find('.reportingDashboardConfiguration, .reportingDashboardResult').toggleClass('d-none');
        });
        container.on('submit.reportingDashboard', '.reportingDashboardConfiguration', function (event) {
            event.preventDefault();
            const form = jQuery(this),
                button = form.find('button[type="submit"]');

            if (button.prop('disabled') || !this.reportValidity()) {
                return;
            }

            button.prop('disabled', true);
            self.reload({
                saveReport: 1,
                reportid: form.find('[name="reportid"]').val(),
                reportTitle: form.find('[name="reportTitle"]').val(),
                reportDisplay: form.find('[name="reportDisplay"]').val()
            }).then(function (error) {
                button.prop('disabled', false);

                if (!error) {
                    app.helper.showSuccessNotification({message: app.vtranslate('JS_RECORD_UPDATED')});
                }
            });
        });
        container.off('Vtiger.Dashboard.BeforeRemove.reportingDashboard').on('Vtiger.Dashboard.BeforeRemove.reportingDashboard', function () {
            container.find('canvas').each(function () {
                const chart = Chart.getChart(this);

                if (chart) {
                    chart.destroy();
                }
            });
        });
    },
    reload(data) {
        const container = this.getContainer(),
            url = container.find('[name="drefresh"]').data('url');

        data = jQuery.extend({}, data, {tab: container.closest('.tab-pane').data('tabid')});

        return app.request.post({url, data}).then(function (error, html) {
            if (error) {
                app.helper.showErrorNotification({message: error.message || error});
                return error;
            }

            const dashboard = Vtiger_DashBoard_Js.currentInstance;

            dashboard.clearWidgetContent(container);
            container.prepend(html);
            vtUtils.applyFieldElementsView(container);
            dashboard.getWidgetInstance(container);
            container.trigger(Vtiger_Widget_Js.widgetPostLoadEvent);
        });
    },
    refreshWidget() {
        return this.reload({});
    }
});

// The dashboard factory resolves widget controllers with the _Widget_Js suffix.
Reporting_Report_Js('Reporting_Report_Widget_Js', {}, {});
