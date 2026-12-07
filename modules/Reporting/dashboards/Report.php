<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */


class Reporting_Report_Dashboard extends Vtiger_IndexAjax_View
{
    public function process(Vtiger_Request $request)
    {
        $model = new Reporting_Dashboard_Model();
        $widget = $model->getWidget((int)$request->get('widgetid'));

        if ($request->get('saveReport')) {
            $request->validateWriteAccess();
            $model->saveConfiguration(
                $widget,
                (int)$request->get('reportid'),
                (string)$request->get('reportTitle'),
                (string)$request->get('reportDisplay', 'chart')
            );
        }

        $configuration = $model->getConfiguration($widget);
        $report = $configuration['reportid'] ? $model->getReport($configuration['reportid']) : null;
        $isSummaryReport = $report && $report->isSummaryReport();
        $chart = $isSummaryReport ? $report->getChartData() : [];
        $hasChart = !empty($chart['data']['labels']);
        $showChart = $hasChart && $configuration['display'] === 'chart';
        $tableData = [];
        $tableRowTypes = [];

        if ($report) {
            $tableData = $isSummaryReport ? $report->getGroupedTableData() : $report->getTableData();
            $tableRowTypes = $isSummaryReport ? $report->getGroupedTableRowTypes() : $report->getTableRowTypes();
        }

        $title = $configuration['title'] ?: ($report ? $report->get('report_name') : vtranslate('Reporting', 'Reporting'));
        $widget->set('title', $title);
        $viewer = $this->getViewer($request);
        $reports = $model->getReports();
        $chartDataJson = json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $groupLabelSpans = Reporting_Table_Model::getGroupLabelSpans($tableData, $tableRowTypes);
        $tableStyle = $report ? $report->getTableStyle() : '';
        $scripts = $this->getHeaderScripts($request);

        $viewer->assign('MODULE_NAME', 'Reporting')
            ->assign('WIDGET', $widget)
            ->assign('CONFIGURATION', $configuration)
            ->assign('REPORT', $report)
            ->assign('REPORTS', $reports)
            ->assign('HAS_CHART_DATA', $hasChart)
            ->assign('SHOW_CHART', $showChart)
            ->assign('CHART_DATA_JSON', $chartDataJson)
            ->assign('TABLE_DATA', $tableData)
            ->assign('TABLE_ROW_TYPES', $tableRowTypes)
            ->assign('TABLE_GROUP_LABEL_SPANS', $groupLabelSpans)
            ->assign('TABLE_STYLE', $tableStyle)
            ->assign('SCRIPTS', $scripts);
        $viewer->view('dashboards/Report.tpl', 'Reporting');
    }

    public function getHeaderScripts(Vtiger_Request $request): array
    {
        // The dashboard page already loads the shared controller/widget dependencies.
        return $this->checkAndConvertJsScripts([
            'modules.Reporting.resources.Table',
            'modules.Reporting.resources.Report',
        ]);
    }
}
