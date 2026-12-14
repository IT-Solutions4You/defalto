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
 * Checks an item while it is edited in the item window of a document and returns a notice when its discount is over
 * the limit of the approval rule (nothing is saved).
 */
class Approvals_CheckItem_Action extends Core_Controller_Action
{
    /**
     * The user must see the document.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $recordId = (int)$request->get('source_record');
        $moduleName = $recordId && isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';

        if (!$moduleName || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView', $recordId)) {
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
        $itemModule = Vtiger_Module_Model::getInstance('InventoryItem');
        $item = [
            'productid' => (int)$request->get('productid'),
            'pricebookid' => (int)$request->get('pricebookid'),
            'discount_type' => (string)$request->get('discount_type'),
        ];

        // Numbers come in the user's number format, like when the item window saves the item
        foreach (['quantity', 'price', 'discount', 'discount_amount', 'overall_discount'] as $fieldName) {
            $fieldModel = $itemModule->getField($fieldName);
            $value = $request->get($fieldName);
            $item[$fieldName] = $fieldModel ? $fieldModel->getUITypeModel()->getRequestValue($value) : $value;
        }

        $response = new Vtiger_Response();
        $response->setResult(Approvals_Process_Model::getInstance()->checkItem((int)$request->get('source_record'), $item));
        $response->emit();
    }
}
