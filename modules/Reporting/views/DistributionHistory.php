<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Read-only distribution history, opened from the report's More menu. */
class Reporting_DistributionHistory_View extends Vtiger_Index_View
{
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
    }

    public function postProcess(Vtiger_Request $request): void
    {
    }

    public function checkPermission(Vtiger_Request $request): bool
    {
        Reporting_Distribution_Model::checkAdministrator((int)$request->getRecord());

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $recordId = (int)$request->getRecord();
        $scheduleModel = Reporting_Schedule_Model::getInstance();
        $schedule = $scheduleModel->getForReport($recordId);
        $viewer = $this->getViewer($request);
        $viewer->assign('REPORT', Vtiger_Record_Model::getInstanceById($recordId, 'Reporting'))
            ->assign('HISTORY', Reporting_DistributionRun_Model::getInstance()->getHistory($recordId))
            ->assign('DISTRIBUTION_LANGUAGE', 'Settings:Reporting')
            ->assign('NEXT_RUN', $scheduleModel->getNextRunDisplay($schedule));
        $viewer->view('DistributionHistory.tpl', 'Reporting');
    }
}
