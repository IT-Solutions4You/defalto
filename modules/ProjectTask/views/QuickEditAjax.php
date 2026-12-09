<?php
/**********************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *********************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class ProjectTask_QuickEditAjax_View extends Vtiger_IndexAjax_View
{
    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $moduleName = $request->getModule();

        $recordId = (int)$request->get('record');

        if (!ProjectTask_Record_Model::isQuickEditPermitted($recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED', $moduleName));
        }

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $projectId = $request->get('parentid');
        $recordId = $request->get('record');

        if ($recordId) {
            $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
        } else {
            $recordModel = Vtiger_Record_Model::getCleanInstance($moduleName);
        }

        $moduleModel = $recordModel->getModule();

        $fieldList = $moduleModel->getFields();
        $fieldsInfo = [];
        foreach ($fieldList as $name => $model) {
            $fieldsInfo[$name] = $model->getFieldInfo();
        }
        $requestFieldList = array_intersect_key($request->getAll(), $fieldList);

        if ($projectId) {
            if ($recordId && (int)$recordModel->get('projectid') !== (int)$projectId) {
                throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
            }

            $recordModel->set('projectid', $projectId);
        }

        $recordStructureInstance = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($recordModel, 'GanttQuickEdit');
        $structure = Core_RecordActionPermission_Model::getInstance()->applyLockedFields(
            [$recordStructureInstance->getStructure()],
            (int)$recordId
        )[0];
        $picklistDependencyDatasource = Vtiger_DependencyPicklist::getPicklistDependencyDatasource($moduleName);

        $viewer = $this->getViewer($request);
        $viewer->assign('PICKIST_DEPENDENCY_DATASOURCE', Vtiger_Functions::jsonEncode($picklistDependencyDatasource));
        $viewer->assign('RECORD', $recordId);
        $viewer->assign('CURRENTDATE', date('Y-n-j'));
        $viewer->assign('MODULE', $moduleName);
        $viewer->assign('SINGLE_MODULE', 'SINGLE_' . $moduleName);
        $viewer->assign('MODULE_MODEL', $moduleModel);
        $viewer->assign('RECORD_STRUCTURE_MODEL', $recordStructureInstance);
        $viewer->assign('RECORD_STRUCTURE', $structure);
        $viewer->assign('USER_MODEL', Users_Record_Model::getCurrentUserModel());

        $viewer->assign('SCRIPTS', $request->get('chart') ? [] : $this->getHeaderScripts($request));

        $viewer->assign('MAX_UPLOAD_LIMIT_MB', Vtiger_Util_Helper::getMaxUploadSize());
        $viewer->assign('MAX_UPLOAD_LIMIT', Vtiger_Util_Helper::getMaxUploadSizeInBytes());
        $viewer->assign('RETURN_VIEW', $request->get('returnview'));
        $viewer->assign('RETURN_MODE', $request->get('returnmode'));
        $viewer->assign('RETURN_MODULE', $request->get('returnmodule'));
        $viewer->assign('RETURN_RECORD', $request->get('returnrecord'));
        $viewer->assign('FIELDS_INFO', json_encode($fieldsInfo));

        Core_Modifiers_Model::modifyForClass(get_class($this), 'process', $request->getModule(), $viewer, $request);

        $viewer->view('QuickEdit.tpl', $moduleName);
    }

    /**
     * @inheritDoc
     */
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        $moduleName = $request->getModule();
        $jsFileNames = [
            'modules.Vtiger.resources.Edit',
            'modules.ProjectTask.resources.Edit',
            'modules.ProjectTask.resources.QuickEdit',
        ];

        Core_Modifiers_Model::modifyVariableForClass(get_class($this), 'getHeaderScripts', $request->getModule(), $jsFileNames, $request);

        return $this->checkAndConvertJsScripts($jsFileNames);
    }
}
