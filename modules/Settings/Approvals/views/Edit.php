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
 * Form of the approval rule of a module. Changing the status field posts the form back here
 * (reload=1), so the value lists match the new field and the values already entered are kept.
 */
class Settings_Approvals_Edit_View extends Settings_Vtiger_Index_View
{
    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $qualifiedModuleName = $request->getModule(false);
        $sourceModule = (string)$request->get('sourceModule');

        if (!in_array($sourceModule, Approvals_Install_Model::SUPPORTED_MODULES, true)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $settingsModel = Settings_Approvals_Module_Model::getInstance();
        $rule = Approvals_Rule_Model::getInstance($sourceModule);

        if ($request->get('reload')) {
            // Unsaved values of the form; the stored rule is not changed
            $data = $request->getAll();
            $rule = clone $rule;
            $rule->setConfig($settingsModel->getConfigFromData($sourceModule, $data));
            $rule->setActive(!empty($data['active']));
        }

        $config = $rule->getConfig();

        foreach (['status_field', 'check'] as $key) {
            if ($request->has($key)) {
                $config[$key] = (string)$request->get($key);
            }
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('SOURCE_MODULE', $sourceModule);
        $viewer->assign('RULE', $rule);
        $viewer->assign('CONFIG', $config);
        $viewer->assign('STATUS_FIELDS', $settingsModel->getPicklistFields($sourceModule));
        $viewer->assign('STATUS_VALUES', $settingsModel->getPicklistValues($sourceModule, (string)$config['status_field']));
        $viewer->assign('USERS', $settingsModel->getUsers());
        $viewer->assign('CHECK_TYPES', Approvals_Check_Model::TYPES);
        $viewer->assign('PHASES', Approvals_Rule_Model::PHASES);
        $viewer->assign('ACTIONS', $settingsModel->getActions());
        $viewer->assign('MODULE_MODEL', $settingsModel);
        $viewer->assign('MODULE', $request->getModule());
        $viewer->assign('QUALIFIED_MODULE', $qualifiedModuleName);

        $viewer->view('Edit.tpl', $qualifiedModuleName);
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return array
     */
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        $headerScriptInstances = parent::getHeaderScripts($request);
        $jsScriptInstances = $this->checkAndConvertJsScripts(['modules.Settings.Approvals.resources.Edit']);

        return array_merge($headerScriptInstances, $jsScriptInstances);
    }
}
