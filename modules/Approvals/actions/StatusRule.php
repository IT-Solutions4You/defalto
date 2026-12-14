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
 * Returns the status values of the active approval rule of a module for the forms (Approvals.js): the status field,
 * the initial status of new records, the status values the approval process sets itself and the status values a user
 * may choose in each status. The forms only hide the
 * values; the record action rules and the handler enforce them on save.
 */
class Approvals_StatusRule_Action extends Core_Controller_Action
{
    /**
     * The user must have access to the module.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $moduleName = (string)$request->get('source_module');

        if (!in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true) || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView')) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return true;
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $rule = Approvals_Rule_Model::getActiveInstance((string)$request->get('source_module'));
        $result = ['active' => false];

        if ($rule && $rule->getStatusField()) {
            $result = [
                'active' => true,
                'status_field' => $rule->getStatusField(),
                'initial_value' => $rule->appliesToNewRecords() ? $rule->getInitialValue() : '',
                'system_values' => $rule->getSystemValues(),
                'transitions' => (object)$rule->getTransitions(),
                'trigger_values' => (array)$rule->getConfigValue('trigger_values'),
            ];
        }

        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }
}
