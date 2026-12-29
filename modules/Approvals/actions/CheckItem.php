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
 * Checks an item while it is edited in a document (item window or simplified product block) and returns a notice when
 * its discount is over the limit of the approval rule (nothing is saved). The document may be new (source_module
 * instead of source_record); the account, currency, date and adjustment of the edit form win over the stored ones.
 */
class Approvals_CheckItem_Action extends Core_Controller_Action
{
    /**
     * The user must be able to edit the document, or to create one of the module for a new document.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $recordId = (int)$request->get('source_record');

        if ($recordId) {
            $moduleName = isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';
            $permitted = $moduleName && Users_Privileges_Model::isPermitted($moduleName, 'EditView', $recordId);
        } else {
            $moduleName = (string)$request->get('source_module');
            $permitted = in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true) && Users_Privileges_Model::isPermitted($moduleName, 'CreateView');
        }

        if (!$permitted) {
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
        $recordId = (int)$request->get('source_record');
        $itemModule = Vtiger_Module_Model::getInstance('InventoryItem');
        $item = [
            'productid' => (int)$request->get('productid'),
            'pricebookid' => (int)$request->get('pricebookid'),
            'discount_type' => (string)$request->get('discount_type'),
        ];

        // Numbers come in the user's number format, like when the item window saves the item; the simplified block
        // posts plain numbers (a decimal point or comma), like its rows
        $plainNumbers = (bool)$request->get('plain_numbers');

        foreach (['quantity', 'price', 'discount', 'discount_amount', 'overall_discount'] as $fieldName) {
            $fieldModel = $itemModule->getField($fieldName);
            $value = $request->get($fieldName);

            if ($plainNumbers) {
                $item[$fieldName] = (float)str_replace(',', '.', trim((string)$value));
            } else {
                $item[$fieldName] = $fieldModel ? $fieldModel->getUITypeModel()->getRequestValue($value) : $value;
            }
        }

        $document = [
            'module' => $recordId ? '' : (string)$request->get('source_module'),
            'date' => InventoryItem_Discount_Model::getDocumentDate($recordId, $request),
        ];

        if ($request->has(InventoryItem_Discount_Model::PARENT_ACCOUNT_FIELD) || !$recordId) {
            $document[InventoryItem_Discount_Model::PARENT_ACCOUNT_FIELD] = InventoryItem_Discount_Model::getAccountIdForRequest($request, $recordId);
        }

        if ($request->has('currency_id')) {
            $document['currency_id'] = (int)$request->get('currency_id');
        }

        // The simplified block sends the adjustment and the item totals as plain numbers (dot as the decimal point)
        foreach (['adjustment', 'items_total'] as $name) {
            if ($request->has($name) && '' !== (string)$request->get($name)) {
                $document[$name] = (float)$request->get($name);
            }
        }

        $response = new Vtiger_Response();
        $response->setResult(Approvals_Process_Model::getInstance()->checkItem($recordId, $item, $document));
        $response->emit();
    }
}
