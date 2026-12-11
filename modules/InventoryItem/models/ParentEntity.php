<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_ParentEntity_Model extends Vtiger_Base_Model
{
    /**
     * Field of the parent whose FieldEdit record action rule also locks the items: the items make up the total, so a
     * locked total means locked items (for example a running card subscription of a sales order).
     */
    public const ITEMS_LOCK_FIELD = 'grand_total';

    /**
     * Items are separate InventoryItem records, so their permissions do not include the state of the parent record
     * (read-only flag, sharing rules, profile). Changing items equals editing the parent, therefore EditView of the
     * parent is checked, and a FieldEdit rule on the total of the parent (ITEMS_LOCK_FIELD) locks them as well.
     *
     * @param int    $parentId
     * @param string $moduleName Module the request claims for the parent; empty value skips the comparison
     *
     * @return bool
     */
    public static function isParentEditable(int $parentId, string $moduleName = ''): bool
    {
        $parentModuleName = $parentId ? (string)getSalesEntityType($parentId) : '';

        if ('' === $parentModuleName || ('' !== $moduleName && $moduleName !== $parentModuleName)) {
            return false;
        }

        return Users_Privileges_Model::isPermitted($parentModuleName, 'EditView', $parentId) && null === self::getItemsLockReason($parentId);
    }

    /**
     * Returns why the items of a parent are locked by a FieldEdit record action rule on its total (ITEMS_LOCK_FIELD).
     *
     * @param int $parentId
     *
     * @return string|null translated reason, null when the items are not locked by a rule
     * @throws Exception
     */
    public static function getItemsLockReason(int $parentId): ?string
    {
        return Core_RecordActionPermission_Model::getInstance()->getDenyReason($parentId, Core_RecordActionPermission_Model::ACTION_FIELD_EDIT, self::ITEMS_LOCK_FIELD);
    }

    /**
     * @param int    $parentId
     * @param string $moduleName
     *
     * @return void
     * @throws Exception with the reason of the record action rule that denies editing the parent or its items, if there
     *                   is one
     */
    public static function requireEditableParent(int $parentId, string $moduleName = ''): void
    {
        if (!self::isParentEditable($parentId, $moduleName)) {
            $denyReason = Core_RecordActionPermission_Model::getPermissionDenyReason((string)getSalesEntityType($parentId), 'EditView', $parentId)
                ?? self::getItemsLockReason($parentId);

            throw new Exception($denyReason ?? vtranslate('LBL_PERMISSION_DENIED'));
        }
    }

    /**
     * Decides whether an item may be created, changed or deleted outside the item editors (webservice): EditView of
     * the current parent of an existing item and, when a parent is set, EditView of the new parent, which must be
     * a document of an inventory module. An item without a parent has only its own permissions.
     *
     * @param int      $itemId      existing item, 0 for a new item
     * @param int|null $newParentId parent set by the write; null when the write does not set it, 0 when it clears it
     *
     * @return bool
     */
    public static function isItemWritable(int $itemId, ?int $newParentId = null): bool
    {
        $currentParentId = $itemId ? (InventoryItem_Module_Model::fetchParentIds([$itemId])[$itemId] ?? 0) : 0;

        if ($currentParentId && !self::isParentEditable($currentParentId)) {
            return false;
        }

        if (!$newParentId || $newParentId === $currentParentId) {
            return true;
        }

        $newParentModule = (string)getSalesEntityType($newParentId);

        return in_array($newParentModule, InventoryItem_Utils_Helper::getInventoryItemModules(), true)
            && self::isParentEditable($newParentId, $newParentModule);
    }

    /**
     * Items have their own sharing (Public by default) and their owner does not follow the parent document, so read
     * access to an item is decided by DetailView of its parent. Items without a parent, with a deleted parent or with
     * a parent outside the inventory modules are not viewable. Permissions are checked once per parent document.
     *
     * @param array $itemIds
     *
     * @return array item id => bool for every requested id
     */
    public static function getParentViewPermissions(array $itemIds): array
    {
        $itemIds = array_values(array_unique(array_map('intval', $itemIds)));
        $permissions = array_fill_keys($itemIds, false);
        $parents = InventoryItem_Module_Model::fetchActiveParents($itemIds);
        $inventoryModules = InventoryItem_Utils_Helper::getInventoryItemModules();
        $parentIdsByModule = [];

        foreach ($parents as $parent) {
            if (in_array($parent['module'], $inventoryModules, true)) {
                $parentIdsByModule[$parent['module']][$parent['parentid']] = $parent['parentid'];
            }
        }

        $parentPermissions = [];

        foreach ($parentIdsByModule as $moduleName => $parentIds) {
            $parentPermissions[$moduleName] = Users_Privileges_Model::getDetailViewPermissions($moduleName, array_values($parentIds));
        }

        foreach ($parents as $itemId => $parent) {
            $permissions[$itemId] = !empty($parentPermissions[$parent['module']][$parent['parentid']]);
        }

        return $permissions;
    }

    /**
     * Limits an InventoryItem query to items whose parent document exists and is not deleted, so the record limit
     * of the query counts only such items.
     *
     * @param Core_QueryGenerator_Model $query query with InventoryItem as the primary module
     *
     * @return void
     */
    public static function addActiveParentCondition(Core_QueryGenerator_Model $query): void
    {
        $query->addColumnReferencesActiveRecordCondition('df_inventoryitem', 'parentid');
    }

    /**
     * Fields of an item the discount permissions of the item discount (the "Discount" field) control
     */
    public const itemDiscountFields = ['discount_type', 'discount', 'discount_amount'];

    /**
     * Fields that are only calculated from the other fields of an item
     */
    public const itemCalculatedDiscountFields = ['price_after_discount', 'overall_discount_amount', 'price_after_overall_discount', 'discounts_amount'];

    /**
     * @param string $fieldName
     *
     * @return Vtiger_Field_Model|null Active field of the InventoryItem module; a deactivated field is not available
     */
    protected static function getItemField(string $fieldName): ?Vtiger_Field_Model
    {
        $field = Vtiger_Module_Model::getInstance('InventoryItem')->getField($fieldName);

        return $field ?: null;
    }

    /**
     * The item discount is shown only when the profile of the user can view the field of the InventoryItem module.
     *
     * @return bool
     */
    public static function isDiscountViewable(): bool
    {
        $field = self::getItemField('discount');

        return $field && $field->isViewable();
    }

    /**
     * @return bool
     */
    public static function isDiscountEditable(): bool
    {
        $field = self::getItemField('discount');

        return $field && $field->isEditable();
    }

    /**
     * The overall discount is stored in the items and in the parent record, so the permission of both fields counts.
     *
     * @param int $parentId
     *
     * @return bool
     */
    public static function isOverallDiscountViewable(int $parentId): bool
    {
        $field = self::getItemField('overall_discount');
        $parentField = self::getParentOverallDiscountField($parentId);

        return $field && $field->isViewable() && (!$parentField || $parentField->isViewable());
    }

    /**
     * @param int $parentId
     *
     * @return bool
     */
    public static function isOverallDiscountEditable(int $parentId): bool
    {
        $field = self::getItemField('overall_discount');
        $parentField = self::getParentOverallDiscountField($parentId);

        return $field && $field->isEditable() && (!$parentField || $parentField->isEditable());
    }

    /**
     * @param int $parentId
     *
     * @return Vtiger_Field_Model|null
     */
    protected static function getParentOverallDiscountField(int $parentId): ?Vtiger_Field_Model
    {
        $parentModuleName = $parentId ? (string)getSalesEntityType($parentId) : '';

        if ('' === $parentModuleName) {
            return null;
        }

        $field = Vtiger_Module_Model::getInstance($parentModuleName)->getField('overall_discount');

        return $field ?: null;
    }

    /**
     * Existing items must belong to the parent record the request is authorized for.
     *
     * @param array $itemIds
     * @param int   $parentId
     *
     * @return void
     * @throws Exception
     */
    public static function requireItemsOfParent(array $itemIds, int $parentId): void
    {
        $itemIds = array_values(array_unique(array_map('intval', $itemIds)));
        $itemParentIds = InventoryItem_Module_Model::fetchParentIds($itemIds);

        if (count($itemParentIds) !== count($itemIds) || array_diff($itemParentIds, [$parentId])) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }
    }

    /**
     * Values of the parent record that the item popup reads from the items block (currency, price book, region,
     * overall discount); the items widget in the summary has no items block, so it supplies them itself.
     *
     * @param Vtiger_Record_Model $parentRecordModel
     *
     * @return array name => value
     */
    public static function getItemPopupValues(Vtiger_Record_Model $parentRecordModel): array
    {
        return [
            'currency_id'      => (string)$parentRecordModel->get('currency_id'),
            'pricebookid'      => (string)$parentRecordModel->get('pricebookid'),
            'region_id'        => (string)$parentRecordModel->get('region_id'),
            'overall_discount' => number_format((float)$parentRecordModel->get('overall_discount'), 2, '.', ''),
        ];
    }

    /**
     * The conversion rate of a document has to follow its currency. The edit form does not post the rate,
     * so it is taken from the currency settings when the document is new, the currency was changed, or the rate is missing.
     * The rate of an unchanged currency is kept, because it is the rate valid at the time the document was created.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return void
     */
    public static function syncConversionRate(Vtiger_Record_Model $recordModel): void
    {
        $currencyId = (int)$recordModel->get('currency_id');
        $conversionRate = $recordModel->get('conversion_rate');

        if ($currencyId) {
            $recordId = $recordModel->getId();

            if (empty($conversionRate) || empty($recordId) || $recordModel->fetchCurrencyId() !== $currencyId) {
                $currencyInfo = getCurrencySymbolandCRate($currencyId);
                $conversionRate = $currencyInfo['rate'] ?? null;
            }
        }

        if (empty($conversionRate)) {
            $conversionRate = 1;
        }

        $recordModel->set('conversion_rate', $conversionRate);

        $entity = $recordModel->getEntity();
        $entity->column_fields['conversion_rate'] = $conversionRate;
        $recordModel->setEntity($entity);
    }

    /**
     * Update calculated / total fields in the parent record.
     * These are known as "computed" in InventoryItem module. If the parent module has a field with the same name, it will be updated.
     *
     * @param int $parentId
     *
     * @return void
     */
    public static function updateTotals(int $parentId)
    {
        if (!$parentId) {
            return;
        }

        $parentModuleName = getSalesEntityType($parentId);
        $parentModuleModel = Vtiger_Module_Model::getInstance($parentModuleName);

        $moduleInstance = Vtiger_Module_Model::getInstance('InventoryItem');
        $fieldsInModule = Vtiger_Field_Model::getAllForModule($moduleInstance);
        $fields = [];

        foreach ($fieldsInModule as $fieldsInBlock) {
            foreach ($fieldsInBlock as $fieldModel) {
                if ($fieldModel->get('uitype') == 71) {
                    $fieldName = $fieldModel->get('name');
                    $controlField = Vtiger_Field::getInstance($fieldName, $parentModuleModel);

                    if ($controlField) {
                        $fields[] = $fieldName;
                    }
                }
            }
        }

        if (!empty($fields)) {
            $parentRecordModel = Vtiger_Record_Model::getInstanceById($parentId, $parentModuleModel);
            $changed = false;
            $db = PearDatabase::getInstance();
            $hasMarginField = (bool)Vtiger_Field::getInstance('margin', $parentModuleModel);
            $hasMarginCombinedField = (bool)Vtiger_Field::getInstance('margin_combined', $parentModuleModel);
            $sql = 'SELECT ';

            foreach ($fields as $fieldName) {
                $sql .= ' SUM(' . $fieldName . ') AS ' . $fieldName . ', ';
            }

            $sql = trim($sql, ', ');

            $sql .= ' FROM df_inventoryitem 
                LEFT JOIN df_inventoryitemcf ON df_inventoryitemcf.inventoryitemid = df_inventoryitem.inventoryitemid
                INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = df_inventoryitem.inventoryitemid 
                WHERE parentid = ? AND vtiger_crmentity.deleted = 0';

            $result = $db->pquery($sql, [$parentId]);

            if ($db->num_rows($result)) {
                $row = $db->fetchByAssoc($result);

                foreach ($row as $fieldName => $value) {
                    if ((float)$parentRecordModel->get($fieldName) !== (float)$value) {
                        $parentRecordModel->set($fieldName, $value);
                        $changed = true;
                    }
                }

                if ($hasMarginField || $hasMarginCombinedField) {
                    $priceAfterOverallDiscount = (float)($row['price_after_overall_discount'] ?? 0);
                    $marginAmount = (float)($row['margin_amount'] ?? 0);
                    $decimals = InventoryItem_Utils_Helper::fetchDecimals();
                    $marginDecimals = $decimals['margin'] ?? 2;
                    $margin = 0.0;

                    if ($priceAfterOverallDiscount > 0) {
                        $margin = round(($marginAmount * 100) / $priceAfterOverallDiscount, $marginDecimals);
                    }

                    if ($hasMarginField && (float)$parentRecordModel->get('margin') !== $margin) {
                        $parentRecordModel->set('margin', $margin);
                        $changed = true;
                    }

                    if ($hasMarginCombinedField) {
                        $marginCombined = InventoryItem_Utils_Helper::buildMarginCombinedValue($marginAmount, $margin);

                        if ((string)$parentRecordModel->get('margin_combined') !== $marginCombined) {
                            $parentRecordModel->set('margin_combined', $marginCombined);
                            $changed = true;
                        }
                    }
                }

                $adjustment = (float)$parentRecordModel->get('adjustment');
                $priceTotal = (float)$parentRecordModel->get('price_total');
                $grandTotal = (float)$parentRecordModel->get('grand_total');

                if ($grandTotal !== $priceTotal + $adjustment) {
                    $parentRecordModel->set('grand_total', $priceTotal + $adjustment);
                    $changed = true;
                }

                if ($changed) {
                    $parentRecordModel->set('mode', 'edit');
                    // Totals are calculated by the system, so they are saved even when the profile of the user has them read-only
                    $parentRecordModel->getEntity()->isWorkFlowFieldUpdate = true;
                    $parentRecordModel->save();
                }
            }
        }
    }
}
