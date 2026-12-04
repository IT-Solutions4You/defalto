<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Webservice operation `report_list`: Reporting reports the session user may view.
 *
 * @param string $search Text in the report name or description; empty for all reports.
 * @param Users $user Session user.
 * @return array{reports: array}
 * @throws Exception On access errors.
 */
function vtws_report_list($search, $user)
{
    return ['reports' => Reporting_Webservice_Model::getInstance()->getReports((string)$search)];
}

/**
 * Webservice operation `report_run`: runs a report with its own filters and returns its rows as plain text.
 *
 * @param string $report_id Report record id from report_list.
 * @param string $limit Maximum number of rows (1-200, default 50).
 * @param Users $user Session user.
 * @return array
 * @throws Exception On access or parameter errors.
 */
function vtws_report_run($report_id, $limit, $user)
{
    return Reporting_Webservice_Model::getInstance()->getReportResult((int)$report_id, (int)$limit);
}
