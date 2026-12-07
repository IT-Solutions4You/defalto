<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Vtiger_TooltipAjax_View extends Vtiger_PopupAjax_View
{
    public function isSessionReadOnly(Vtiger_Request $request): bool
    {
        return static::class === self::class
            && !Core_Modifiers_Model::hasForClass(static::class, $request->getModule());
    }

    /**
     * @inheritDoc
     */
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
    }

    /**
     * @inheritDoc
     */
    public function postProcess(Vtiger_Request $request): void
    {
    }

    function process(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $moduleName = $request->getModule();

        $this->initializeListViewContents($request, $viewer);

        Core_Modifiers_Model::modifyForClass(get_class($this), 'process', $request->getModule(), $viewer, $request);

        echo $viewer->view('TooltipContents.tpl', $moduleName, true);
    }

    public function initializeListViewContents(Vtiger_Request $request, Vtiger_Viewer $viewer)
    {
        $moduleName = $this->getModule($request);
        $recordId = $request->get('record');

        $tooltipViewModel = Vtiger_TooltipView_Model::getInstance($moduleName, $recordId);

        $viewer->assign('MODULE', $moduleName);
        $viewer->assign('MODULE_MODEL', $tooltipViewModel->getRecord()->getModule());

        $viewer->assign('TOOLTIP_FIELDS', $tooltipViewModel->getFields());
        $viewer->assign('RECORD', $tooltipViewModel->getRecord());
        $viewer->assign('RECORD_STRUCTURE', $tooltipViewModel->getStructure());
        $viewer->assign('RECORD_ID', $recordId);

        $viewer->assign('USER_MODEL', Users_Record_Model::getCurrentUserModel());
    }
}
