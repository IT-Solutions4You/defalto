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
 * Saves the approval rule of a module and returns to the overview.
 */
class Settings_Approvals_Save_Action extends Settings_Vtiger_Index_Action
{
    /**
     * Requires the CSRF token of a write request.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $sourceModule = (string)$request->get('sourceModule');

        if (!in_array($sourceModule, Approvals_Install_Model::SUPPORTED_MODULES, true)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $settingsModel = Settings_Approvals_Module_Model::getInstance();
        $data = $request->getAll();
        $rule = Approvals_Rule_Model::getInstance($sourceModule);
        $rule->setConfig($settingsModel->getConfigFromData($sourceModule, $data));
        $settingsModel->validateConfig($sourceModule, $data, $rule->getConfig());
        $rule->setActive(!empty($request->get('active')));
        $rule->saveRule();
        $rule->reprocessRecords();

        header('Location: ' . $settingsModel->getDefaultUrl());
    }
}
