<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */


class Reporting_Dashboard_Model extends Vtiger_Base_Model
{
    public const WIDGET_URL = 'index.php?module=Home&view=ShowWidget&name=Report';

    public function isModuleAvailable(): bool
    {
        return vtlib_isModuleActive('Reporting')
            && !Vtiger_Runtime::isRestricted('modules', 'Reporting')
            && Users_Privileges_Model::isPermitted('Reporting', 'DetailView');
    }

    public function getReport(int $reportId): ?Reporting_Record_Model
    {
        if (!$this->hasReportAccess($reportId)) {
            return null;
        }

        $report = Vtiger_Record_Model::getInstanceById($reportId, 'Reporting');

        if (!$this->hasPrimaryModuleAccess($report->getPrimaryModule()) || !$report->getFields()) {
            return null;
        }

        return $report;
    }

    protected function hasReportAccess(int $reportId): bool
    {
        return $this->isModuleAvailable()
            && isRecordExists($reportId)
            && 'Reporting' === getSalesEntityType($reportId)
            && Users_Privileges_Model::isPermitted('Reporting', 'DetailView', $reportId);
    }

    public function hasPrimaryModuleAccess(string $module): bool
    {
        return $module !== '' && vtlib_isModuleActive($module)
            && !Vtiger_Runtime::isRestricted('modules', $module)
            && Users_Privileges_Model::isPermitted($module, 'DetailView');
    }

    public function getReports(): array
    {
        if (!$this->isModuleAvailable()) {
            return [];
        }

        $query = Core_QueryGenerator_Model::getInstance('Reporting');
        $query->setFields(['id', 'report_name', 'primary_module']);
        $reports = [];

        foreach ($query->getProjectedRows() as $id => $report) {
            if (Users_Privileges_Model::isPermitted('Reporting', 'DetailView', $id)
                && $this->hasPrimaryModuleAccess($report['primary_module'])) {
                $reports[$id] = $report['report_name'];
            }
        }

        asort($reports, SORT_NATURAL | SORT_FLAG_CASE);

        return $reports;
    }

    public function getWidget(int $widgetId): Vtiger_Widget_Model
    {
        $widget = Vtiger_Widget_Model::getInstanceWithWidgetId($widgetId, Users_Record_Model::getCurrentUserModel()->getId());

        if (!$widget->get('id') || decode_html($widget->get('linkurl')) !== self::WIDGET_URL) {
            throw new Exception('Invalid Reporting dashboard widget');
        }

        return $widget;
    }

    public function getConfiguration(Vtiger_Widget_Model $widget): array
    {
        $data = json_decode(decode_html($widget->get('data') ?: ''), true);

        return [
            'reportid' => (int)($data['reportid'] ?? 0),
            'title' => (string)($data['title'] ?? ''),
            'display' => ($data['display'] ?? '') === 'table' ? 'table' : 'chart',
        ];
    }

    public function saveConfiguration(Vtiger_Widget_Model $widget, int $reportId, string $title, string $display = 'chart'): void
    {
        if (!$this->getReport($reportId)) {
            throw new Exception(vtranslate('LBL_DASHBOARD_REPORT_UNAVAILABLE', 'Reporting:Dashboard'));
        }

        $title = trim($title);

        if (mb_strlen($title) > 255) {
            throw new Exception(vtranslate('LBL_DASHBOARD_TITLE_TOO_LONG', 'Reporting:Dashboard'));
        }

        if (!in_array($display, ['chart', 'table'], true)) {
            throw new Exception('Invalid report display mode');
        }

        $widget->saveConfiguration(['reportid' => $reportId, 'title' => $title, 'display' => $display]);
    }
}
