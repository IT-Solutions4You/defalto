<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_Detail_View extends Vtiger_Detail_View
{
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderScripts($request), $this->checkAndConvertJsScripts(['modules.Appointments.resources.Invitation']));
    }

    public function getOverlayHeaderScripts(Vtiger_Request $request)
    {
        return array_merge(parent::getOverlayHeaderScripts($request), $this->checkAndConvertJsScripts(['modules.Appointments.resources.Invitation']));
    }

    public function getQuickPreviewHeaderScripts(Vtiger_Request $request)
    {
        return array_merge(parent::getQuickPreviewHeaderScripts($request), $this->checkAndConvertJsScripts(['modules.Appointments.resources.Invitation']));
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function process(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $viewer->assign('RECURRING_INFORMATION', Appointments_Recurrence_Model::getRecurrenceInformation($request));

        parent::process($request);
    }

    /**
     * @param $recordModel
     *
     * @return string
     */
    public function isAjaxEnabled($recordModel)
    {
        return false;
    }
}
