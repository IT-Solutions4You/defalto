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
 * Form of the approval rule of a module. Changing the status field or a grid field posts the form back here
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
        $checkConfig = (array)$config['check_config'];

        foreach (['status_field', 'check'] as $key) {
            if ($request->has($key)) {
                $config[$key] = (string)$request->get($key);
            }
        }

        foreach (['row_field', 'column_field'] as $key) {
            if ($request->has($key)) {
                $checkConfig[$key] = (string)$request->get($key);
            }
        }

        $checkConfig += [
            'row_field' => 'productcategory',
            'column_field' => '',
            'default_row' => '',
            'default_column' => '',
            'skip_rows' => [],
            'skip_services' => 1,
            'limits' => [],
        ];
        $rowValues = $settingsModel->getPicklistValues('Products', (string)$checkConfig['row_field']);
        $columnValues = $settingsModel->getColumnValues($sourceModule, (string)$checkConfig['column_field']);
        $gridColumns = $columnValues ?: ['' => vtranslate('LBL_LIMIT', $qualifiedModuleName)];
        $gridRows = [];

        foreach ($rowValues as $rowValue => $rowLabel) {
            $cells = [];

            foreach (array_keys($gridColumns) as $columnValue) {
                $cells[] = (string)($checkConfig['limits'][$rowValue][$columnValue] ?? '');
            }

            $gridRows[] = ['value' => $rowValue, 'label' => $rowLabel, 'cells' => $cells];
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('SOURCE_MODULE', $sourceModule);
        $viewer->assign('RULE', $rule);
        $viewer->assign('CONFIG', $config);
        $viewer->assign('CHECK_CONFIG', $checkConfig);
        $viewer->assign('STATUS_FIELDS', $settingsModel->getPicklistFields($sourceModule));
        $viewer->assign('STATUS_VALUES', $settingsModel->getPicklistValues($sourceModule, (string)$config['status_field']));
        $viewer->assign('USERS', $settingsModel->getUsers());
        $viewer->assign('CHECK_TYPES', Approvals_Check_Model::TYPES);
        $viewer->assign('ROW_FIELDS', $settingsModel->getPicklistFields('Products'));
        $viewer->assign('ROW_VALUES', $rowValues);
        $viewer->assign('COLUMN_FIELDS', $settingsModel->getColumnFields($sourceModule));
        $viewer->assign('COLUMN_VALUES', $columnValues);
        $viewer->assign('GRID_COLUMNS', $gridColumns);
        $viewer->assign('GRID_ROWS', $gridRows);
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
