<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_EditView_Modifier implements Core_Modifier_Interface
{
    /**
     * @inheritDoc
     */
    public function modifyProcess(Vtiger_Viewer $viewer, Vtiger_Request $request): void
    {
        $isSimplified = InventoryItem_Module_Model::isSimplifiedBlock();
        $viewer->assign('SIMPLIFIED_BLOCK', $isSimplified);
        $this->assignAutoDiscounts($viewer, $request);

        if (!$isSimplified) {
            return;
        }

        $recordId = (int)$request->get('record');
        $rows = InventoryItem_SimplifiedItems_Model::getRows($recordId ?: InventoryItem_SimplifiedItems_Model::getSourceRecordId($request));

        if (!$recordId) {
            // Items copied from another document become new rows of the new document
            // An automatic discount is not posted, so the server decides it again for the account of the new document
            $rows = array_map(
                static fn(array $row) => array_merge($row, ['id' => 0], InventoryItem_Discount_Model::isAutomatic($row) ? ['discount_input' => ''] : []),
                $rows
            );
        }

        $viewer->assign('SIMPLIFIED_ITEMS', $rows);
        $viewer->assign('ITEM_MODULES', InventoryItem_ItemModules_Model::getItemModules());
        // Same rule as the standard block: the buttons that add items are available when the user can edit the document
        $viewer->assign('ITEMS_EDITABLE', !$recordId || InventoryItem_ParentEntity_Model::isParentEditable($recordId));
        InventoryItem_SimplifiedItems_Model::assignCommon($viewer);
        $viewer->assign('SIMPLIFIED_PRICEBOOKS', InventoryItem_Detail_Helper::fetchPriceBooksWithCurrency());
        $viewer->assign('SIMPLIFIED_DECIMALS', InventoryItem_Utils_Helper::fetchDecimals());
    }

    /**
     * Automatic discounts of a saved document: the Recalculate button (simplified block) and the status field with its
     * locked states, the edit view sends the selected status with the preview of the recalculation
     *
     * @param Vtiger_Viewer  $viewer
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    protected function assignAutoDiscounts(Vtiger_Viewer $viewer, Vtiger_Request $request): void
    {
        $moduleName = $request->getModule();
        $recordId = $request->get('isDuplicate') ? 0 : (int)$request->get('record');

        $viewer->assign('AUTO_DISCOUNTS_RECALCULABLE', $recordId && InventoryItem_Discount_Model::isRecalculationPermitted($recordId));
        $viewer->assign('AUTO_DISCOUNTS_LOCKED', $recordId && InventoryItem_Discount_Model::isParentLocked($recordId));
        $viewer->assign('AUTO_DISCOUNTS_STATUS_FIELD', InventoryItem_Discount_Model::getStatusField($moduleName));
        $viewer->assign('AUTO_DISCOUNTS_DATE_FIELD', InventoryItem_Discount_Model::getDocumentDateField($moduleName));
        $viewer->assign('AUTO_DISCOUNTS_ENABLED', InventoryItem_Discount_Model::isEnabledForModule($moduleName));
        // Items over the discount limits of an approval rule get a notice in the simplified product block
        $viewer->assign('AUTO_DISCOUNTS_APPROVALS_CHECK', vtlib_isModuleActive('Approvals') && Approvals_Process_Model::getInstance()->isItemCheckActive($moduleName));
        $viewer->assign('AUTO_DISCOUNTS_LOCKED_STATES_JSON', json_encode(array_values(InventoryItem_Discount_Model::getLockedStates()[$moduleName] ?? []), JSON_UNESCAPED_UNICODE));
    }

    /**
     * The JS strings of the items block (automatic discounts) for the page of the document module
     *
     * @param Vtiger_Viewer  $viewer
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function modifyPreProcess(Vtiger_Viewer $viewer, Vtiger_Request $request): void
    {
        InventoryItem_Module_Model::addJSLanguageStrings($viewer);
    }

    /**
     * Modifies an array of .js files that should be loaded so that the InventoryItem block could provide its functionality
     *
     * @param array          $jsFileNames
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function modifyGetHeaderScripts(array &$jsFileNames, Vtiger_Request $request): void
    {
        $myJsFileNames = [
            'modules.InventoryItem.resources.Discounts',
            'modules.InventoryItem.resources.InventoryItemEdit',
        ];

        if (InventoryItem_Module_Model::isSimplifiedBlock()) {
            $myJsFileNames[] = 'modules.InventoryItem.resources.SimplifiedEdit';
        }

        $jsFileNames = array_merge($jsFileNames, $myJsFileNames);
    }
}