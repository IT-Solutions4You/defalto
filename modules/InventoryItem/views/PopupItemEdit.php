<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_PopupItemEdit_View extends Vtiger_Footer_View
{
    protected array $hardCodedFields = [
        'productid',
        'description',
        'quantity',
        'unit',
        'price',
        'subtotal',
        'discount',
        'discount_amount',
        'price_after_discount',
        'overall_discount',
        'overall_discount_amount',
        'price_after_overall_discount',
        'discounts_amount',
        'tax',
        'tax_amount',
        'price_total',
        'purchase_cost',
        'margin',
        'margin_amount',
        'sequence',
    ];
    protected array $hiddenSelectedFields = [
        'purchase_cost_amount',
        'margin_combined',
    ];

    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);

        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView'];

        return $permissions;
    }

    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        parent::checkPermission($request);

        $sourceRecordId = (int)$request->get('source_record');
        InventoryItem_ParentEntity_Model::requireEditableParent($sourceRecordId, (string)$request->get('source_module'));

        if ($request->get('record')) {
            InventoryItem_ParentEntity_Model::requireItemsOfParent([$request->get('record')], $sourceRecordId);
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $moduleName = $request->getModule();
        $recordId = $request->get('record');

        if ($recordId) {
            $recordModel = Vtiger_Record_Model::getInstanceById($recordId);
            $productId = $recordModel->get('productid');

            if ($productId) {
                $itemType = getSalesEntityType($productId);
            } else {
                $itemType = '';
            }
        } else {
            $recordModel = Vtiger_Record_Model::getCleanInstance('InventoryItem');
            $itemType = $request->get('item_type');
        }

        $itemData = $this->getItemData($recordId);

        if ($request->get('duplicate') == true) {
            $recordModel->set('sequence', '');
            $recordModel->set('id', '');
            $recordId = '';
            $itemData['sequence'] = '';
            $itemData['inventoryitemid'] = '';
        }

        $selectedFields = InventoryItem_Module_Model::getSelectedFields(getTabid($request->get('source_module')));
        $recordStructureInstance = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($recordModel, Vtiger_RecordStructure_Model::RECORD_STRUCTURE_MODE_EDIT);
        $recordStructure = [];

        foreach ($recordStructureInstance->getStructure() as $value) {
            foreach ($value as $key2 => $value2) {
                $recordStructure[$key2] = $value2;
            }
        }

        // Unit price the profile only allows to view: show it read-only, so the price of the selected item is filled in and totals are calculated
        $priceReadOnly = false;
        $priceLocked = false;

        if (empty($recordStructure['price'])) {
            $priceFieldModel = $recordModel->getModule()->getField('price');

            if ($priceFieldModel && $priceFieldModel->isViewable()) {
                $priceFieldModel->set('fieldvalue', $recordModel->get('price'));
                $recordStructure['price'] = $priceFieldModel;
                $priceReadOnly = true;
                $priceLocked = $this->isPriceLocked($recordModel, (int)$request->get('source_record'), (string)$request->get('source_module'));
            }
        }

        $sourceRecordId = (int)$request->get('source_record');
        $discountViewable = InventoryItem_ParentEntity_Model::isDiscountViewable();
        $overallDiscountViewable = InventoryItem_ParentEntity_Model::isOverallDiscountViewable($sourceRecordId);

        // Discount fields the profile only allows to view are shown read-only; the edit structure leaves them out
        $this->addViewableFields($recordStructure, $recordModel, $discountViewable, InventoryItem_ParentEntity_Model::itemDiscountFields);
        $this->addViewableFields($recordStructure, $recordModel, $discountViewable, ['price_after_discount']);
        $this->addViewableFields($recordStructure, $recordModel, $overallDiscountViewable, ['overall_discount', 'overall_discount_amount', 'price_after_overall_discount']);

        $hardFormattedRecordStructure = [];
        $processed = [];

        foreach ($this->hardCodedFields as $fieldName) {
            if (!$recordStructure[$fieldName]) {
                continue;
            }

            $label = vtranslate($recordStructure[$fieldName]->get('label'), 'InventoryItem');

            if ($fieldName === 'productid') {
                $seType = $itemType;
                $entityFieldNames = getEntityFieldNames($seType);
                $entityFieldName = $entityFieldNames['fieldname'];
                $entityField = Vtiger_Field_Model::getInstance($entityFieldName, Vtiger_Module_Model::getInstance($seType));
                $label = $entityFieldName;

                if ($entityField) {
                    $label = getTranslatedString($entityField->label, $seType);
                }
            }

            $hardFormattedRecordStructure[$fieldName] = [$label, $recordStructure[$fieldName]];
            $processed[] = $fieldName;
        }

        $structure = [];

        foreach ($selectedFields as $fieldName) {
            if (!isset($recordStructure[$fieldName]) || !$recordStructure[$fieldName]) {
                unset($selectedFields[$fieldName]);
                continue;
            }

            if (in_array($fieldName, $this->hiddenSelectedFields, true)) {
                continue;
            }

            if (in_array($fieldName, $processed)) {
                continue;
            }

            if (in_array($fieldName, $this->hardCodedFields)) {
                continue;
            }

            $label = vtranslate($recordStructure[$fieldName]->get('label'), 'InventoryItem');
            $structure[$fieldName] = [$label, $recordStructure[$fieldName]];
            $processed[] = $fieldName;
        }

        $sourceRecordModel = Vtiger_Record_Model::getInstanceById($request->get('source_record'), $request->get('source_module'));
        $currencyInfo = Vtiger_Functions::getCurrencyInfo($sourceRecordModel->get('currency_id'));
        $data = $request->get('data', []);

        if (isset($data['insert_after_sequence'])) {
            $viewer->assign('INSERT_AFTER_SEQUENCE', $data['insert_after_sequence']);
        }

        $viewer->assign('MODULE_NAME', $moduleName);
        $viewer->assign('MODULE', $moduleName);
        $viewer->assign('RECORD', $recordId);
        $viewer->assign('SOURCE_MODULE', $request->get('source_module'));
        $viewer->assign('SOURCE_RECORD', $request->get('source_record'));
        $viewer->assign('INVENTORY_ITEM_COLUMNS', $selectedFields);
        $viewer->assign('RECORD_STRUCTURE', $recordStructure);
        $viewer->assign('FORMATTED_RECORD_STRUCTURE', $structure);
        $viewer->assign('HARD_FORMATTED_RECORD_STRUCTURE', $hardFormattedRecordStructure);
        $viewer->assign('ITEM_TYPE', $itemType);
        $viewer->assign('CURRENCY_NAME', $currencyInfo['currency_name']);
        $viewer->assign('CURRENCY_SYMBOL', $currencyInfo['currency_symbol']);
        $viewer->assign('DATA', $itemData);
        $viewer->assign('USER_MODEL', Users_Record_Model::getCurrentUserModel());
        $viewer->assign('PRICE_READONLY', $priceReadOnly);
        $viewer->assign('PRICE_LOCKED', $priceLocked);
        $viewer->assign('DISCOUNT_VIEWABLE', $discountViewable);
        $viewer->assign('DISCOUNT_EDITABLE', InventoryItem_ParentEntity_Model::isDiscountEditable());
        $viewer->assign('OVERALL_DISCOUNT_VIEWABLE', $overallDiscountViewable);
        // Automatic discount of the saved item for the badge next to the discount; the auto_discount fields themselves are not in the form
        $autoDiscount = $itemData['auto_discount'] ?? null;
        $viewer->assign('AUTO_DISCOUNT', null === $autoDiscount || '' === $autoDiscount ? '' : (string)(float)$autoDiscount);
        $viewer->assign('AUTO_DISCOUNT_LABEL', InventoryItem_Discount_Model::getSourceLabel($itemData['auto_discount_source'] ?? null));
        // A change of the quantity asks for the automatic discount again (volume discounts), not on a locked document
        $viewer->assign('AUTO_DISCOUNT_REFRESH', InventoryItem_Discount_Model::isEnabledForModule((string)$request->get('source_module'))
            && !InventoryItem_Discount_Model::isParentLocked((int)$request->get('source_record')));

        Core_Modifiers_Model::modifyForClass(get_class($this), 'process', $request->getModule(), $viewer, $request);

        $viewer->view('PopupEdit.tpl', $moduleName);
    }

    /**
     * Adds fields missing in the edit structure, because the profile does not allow to edit them, but allows to view them.
     *
     * @param array               $recordStructure
     * @param Vtiger_Record_Model $recordModel
     * @param bool                $viewable
     * @param array               $fieldNames
     *
     * @return void
     */
    protected function addViewableFields(array &$recordStructure, Vtiger_Record_Model $recordModel, bool $viewable, array $fieldNames): void
    {
        if (!$viewable) {
            return;
        }

        foreach ($fieldNames as $fieldName) {
            $fieldModel = $recordStructure[$fieldName] ?? $recordModel->getModule()->getField($fieldName);

            if ($fieldModel && $fieldModel->isViewable()) {
                $fieldModel->set('fieldvalue', $recordModel->get($fieldName));
                $recordStructure[$fieldName] = $fieldModel;
            }
        }
    }

    /**
     * Read-only price of an existing item stays locked unless the item has no catalogue price (price on request)
     *
     * @param Vtiger_Record_Model $recordModel
     * @param int                 $sourceRecordId
     * @param string              $sourceModule
     *
     * @return bool
     */
    protected function isPriceLocked(Vtiger_Record_Model $recordModel, int $sourceRecordId, string $sourceModule): bool
    {
        $productId = (int)$recordModel->get('productid');

        if (!$productId || !$sourceRecordId) {
            return false;
        }

        $sourceRecordModel = Vtiger_Record_Model::getInstanceById($sourceRecordId, $sourceModule);
        $priceData = InventoryItem_Utils_Helper::decideItemPriceAndPriceBook(
            $productId,
            (int)$sourceRecordModel->get('currency_id'),
            (int)$sourceRecordModel->get('pricebookid')
        );

        return (float)$priceData['price'] > 0;
    }

    /**
     * @inheritDoc
     */
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
    }

    /**
     * @inheritDoc
     */
    public function postProcess(Vtiger_Request $request): void
    {
        $viewer = $this->getViewer($request);
        $moduleName = $request->getModule();

        Core_Modifiers_Model::modifyForClass(get_class($this), 'postProcess', $request->getModule(), $viewer, $request);

        $viewer->view('PopupItemEditFooter.tpl', $moduleName);
    }

    /**
     * @inheritDoc
     */
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        $headerScriptInstances = parent::getHeaderScripts($request);
        $jsFileNames = ['modules.Vtiger.resources.CkEditor'];
        $jsScriptInstances = $this->checkAndConvertJsScripts($jsFileNames);

        return array_merge($headerScriptInstances, $jsScriptInstances);
    }

    private function getItemData($recordId): array
    {
        if (!$recordId) {
            return [];
        }

        $db = PearDatabase::getInstance();
        $sql = 'SELECT df_inventoryitem.*, df_inventoryitemcf.*, vtiger_crmentity.description 
            FROM df_inventoryitem
            LEFT JOIN vtiger_crmentity ON vtiger_crmentity.crmid = df_inventoryitem.inventoryitemid
            LEFT JOIN df_inventoryitemcf ON df_inventoryitemcf.inventoryitemid = df_inventoryitem.inventoryitemid
            WHERE vtiger_crmentity.deleted = 0
            AND df_inventoryitem.inventoryitemid = ?
            ORDER BY df_inventoryitem.sequence, vtiger_crmentity.crmid';
        $result = $db->pquery($sql, [$recordId]);

        if (!$db->num_rows($result)) {
            return [];
        }

        $row = $db->fetchByAssoc($result);

        if (empty($row['productid']) && !empty($row['item_text'])) {
            $row['entityType'] = 'Text';
        } else {
            $row['entityType'] = getSalesEntityType($row['productid']);

            if (empty($row['item_text'])) {
                $row['item_text'] = getEntityName($row['entityType'], $row['productid'])[$row['productid']];
            }
        }

        $decimals = InventoryItem_Utils_Helper::fetchDecimals();

        foreach ($decimals as $fieldName => $decimalsCount) {
            if (isset($row[$fieldName])) {
                $row[$fieldName] = number_format($row[$fieldName], $decimalsCount, '.', '');
            }
        }

        $row['unit'] = InventoryItem_Utils_Helper::getUnitLabel((string)$row['unit'], (string)$row['entityType']);
        $row['taxes'] = InventoryItem_TaxesForItem_Model::fetchTaxes((int)$row['inventoryitemid'], (int)$row['productid'], (int)$row['parentid']);

        foreach ($row['taxes'] as $taxData) {
            if (isset($taxData['selected']) && $taxData['selected']) {
                $percentage = $taxData['percentage'];
                $regions = json_decode($taxData['regions'], true);

                if ($percentage != $row['tax']) {
                    $found = false;
                    foreach ($regions as $regionTax) {
                        if ($regionTax == $row['tax']) {
                            $found = true;
                            break;
                        }
                    }

                    if (!$found) {
                        $row['taxes'][0] = [
                            'tax_label'   => vtranslate('SAVED_TAX_VALUE_FOR', 'InventoryItem') . ' ' . $taxData['tax_label'],
                            'percentage'  => $row['tax'],
                            'method'      => 'Simple',
                            'compound_on' => '[]',
                            'regions'     => '',
                            'deleted'     => 0,
                            'active'      => 1,
                            'taxid'       => $taxData['taxid'],
                            'selected'    => true,
                        ];
                        $row['taxes'][$taxData['taxid']]['selected'] = false;
                        ksort($row['taxes']);
                    }
                }
            }
        }

        return $row;
    }
}
