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
 * Adds a module offered by Settings_CustomerPortal_Module_Model::getAvailablePortalModules() to the portal settings.
 */
class Settings_CustomerPortal_AddModule_Action extends Settings_Vtiger_Index_Action
{
    /**
     * Adds the module, hidden until the administrator turns it on.
     *
     * @param Vtiger_Request $request Request with module_name
     * @return void
     * @throws Exception LBL_PORTAL_ADD_MODULE_INVALID for a module that cannot be added
     */
    public function process(Vtiger_Request $request)
    {
        $moduleModel = Settings_Vtiger_Module_Model::getInstance($request->getModule(false));
        $moduleName = (string)$request->get('module_name');

        if (!array_key_exists($moduleName, $moduleModel->getAvailablePortalModules()) || !$moduleModel->addPortalModule($moduleName)) {
            throw new Exception(vtranslate('LBL_PORTAL_ADD_MODULE_INVALID', $request->getModule(false)));
        }

        $response = new Vtiger_Response();
        $response->setResult(['success' => true, 'module' => $moduleName]);
        $response->emit();
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
