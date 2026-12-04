<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

require_once 'include/Webservices/WebServiceError.php';
require_once 'include/Webservices/WebServiceErrorCode.php';

/**
 * Reporting operations used by the core webservice handlers (report_list, report_run) for external assistants
 * such as the ITS4You AI Connector (MCP). Reports and their rows follow the session user's permissions.
 */
class Reporting_Webservice_Model
{
    public const MODULE_NAME = 'Reporting';

    /** Default and maximum number of rows returned by getReportResult(). */
    public const DEFAULT_LIMIT = 50;
    public const MAX_LIMIT = 200;

    /** Report fields returned by getReports() and searched by its text filter. */
    public const LIST_FIELDS = ['report_name', 'description', 'folder', 'primary_module', 'report_type'];
    public const SEARCH_FIELDS = ['report_name', 'description'];

    /**
     * Returns a new instance of the webservice model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Returns the reports the session user may view, optionally filtered by a text in the name or description.
     *
     * @param string $search Text contained in the report name or description; empty for all reports.
     * @return array list of ['id', 'name', 'description', 'folder', 'module', 'type', 'runnable']
     * @throws Exception
     */
    public function getReports(string $search): array
    {
        $this->checkModuleAccess();

        $query = Core_QueryGenerator_Model::getInstance(self::MODULE_NAME);
        $query->setFields(array_merge(['id'], self::LIST_FIELDS));
        $search = trim($search);

        if ('' !== $search) {
            $query->addAnyFieldContainsCondition(self::SEARCH_FIELDS, $search);
        }

        $rows = $query->getProjectedRows();
        $permissions = Users_Privileges_Model::getDetailViewPermissions(self::MODULE_NAME, array_keys($rows));
        $reports = [];

        foreach ($rows as $reportId => $row) {
            if (empty($permissions[$reportId])) {
                continue;
            }

            $reports[] = [
                'id' => (string)$reportId,
                'name' => trim((string)($row['report_name'] ?? '')),
                'description' => trim(Core_Webservice_Helper::convertHtmlToText((string)($row['description'] ?? ''))),
                'folder' => (string)($row['folder'] ?? ''),
                'module' => (string)($row['primary_module'] ?? ''),
                'type' => (string)($row['report_type'] ?? ''),
                'runnable' => true,
            ];
        }

        usort($reports, static fn(array $first, array $second): int => strcasecmp($first['name'], $second['name']));

        return $reports;
    }

    /**
     * Runs a report with its own filters and returns its export table as plain text cells.
     *
     * @param int $reportId Report record id.
     * @param int $limit Maximum number of rows (1-200); 0 for the default of 50.
     * @return array ['report_id', 'type', 'columns', 'rows', 'total_rows', 'truncated', 'url']
     * @throws Exception
     */
    public function getReportResult(int $reportId, int $limit): array
    {
        $this->checkModuleAccess();

        if (0 >= $reportId || !isRecordExists($reportId) || self::MODULE_NAME !== getSalesEntityType($reportId)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'Report not found.');
        }

        if ('yes' !== isPermitted(self::MODULE_NAME, 'DetailView', $reportId)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to view this report.');
        }

        /** @var Reporting_Record_Model $report */
        $report = Vtiger_Record_Model::getInstanceById($reportId, self::MODULE_NAME);
        $primaryModule = $report->getPrimaryModule();

        if (empty($primaryModule) || !vtlib_isModuleActive($primaryModule) || 'yes' !== isPermitted($primaryModule, 'DetailView')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to view the records of this report.');
        }

        $limit = 0 < $limit ? min(self::MAX_LIMIT, $limit) : self::DEFAULT_LIMIT;
        // Same tables as the XLS export of the detail view; a summary report without grouping has no grouped table.
        $table = $report->isSummaryReport() ? $report->getGroupedExportTableData() : [];

        if (empty($table)) {
            $table = $report->getExportTableData();
        }

        $columns = $this->getTextRow((array)array_shift($table));
        $rows = [];

        foreach (array_slice($table, 0, $limit) as $row) {
            $rows[] = $this->getTextRow((array)$row);
        }

        return [
            'report_id' => (string)$reportId,
            'type' => (string)$report->get('report_type'),
            'columns' => $columns,
            'rows' => $rows,
            'total_rows' => count($table),
            'truncated' => count($table) > $limit,
            'url' => Core_Webservice_Helper::getDetailUrl(self::MODULE_NAME, $reportId),
        ];
    }

    /**
     * Checks that Reporting is active and the session user may use it.
     *
     * @return void
     * @throws WebServiceException ACCESS_DENIED otherwise.
     */
    protected function checkModuleAccess(): void
    {
        if (!vtlib_isModuleActive(self::MODULE_NAME) || 'yes' !== isPermitted(self::MODULE_NAME, 'DetailView')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to use reports.');
        }
    }

    /**
     * Converts the cells of a report table row to plain text.
     *
     * @param array $row Cells with display values.
     * @return string[]
     */
    protected function getTextRow(array $row): array
    {
        $values = [];

        foreach ($row as $value) {
            $values[] = is_scalar($value) ? Core_Webservice_Helper::convertHtmlToText((string)$value) : '';
        }

        return $values;
    }
}
