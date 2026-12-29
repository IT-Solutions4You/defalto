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
 * Saves the definition tab of a record: `record` and `rows` (item_module, category, discount, max_discount).
 */
class Discounts_DefinitionSave_Action extends Core_Controller_Action
{
    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView', 'record_parameter' => 'record'];

        return $permissions;
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception with a translated message on invalid values
     */
    public function process(Vtiger_Request $request): void
    {
        $recordId = (int)$request->get('record');

        if ('Discounts' !== getSalesEntityType($recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        Discounts_Definition_Model::getInstance()->saveRows($recordId, array_filter((array)$request->get('rows')));

        $response = new Vtiger_Response();
        $response->setResult(true);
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
