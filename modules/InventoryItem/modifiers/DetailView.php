<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_DetailView_Modifier implements Core_Modifier_Interface
{
    protected array $specialTreatmentFields = ['discount', 'overall_discount',];

    /**
     * @inheritDoc
     */
    public function modifyProcess(Vtiger_Viewer $viewer, Vtiger_Request $request): void
    {
    }

    /**
     * Allows display of InventoryItem Block in other modules
     *
     * @param Vtiger_Viewer  $viewer
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function modifyShowModuleDetailView(Vtiger_Viewer $viewer, Vtiger_Request $request)
    {
        $recordId = (int)$request->get('record');
        // Button Recalculate automatic discounts: enabled module, discounts in use, editable items and no locked status
        $viewer->assign('AUTO_DISCOUNTS_RECALCULABLE', InventoryItem_Discount_Model::isRecalculationAvailable($recordId));

        if (InventoryItem_Module_Model::isSimplifiedBlock()) {
            // Simplified block is read-only here, items are changed in the edit view
            $viewer->assign('SIMPLIFIED_ITEMS', InventoryItem_SimplifiedItems_Model::getDisplayRows($recordId));
            InventoryItem_SimplifiedItems_Model::assignCommon($viewer);
            InventoryItem_SimplifiedItems_Model::assignTotals($viewer, $recordId);

            return;
        }

        $viewer->assign('ITEM_MODULES', InventoryItem_ItemModules_Model::getItemModules());
        $viewer->assign('EXCLUDED_FIELDS', InventoryItem_Field_Model::excludedFields);
        $viewer->assign('TOTAL_FIELDS', InventoryItem_Field_Model::totalFields);
        $viewer->assign('SPECIAL_TREATMENT_FIELDS', $this->specialTreatmentFields);
        $viewer->assign('EMPTY_ROW', InventoryItem_Detail_Helper::getEmptyRow());
        $viewer->assign('CURRENT_USER_MODEL', Users_Record_Model::getCurrentUserModel());
        $selectedFields = InventoryItem_Module_Model::getSelectedFields(gettabid($request->getModule()));
        $selectedFieldsCount = count($selectedFields);

        foreach ($selectedFields as $value) {
            if (in_array($value, InventoryItem_Field_Model::preventDisplay)) {
                $selectedFieldsCount--;
            }
        }

        if (in_array('description', $selectedFields)) {
            $viewer->assign('DESCRIPTION_ALLOWED', true);
            $key = array_search('description', $selectedFields);

            if ($key !== false) {
                unset($selectedFields[$key]);
            }
        }

        $items = InventoryItem_Utils_Helper::fetchItems($recordId);

        $viewer->assign('INVENTORY_ITEMS', $items);
        $viewer->assign('INVENTORY_ITEMS_COUNT', count($items));

        $recordModel = Vtiger_Record_Model::getCleanInstance('InventoryItem');
        // Items block only displays values, so columns depend on view permission (read-only fields like unit price stay visible)
        $recordStructureInstance = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($recordModel);
        $recordStructure = [];

        foreach ($recordStructureInstance->getStructure() as $value) {
            foreach ($value as $key2 => $value2) {
                $recordStructure[$key2] = $value2;
            }
        }

        foreach ($selectedFields as $fieldName) {
            if (!isset($recordStructure[$fieldName])) {
                unset($selectedFields[$fieldName]);
                $selectedFieldsCount--;
            }
        }

        $discountViewable = InventoryItem_ParentEntity_Model::isDiscountViewable();
        $overallDiscountViewable = InventoryItem_ParentEntity_Model::isOverallDiscountViewable($recordId);
        $hiddenColumns = [];

        if (!$discountViewable) {
            $hiddenColumns = array_merge(InventoryItem_ParentEntity_Model::itemDiscountFields, ['price_after_discount']);
        }

        if (!$overallDiscountViewable) {
            $hiddenColumns = array_merge($hiddenColumns, ['overall_discount', 'overall_discount_amount', 'price_after_overall_discount']);
        }

        foreach ($selectedFields as $key => $fieldName) {
            if (in_array($fieldName, $hiddenColumns, true)) {
                unset($selectedFields[$key]);

                if (!in_array($fieldName, InventoryItem_Field_Model::preventDisplay)) {
                    $selectedFieldsCount--;
                }
            }
        }

        // Hidden columns still need their inputs in the table, because totals are recalculated from them
        foreach (array_merge($hiddenColumns, InventoryItem_ParentEntity_Model::itemCalculatedDiscountFields) as $fieldName) {
            if (empty($recordStructure[$fieldName])) {
                $fieldModel = $recordModel->getModule()->getField($fieldName);

                if ($fieldModel) {
                    $recordStructure[$fieldName] = $fieldModel;
                }
            }
        }

        $viewer->assign('HIDDEN_DISCOUNT_COLUMNS', $hiddenColumns);
        $viewer->assign('DISCOUNT_VIEWABLE', $discountViewable);
        $viewer->assign('DISCOUNT_EDITABLE', InventoryItem_ParentEntity_Model::isDiscountEditable());
        $viewer->assign('OVERALL_DISCOUNT_VIEWABLE', $overallDiscountViewable);
        $viewer->assign('OVERALL_DISCOUNT_EDITABLE', InventoryItem_ParentEntity_Model::isOverallDiscountEditable($recordId));
        $viewer->assign('INVENTORY_ITEM_COLUMNS', $selectedFields);
        $viewer->assign('FINALS_COLSPAN', $selectedFieldsCount);
        $viewer->assign('INVENTORY_ITEM_RECORD_STRUCTURE', $recordStructure);

        $currentUser = Users_Record_Model::getCurrentUserModel();
        $entityRecordModel = Vtiger_Record_Model::getInstanceById($recordId);
        $overallDiscount = $entityRecordModel->get('overall_discount');
        $overallDiscountAmount = $entityRecordModel->get('overall_discount_amount');
        $adjustment = $entityRecordModel->get('adjustment');
        $margin = (float)$entityRecordModel->get('margin');
        $marginAmount = (float)$entityRecordModel->get('margin_amount');
        $marginCombined = (string)$entityRecordModel->get('margin_combined');
        $decimals = InventoryItem_Utils_Helper::fetchDecimals();
        $marginDecimals = $decimals['margin'] ?? 2;

        if (!$overallDiscount) {
            $overallDiscount = 0;
        }

        if (!$overallDiscountAmount) {
            $overallDiscountAmount = 0;
        }

        if (!$adjustment) {
            $adjustment = 0;
        }

        if ($marginCombined === '') {
            $marginCombined = InventoryItem_Utils_Helper::buildMarginCombinedValue($marginAmount, $margin, $currentUser);
        }

        $viewer->assign('ITEMS_EDITABLE', InventoryItem_ParentEntity_Model::isParentEditable($recordId));
        $viewer->assign('RECORD', $entityRecordModel);
        $viewer->assign('SUBTOTAL_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('price_after_discount', $currentUser));
        $viewer->assign('OVERALL_DISCOUNT', number_format($overallDiscount, 2));
        $viewer->assign('OVERALL_DISCOUNT_AMOUNT', number_format($overallDiscountAmount, 2));
        $viewer->assign('OVERALL_DISCOUNT_AMOUNT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('overall_discount_amount', $currentUser, true));
        $viewer->assign('PRICE_WITHOUT_VAT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('price_after_overall_discount', $currentUser));
        $viewer->assign('VAT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('tax_amount', $currentUser));
        $viewer->assign('PRICE_TOTAL_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('price_total', $currentUser));
        $viewer->assign('ADJUSTMENT', number_format($adjustment, 2));
        $viewer->assign('ADJUSTMENT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('adjustment', $currentUser, true));
        $viewer->assign('GRAND_TOTAL_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('grand_total', $currentUser));
        $viewer->assign('TOTAL_MARGIN_DISPLAY', number_format($margin, $marginDecimals, '.', ''));
        $viewer->assign('TOTAL_MARGIN_COMBINED_DISPLAY', $marginCombined);
        $viewer->assign('PRICEBOOKS', InventoryItem_Detail_Helper::fetchPriceBooks($request));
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
            'modules.Vtiger.resources.Detail',
            'modules.InventoryItem.resources.Discounts',
            'modules.InventoryItem.resources.InventoryItemDetail',
            'modules.Vtiger.resources.Popup',
            'modules.InventoryItem.resources.ItemsPopup',
            'modules.InventoryItem.resources.Conversion',
        ];
        $jsFileNames = array_merge($jsFileNames, $myJsFileNames);
    }

    public function modifyGetHeaderCss(array &$cssFileNames, Vtiger_Request $request): void
    {
        $layout = Vtiger_Viewer::getLayoutName();
        $cssFileNames[] = "layouts.$layout.modules.InventoryItem.resources.Detail";
    }
}
