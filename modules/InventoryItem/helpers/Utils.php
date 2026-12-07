<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_Utils_Helper
{
    private static array $inventoryModules = [];

    /**
     * Registers a module whose records have inventory items and adds it to the reference modules of the item field
     * parentid. Repeated calls change nothing.
     *
     * @param string $moduleName Module name, for example Quotes
     *
     * @return void
     */
    public static function registerInventoryModule(string $moduleName): void
    {
        InventoryItem_InventoryModule_Model::getInstance()->insertModule($moduleName);
        self::$inventoryModules = [];
        self::addParentRelation($moduleName);
    }

    /**
     * Deregisters an inventory module and removes it from the reference modules of the item field parentid.
     *
     * @param string $moduleName Module name, for example Quotes
     *
     * @return void
     */
    public static function deregisterInventoryModule(string $moduleName): void
    {
        InventoryItem_InventoryModule_Model::getInstance()->deleteModule($moduleName);
        self::$inventoryModules = [];
        self::removeParentRelation($moduleName);
    }

    /**
     * Adds the module to the reference modules of the item field parentid (vtiger_fieldmodulerel), so reports,
     * filters and webservices can resolve the parent document. Repeated calls add nothing.
     *
     * @param string $moduleName Inventory module, for example SalesOrder
     *
     * @return void
     */
    public static function addParentRelation(string $moduleName): void
    {
        $parentField = self::getParentField();

        if ($parentField && Vtiger_Module::getInstance($moduleName)) {
            $parentField->setRelatedModules([$moduleName]);
        }
    }

    /**
     * Removes the module from the reference modules of the item field parentid.
     *
     * @param string $moduleName Inventory module, for example SalesOrder
     *
     * @return void
     */
    public static function removeParentRelation(string $moduleName): void
    {
        $parentField = self::getParentField();

        if ($parentField) {
            $parentField->unsetRelatedModules([$moduleName]);
        }
    }

    /**
     * Loads the vtlib field parentid of InventoryItem for maintaining its reference modules.
     *
     * @return Vtiger_Field|null the field, null before the module and its fields are installed
     */
    protected static function getParentField(): ?Vtiger_Field
    {
        $itemModule = Vtiger_Module::getInstance('InventoryItem');
        $parentField = $itemModule ? Vtiger_Field::getInstance('parentid', $itemModule) : false;

        return $parentField ?: null;
    }

    /**
     * Determines whether the Inventory Items are used within a given module.
     *
     * @param string $moduleName
     *
     * @return bool
     * @throws Exception
     */
    public static function isInventoryModule(string $moduleName): bool
    {
        if (empty(self::$inventoryModules)) {
            self::getInventoryItemModules();
        }

        return in_array($moduleName, self::$inventoryModules);
    }

    /**
     * Finds all entity modules that use Inventory Item
     *
     * @return array
     * @throws Exception
     */
    public static function getInventoryItemModules(): array
    {
        if (!empty(self::$inventoryModules)) {
            return self::$inventoryModules;
        }

        self::$inventoryModules = InventoryItem_InventoryModule_Model::getInstance()->fetchModules();

        return self::$inventoryModules;
    }

    /**
     * Get items for a given record.
     *
     * @param int $record
     *
     * @return array[]
     * @throws Exception
     */
    public static function fetchItems(int $record): array
    {
        $inventoryItems = [[],];
        $db = PearDatabase::getInstance();
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $moduleName = 'InventoryItem';
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $fieldModelList = $moduleModel->getFields();

        $sql = 'SELECT df_inventoryitem.*, df_inventoryitemcf.*, vtiger_crmentity.description 
            FROM df_inventoryitem
            LEFT JOIN vtiger_crmentity ON vtiger_crmentity.crmid = df_inventoryitem.inventoryitemid
            LEFT JOIN df_inventoryitemcf ON df_inventoryitemcf.inventoryitemid = df_inventoryitem.inventoryitemid
            WHERE vtiger_crmentity.deleted = 0
            AND df_inventoryitem.parentid = ?
            ORDER BY df_inventoryitem.sequence, vtiger_crmentity.crmid';
        $result = $db->pquery($sql, [$record]);

        while ($row = $db->fetchByAssoc($result)) {
            if (empty($row['productid']) && !empty($row['item_text'])) {
                $row['entityType'] = 'Text';
            } else {
                $row['entityType'] = getSalesEntityType($row['productid']);
                $row['isDeleted'] = !isRecordExists($row['productid']);

                if (empty($row['item_text'])) {
                    $row['item_text'] = getEntityName($row['entityType'], $row['productid'])[$row['productid']];
                }

                if (!$row['isDeleted']) {
                    $recordModel = Vtiger_Record_Model::getInstanceById($row['productid'], $row['entityType']);

                    if (method_exists($recordModel, 'isBundle') && $recordModel->isBundle() && method_exists(
                            $recordModel,
                            'isBundleViewable'
                        ) && $recordModel->isBundleViewable()) {
                        $subProducts = $recordModel->getSubProducts();
                        $row['subProducts'] = $subProducts;
                    }
                }

                $recordModel = Vtiger_Record_Model::getInstanceById($row['inventoryitemid'], $moduleName);

                foreach ($fieldModelList as $fieldName => $fieldModel) {
                    $fieldValue = $recordModel->get($fieldName);
                    $fieldValue = $fieldModel->getUITypeModel()->getDisplayValue($fieldValue);
                    $row[$fieldName . '_display'] = $fieldValue;
                }

                $row['unit_display'] = self::getUnitLabel((string)$row['unit'], $row['entityType']);
            }

            foreach (InventoryItem_RoundValues_Helper::$roundValues as $fieldName) {
                $row[$fieldName] = number_format((float)$row[$fieldName], 2, '.', '');
                $row[$fieldName . '_display'] = CurrencyField::convertToUserFormat($row[$fieldName], $currentUser, true);
            }

            $decimals = InventoryItem_Utils_Helper::fetchDecimals();

            foreach ($decimals as $fieldName => $decimalCount) {
                if (isset($row[$fieldName])) {
                    $row[$fieldName . '_display'] = number_format($row[$fieldName], $decimalCount, '.', '');
                }
            }

            if (isset($row['margin_combined'])) {
                $row['margin_combined_display'] = $row['margin_combined'];
            }

            $row['taxes'] = InventoryItem_TaxesForItem_Model::fetchTaxes((int)$row['inventoryitemid'], (int)$row['productid'], $record);

            $inventoryItems[] = $row;
        }

        unset($inventoryItems[0]);

        return $inventoryItems;
    }

    /**
     * Translates a unit stored on an item. The stored unit is the picklist value of the product (Products)
     * or service (Services), so the translation is searched in the module of the item first and then in the other one.
     *
     * @param string $unit
     * @param string $itemType Products, Services or empty when unknown
     *
     * @return string
     */
    public static function getUnitLabel(string $unit, string $itemType = ''): string
    {
        if ('' === $unit) {
            return $unit;
        }

        $modules = 'Services' === $itemType ? ['Services', 'Products'] : ['Products', 'Services'];

        foreach ($modules as $moduleName) {
            $label = vtranslate($unit, $moduleName);

            if ($label !== $unit) {
                return $label;
            }
        }

        return $unit;
    }

    /**
     * Converts the unit displayed to the user back to the stored picklist value. A value which is not a translation of
     * any known unit (a free text typed by the user) is returned unchanged.
     *
     * @param string $label
     *
     * @return string
     */
    public static function getUnitValue(string $label): string
    {
        if ('' === $label) {
            return $label;
        }

        require_once 'modules/PickList/PickListUtils.php';

        $units = array_merge(array_keys(getAllPickListValues('usageunit')), array_keys(getAllPickListValues('service_usageunit')));

        if (in_array($label, $units, true)) {
            return $label;
        }

        foreach ($units as $unit) {
            if (self::getUnitLabel((string)$unit) === $label || self::getUnitLabel((string)$unit, 'Services') === $label) {
                return (string)$unit;
            }
        }

        return $label;
    }

    /**
     * @return array
     */
    public static function getCurrenciesConversionTable(): array
    {
        $db = PearDatabase::getInstance();
        $currencies = [];
        $sql = 'SELECT id, conversion_rate FROM vtiger_currency_info WHERE deleted = 0 AND currency_status = ?';
        $res = $db->pquery($sql, ['Active']);

        while ($row = $db->fetchByAssoc($res)) {
            $currencies[$row['id']] = $row['conversion_rate'];
        }

        return $currencies;
    }

    /**
     * @param int $productId
     *
     * @return array
     * @throws Exception
     */
    public static function getTaxesForProduct(int $productId): array
    {
        $taxRecordModel = Core_TaxRecord_Model::getInstance($productId);
        $taxModels = $taxRecordModel->getTaxes();
        $taxInfo = $taxRecordModel->getTaxesInfo();
        $activeTaxes = Core_TaxRecord_Model::getActiveTaxesForRecord($productId);
        $taxes = [];

        if (count($taxInfo) && !empty($activeTaxes)) {
            foreach ($taxInfo as $taxId => $taxData) {
                $tax = $taxModels[$taxId];
                unset($taxData['default']);
                $taxes[$taxId] = $tax->getSaveParams();
                $taxes[$taxId]['regions'] = json_encode($taxData);
                $taxes[$taxId]['taxid'] = $taxId;
                $taxes[$taxId]['percentage'] = number_format($taxes[$taxId]['percentage'], 2);
            }
        } else {
            foreach ($taxModels as $taxId => $taxModel) {
                $taxModel = Core_Tax_Model::getInstanceById($taxId);
                $taxes[$taxId] = $taxModel->getSaveParams();
                $taxRegions = $taxModel->getRegions();
                $regions = [];

                foreach ($taxRegions as $taxRegion) {
                    $regions[$taxRegion->getId()] = $taxRegion->get('percentage');
                }

                $taxes[$taxId]['regions'] = json_encode($regions);
                $taxes[$taxId]['taxid'] = $taxId;
                $taxes[$taxId]['percentage'] = number_format($taxes[$taxId]['percentage'], 2);
            }
        }

        return $taxes;
    }

    /**
     * @param int $itemId
     *
     * @return array
     */
    public static function decideItemPriceAndPriceBook(int $itemId, int $currencyId, int $priceBookId): array
    {
        $recordModel = Vtiger_Record_Model::getInstanceById($itemId);
        $listPriceValuesList = [];
        $conversionRate = 1;
        $setPriceBookId = 0;

        if (method_exists($recordModel, 'getListPriceValues')) {
            $listPriceValuesList = $recordModel::getListPriceValues($recordModel->getId());
        }

        if (method_exists($recordModel, 'getPriceDetails')) {
            $priceDetails = $recordModel->getPriceDetails();

            foreach ($priceDetails as $currencyDetails) {
                if ($currencyId == $currencyDetails['curid']) {
                    $conversionRate = $currencyDetails['conversionrate'];
                }
            }
        }

        $priceBookPrice = 0;

        if ($priceBookId) {
            $priceBookModel = Vtiger_Record_Model::getInstanceById($priceBookId, 'PriceBooks');
            $priceBookPrice = $priceBookModel->getProductsListPrice($itemId);
            $priceBookCurrency = $priceBookModel->get('currency_id');

            if ($priceBookCurrency != $currencyId) {
                $currenciesConversionTable = InventoryItem_Utils_Helper::getCurrenciesConversionTable();
                $toBaseCurrency = 1 / $currenciesConversionTable[$priceBookCurrency];
                $toNewCurrency = $toBaseCurrency * $currenciesConversionTable[$currencyId];
                $priceBookPrice *= $toNewCurrency;
            }
        }

        if ($priceBookPrice) {
            $price = (float)$priceBookPrice;
            $setPriceBookId = $priceBookId;
        } elseif (isset($listPriceValuesList[$currencyId])) {
            $price = (float)$listPriceValuesList[$currencyId];
        } else {
            $price = (float)$recordModel->get('unit_price') * (float)$conversionRate;
        }

        return ['price' => $price, 'priceBookId' => $setPriceBookId];
    }

    /**
     * Purchase cost of the product or service converted to the currency of the document
     *
     * @param int $itemId
     * @param int $currencyId
     *
     * @return float
     * @throws Exception
     */
    public static function getItemPurchaseCost(int $itemId, int $currencyId): float
    {
        $recordModel = Vtiger_Record_Model::getInstanceById($itemId);
        $purchaseCost = (float)$recordModel->get('purchase_cost');
        $itemCurrencyId = method_exists($recordModel, 'fetchCurrencyId') ? (int)$recordModel->fetchCurrencyId() : $currencyId;

        if ($itemCurrencyId && $currencyId && $itemCurrencyId !== $currencyId) {
            $currenciesConversionTable = self::getCurrenciesConversionTable();
            $purchaseCost = $purchaseCost / $currenciesConversionTable[$itemCurrencyId] * $currenciesConversionTable[$currencyId];
        }

        return round($purchaseCost, getCurrencyDecimalPlaces());
    }

    /**
     * @return array
     */
    public static function fetchDecimals(): array
    {
        $db = PearDatabase::getInstance();
        $return = [];
        $sql = 'SELECT * FROM df_inventoryitem_quantitydecimals';
        $res = $db->query($sql);

        while ($row = $db->fetchByAssoc($res)) {
            $return[$row['field']] = (int)$row['decimals'];
        }

        return $return;
    }

    public static function buildMarginCombinedValue($marginAmount, $margin, ?Users_Record_Model $user = null): string
    {
        $user ??= Users_Record_Model::getCurrentUserModel();
        $decimals = self::fetchDecimals();
        $marginDecimals = $decimals['margin'] ?? 2;
        $amountDisplay = CurrencyField::convertToUserFormat((float)$marginAmount, $user, true, false, true);
        $marginUser = clone $user;
        $marginUser->set('no_of_currency_decimals', $marginDecimals);
        $marginDisplay = CurrencyField::convertToUserFormat((float)$margin, $marginUser, true, false, true);

        return $amountDisplay . ' (' . $marginDisplay . '%)';
    }
}
