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
 * Applies decisions of the automatic discounts to items: the automatic discount fields, new items without a discount,
 * quantity changes (volume recalculation) and the recalculation of the automatic items of a document.
 */
class InventoryItem_DiscountApplier_Model
{
    /**
     * Hidden input of the edit view of a saved document: the user confirmed the recalculation of the automatic discounts
     * (after an account change or with the Recalculate button), it is done when the document is saved.
     */
    public const REQUEST_RECALCULATE = 'recalculate_auto_discounts';

    /**
     * Tolerance for comparing a stored discount with the stored automatic discount (decimal(25,4) values).
     */
    public const DISCOUNT_TOLERANCE = 0.00005;

    /**
     * @var array document id => true when its items were recalculated by the save of the edit view in this request
     */
    protected static array $recalculatedOnSave = [];

    /**
     * Writes the automatic discount fields of a saved item directly, independent of the field permissions of the
     * current user (the fields have displaytype 3). A null decision clears them. Nothing else of the item is changed.
     *
     * @param int        $inventoryItemId
     * @param array|null $decision result of decide()
     *
     * @return void
     */
    public static function saveAutoDiscount(int $inventoryItemId, ?array $decision): void
    {
        $db = PearDatabase::getInstance();
        $db->pquery(
            'UPDATE df_inventoryitem SET auto_discount = ?, auto_discount_source = ? WHERE inventoryitemid = ?',
            [null === $decision ? null : (float)$decision['discount'], null === $decision ? null : (string)$decision['source'], $inventoryItemId]
        );
    }

    /**
     * Sets the automatic discount fields of an item (field array, column_fields or record model) from a decision and,
     * when $overwriteDiscount is set and there is a decision, also `discount_type` = Percentage and `discount`.
     * A null decision clears the automatic fields and keeps the discount.
     *
     * @param array|ArrayAccess|Vtiger_Base_Model $item
     * @param array|null                          $decision result of decide()
     * @param bool                                $overwriteDiscount
     *
     * @return void
     */
    public static function applyDecision(array|ArrayAccess|Vtiger_Base_Model &$item, ?array $decision, bool $overwriteDiscount): void
    {
        $values = [
            'auto_discount'        => null === $decision ? null : (float)$decision['discount'],
            'auto_discount_source' => null === $decision ? null : (string)$decision['source'],
        ];

        if (null !== $decision && $overwriteDiscount) {
            $values['discount_type'] = 'Percentage';
            $values['discount'] = (float)$decision['discount'];
        }

        foreach ($values as $name => $value) {
            if ($item instanceof Vtiger_Base_Model) {
                $item->set($name, $value);
            } else {
                $item[$name] = $value;
            }
        }
    }

    /**
     * Item data for the item editors (GetItemDetails): the decision for the product in the parent module and account.
     *
     * @param int    $productId
     * @param int    $accountId
     * @param string $parentModule
     * @param float  $quantity     quantity of the item
     * @param string $date         date of the document (getDocumentDate()); '' = today
     *
     * @return array ['auto_discount' => float|null, 'auto_discount_source' => string|null, 'auto_discount_label' => string|null]; null values when decide() returns null
     */
    public static function getItemDetails(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): array
    {
        $decision = InventoryItem_DiscountResolver_Model::decide($productId, $accountId, $parentModule, $quantity, $date);

        return [
            'auto_discount'        => null === $decision ? null : (float)$decision['discount'],
            'auto_discount_source' => $decision['source'] ?? null,
            'auto_discount_label'  => $decision['label'] ?? null,
        ];
    }

    /**
     * Automatic discount of a new item created outside the item editors (webservice create, import, webservice line
     * items) that comes without a discount: when neither `discount` nor `discount_amount` has a value, the decision for
     * the product, its quantity (1 when empty), the parent module, the parent's account and the date of the parent sets the discount and the automatic fields
     * (applyDecision() with overwrite). The item editors and conversions decide themselves and do not call this.
     * The caller must only pass a new item and should store the returned decision with saveAutoDiscount() after the
     * save, because the save may skip the automatic fields (field permissions).
     *
     * @param array|ArrayAccess|Vtiger_Base_Model $item values of a new item with `productid` and `parentid` as crm ids
     *
     * @return array|null the applied decision; null when the item has a discount or decide() returns null (item unchanged)
     */
    public static function applyToItemWithoutDiscount(array|ArrayAccess|Vtiger_Base_Model &$item): ?array
    {
        $get = static fn(string $name) => $item instanceof Vtiger_Base_Model ? $item->get($name) : ($item[$name] ?? null);

        foreach (['discount', 'discount_amount'] as $name) {
            $value = $get($name);

            if (null !== $value && '' !== trim((string)$value)) {
                return null;
            }
        }

        $parentId = (int)$get('parentid');
        $parentModule = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';

        if ('' === $parentModule) {
            return null;
        }

        $quantity = $get('quantity');
        $quantity = null === $quantity || '' === trim((string)$quantity) ? 1.0 : (float)$quantity;
        $decision = InventoryItem_DiscountResolver_Model::decide((int)$get('productid'), InventoryItem_DiscountDocument_Model::getAccountIdForParent($parentId), $parentModule, $quantity, InventoryItem_DiscountDocument_Model::getDocumentDate($parentId));

        if (null !== $decision) {
            self::applyDecision($item, $decision, true);
        }

        return $decision;
    }

    /**
     * @param array $storedItem stored values of the item (`productid`, `quantity`)
     * @param int   $productId  product of the item being saved
     * @param float $quantity   quantity of the item being saved
     *
     * @return bool an existing product item keeps its product and its quantity changes
     */
    public static function isQuantityChanged(array $storedItem, int $productId, float $quantity): bool
    {
        return $productId > 0
            && $productId === (int)($storedItem['productid'] ?? 0)
            && abs($quantity - (float)($storedItem['quantity'] ?? 0)) >= DiscountExceptions_Item_Model::QUANTITY_TOLERANCE;
    }

    /**
     * Volume recalculation of an existing item whose quantity changes (the product stays the same): the decision for the
     * new quantity and the document date. The caller checks the locked state of the document and stores the returned
     * decision with saveAutoDiscount() after the save.
     * - An automatic item (isAutomatic() of the stored values) gets the new discount (Percentage) and automatic fields,
     *   unless the request set another discount: a discount type or value in $item that differs from the stored discount
     *   and from the new decision (the user or the API changed it together with the quantity; an explicit discount wins).
     *   Such an item and a manual item keep their discount and get only the automatic fields (the hint).
     * - Nothing is changed when the quantity or the product is not changed or decide() returns null.
     * The field permissions do not matter: the caller passes a discount the user may not edit as the stored value, so the
     * automatic value is applied.
     *
     * @param array|ArrayAccess|Vtiger_Base_Model $item         values of the item being saved (new quantity, posted discount)
     * @param array                               $storedItem   stored values of the item before the request
     * @param int                                 $accountId
     * @param string                              $parentModule
     * @param string                              $date         date of the document, Y-m-d
     *
     * @return array|null the applied decision; null when nothing was changed
     */
    public static function applyQuantityChange(array|ArrayAccess|Vtiger_Base_Model &$item, array $storedItem, int $accountId, string $parentModule, string $date): ?array
    {
        $get = static fn(string $name) => self::getItemValue($item, $storedItem, $name);
        $productId = (int)$get('productid');
        $quantity = (float)$get('quantity');

        if (!self::isQuantityChanged($storedItem, $productId, $quantity)) {
            return null;
        }

        $decision = InventoryItem_DiscountResolver_Model::decide($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $decision) {
            return null;
        }

        $overwriteDiscount = self::isAutomatic($storedItem) && self::isDiscountFollowingDecision($get('discount_type'), $get('discount'), (float)$storedItem['discount'], $decision);
        self::applyDecision($item, $decision, $overwriteDiscount);

        return $decision;
    }

    /**
     * @param array|ArrayAccess|Vtiger_Base_Model $item       values of the item being saved (a webservice element may carry only the changed fields)
     * @param array                               $storedItem stored values of the item
     * @param string                              $name
     *
     * @return mixed the value of the item being saved; the stored value when the item does not set it (null)
     */
    protected static function getItemValue(array|ArrayAccess|Vtiger_Base_Model $item, array $storedItem, string $name): mixed
    {
        $value = $item instanceof Vtiger_Base_Model ? $item->get($name) : ($item[$name] ?? null);

        return $value ?? ($storedItem[$name] ?? null);
    }

    /**
     * @param mixed $discountType discount type of the item being saved
     * @param mixed $discount     discount of the item being saved
     * @param float $storedDiscount
     * @param array $decision     result of decide()
     *
     * @return bool the item being saved keeps a Percentage discount equal to the stored one or to the decision
     */
    protected static function isDiscountFollowingDecision(mixed $discountType, mixed $discount, float $storedDiscount, array $decision): bool
    {
        $discount = (float)$discount;

        return 'Percentage' === (string)$discountType
            && (abs($discount - $storedDiscount) < self::DISCOUNT_TOLERANCE || abs($discount - (float)$decision['discount']) < self::DISCOUNT_TOLERANCE);
    }

    /**
     * Volume recalculation (applyQuantityChange()) of an item saved outside the item editors (webservice update, line
     * items): the parent module, the account and the date come from the saved document `parentid` of the item; nothing
     * is done when the document is locked (isParentLocked()).
     *
     * @param array|ArrayAccess|Vtiger_Base_Model $item       values of the item being saved, with `parentid` and `productid` as crm ids
     * @param array                               $storedItem stored values of the item before the request
     *
     * @return array|null the applied decision; null when nothing was changed
     */
    public static function applyQuantityChangeForParent(array|ArrayAccess|Vtiger_Base_Model &$item, array $storedItem): ?array
    {
        $parentId = (int)self::getItemValue($item, $storedItem, 'parentid');
        $parentModule = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';

        if ('' === $parentModule || InventoryItem_DiscountDocument_Model::isParentLocked($parentId)) {
            return null;
        }

        return self::applyQuantityChange($item, $storedItem, InventoryItem_DiscountDocument_Model::getAccountIdForParent($parentId), $parentModule, InventoryItem_DiscountDocument_Model::getDocumentDate($parentId));
    }

    /**
     * Recalculates the automatic items of a document, e.g. after its account changed. Only items that are still
     * automatic (isAutomatic()) get the new decision; items with a manual discount, text items and items for which
     * decide() returns null (feature not applicable) keep their values; an account without a discount gives 0 %. A changed item is saved
     * through its record model (recalculate() of the row), then the totals of the document are updated.
     * A manual item keeps its discount, only its automatic discount fields (the hint "automatic would be") get the new
     * decision; when decide() returns null they are kept, the same as for an automatic item. When the new automatic
     * percentage equals the manual discount, the item becomes automatic.
     *
     * @param int  $parentId
     * @param int  $accountId account to decide with (the posted one of the edit view or the stored one of the document)
     * @param bool   $save      false = dry run (preview), nothing is written
     * @param string $date      date of the document to decide with (Y-m-d); '' = the stored date (getDocumentDate())
     *
     * @return array ['updated' => int, 'unchanged' => int, 'skipped_manual' => int, 'skipped_not_applicable' => int,
     *               'items' => list of ['id', 'name', 'old_discount', 'new_discount', 'source', 'label'] of the updated items,
     *               'manual_items' => list of ['id', 'auto_discount', 'source', 'label'] of the manual items whose automatic discount changes]
     * @throws Exception
     */
    public static function recalculateItems(int $parentId, int $accountId, bool $save, string $date = ''): array
    {
        $result = ['updated' => 0, 'unchanged' => 0, 'skipped_manual' => 0, 'skipped_not_applicable' => 0, 'items' => [], 'manual_items' => []];
        $parentModule = InventoryItem_DiscountRecord_Model::getRecordModule($parentId);
        $date = InventoryItem_DiscountDocument_Model::getNormalizedDate($date) ?: InventoryItem_DiscountDocument_Model::getDocumentDate($parentId);

        foreach (InventoryItem_Module_Model::fetchItemsForId($parentId) as $item) {
            if (!self::isAutomatic($item)) {
                $result['skipped_manual']++;
                self::recalculateManualItem($item, $accountId, $parentModule, $date, $save, $result);
                continue;
            }

            $decision = InventoryItem_DiscountResolver_Model::decide((int)$item['productid'], $accountId, $parentModule, (float)$item['quantity'], $date);

            if (null === $decision) {
                $result['skipped_not_applicable']++;
                continue;
            }

            $oldDiscount = (float)$item['discount'];
            $newDiscount = (float)$decision['discount'];

            if (abs($oldDiscount - $newDiscount) < self::DISCOUNT_TOLERANCE && decode_html((string)$item['auto_discount_source']) === $decision['source']) {
                $result['unchanged']++;
                continue;
            }

            $result['updated']++;
            $itemId = (int)$item['inventoryitemid'];
            $productId = (int)$item['productid'];
            $result['items'][] = [
                'id'           => $itemId,
                'name'         => decode_html((string)$item['item_text']) ?: decode_html((string)(getEntityName((string)getSalesEntityType($productId), [$productId])[$productId] ?? '')),
                'old_discount' => $oldDiscount,
                'new_discount' => $newDiscount,
                'source'       => $decision['source'],
                'label'        => $decision['label'],
            ];

            if (!$save) {
                continue;
            }

            $itemModel = Vtiger_Record_Model::getInstanceById($itemId, 'InventoryItem');
            $itemModel->set('mode', 'edit');
            self::applyDecision($itemModel, $decision, true);
            // The discount is decided by the system, also for a profile that cannot edit the discount fields
            $itemModel->getEntity()->isWorkFlowFieldUpdate = true;
            $itemModel->save();
            self::saveAutoDiscount($itemId, $decision);
        }

        if ($save && $result['updated']) {
            InventoryItem_ParentEntity_Model::updateTotals($parentId);
        }

        return $result;
    }

    /**
     * Automatic discount fields of a manual item for the account: only when the decision differs from the stored one.
     *
     * @param array  $item         row of InventoryItem_Module_Model::fetchItemsForId()
     * @param int    $accountId
     * @param string $parentModule
     * @param string $date         date of the document, Y-m-d
     * @param bool   $save         false = dry run, only the result is extended
     * @param array  $result       result of recalculateItems(), gets the item in `manual_items`
     *
     * @return void
     */
    protected static function recalculateManualItem(array $item, int $accountId, string $parentModule, string $date, bool $save, array &$result): void
    {
        $productId = (int)$item['productid'];
        $decision = $productId > 0 ? InventoryItem_DiscountResolver_Model::decide($productId, $accountId, $parentModule, (float)$item['quantity'], $date) : null;

        if (null === $decision || !self::isAutoDiscountChanged($item, $decision)) {
            return;
        }

        $result['manual_items'][] = [
            'id'            => (int)$item['inventoryitemid'],
            'auto_discount' => (float)$decision['discount'],
            'source'        => $decision['source'],
            'label'         => $decision['label'],
        ];

        if ($save) {
            self::saveAutoDiscount((int)$item['inventoryitemid'], $decision);
        }
    }

    /**
     * @param array $item     stored item values with auto_discount and auto_discount_source
     * @param array $decision result of decide()
     *
     * @return bool the stored automatic discount fields differ from the decision
     */
    protected static function isAutoDiscountChanged(array $item, array $decision): bool
    {
        $autoDiscount = $item['auto_discount'] ?? null;

        return null === $autoDiscount || '' === $autoDiscount
            || abs((float)$autoDiscount - (float)$decision['discount']) >= self::DISCOUNT_TOLERANCE
            || decode_html((string)($item['auto_discount_source'] ?? '')) !== $decision['source'];
    }

    /**
     * Save of a saved document from its edit view: when the user confirmed the recalculation (REQUEST_RECALCULATE, after
     * an account change or with the Recalculate button), the automatic items are recalculated for the account being saved.
     * It runs before the rows of the simplified block are saved, so a posted row with the new automatic percentage equals
     * the stored discount and stays automatic. Once per document and request; nothing is done for a new document, without
     * the flag or when the status being saved is a locked state.
     *
     * @param CRMEntity $entity document being saved
     *
     * @return array|null result of recalculateItems(); null when nothing was requested
     * @throws Exception
     */
    public static function recalculateItemsOnSave(CRMEntity $entity): ?array
    {
        $request = new Vtiger_Request($_REQUEST, $_REQUEST);

        if (!self::isRecalculationRequested($entity, $request) || InventoryItem_DiscountDocument_Model::isEntityLocked($entity)) {
            return null;
        }

        $parentId = (int)$entity->id;
        self::$recalculatedOnSave[$parentId] = true;

        return self::recalculateItems($parentId, max(0, (int)($entity->column_fields[InventoryItem_DiscountDocument_Model::PARENT_ACCOUNT_FIELD] ?? 0)), true);
    }

    /**
     * @param CRMEntity      $entity
     * @param Vtiger_Request $request
     *
     * @return bool the request is the save of this saved document with the confirmed recalculation, not done yet
     */
    protected static function isRecalculationRequested(CRMEntity $entity, Vtiger_Request $request): bool
    {
        $parentId = (int)$entity->id;

        return $parentId > 0
            && 'edit' === $entity->mode
            && '1' === (string)$request->get(self::REQUEST_RECALCULATE)
            && $parentId === (int)$request->get('record')
            && (string)$entity->moduleName === (string)$request->get('module')
            && InventoryItem_Utils_Helper::isInventoryModule((string)$entity->moduleName)
            && empty(self::$recalculatedOnSave[$parentId]);
    }

    /**
     * An item is automatic while its discount is the stored automatic percentage.
     *
     * @param array|InventoryItem_Record_Model $item
     *
     * @return bool
     */
    public static function isAutomatic(array|InventoryItem_Record_Model $item): bool
    {
        $values = $item instanceof InventoryItem_Record_Model ? $item->getData() : $item;
        $autoDiscount = $values['auto_discount'] ?? null;

        return 'Percentage' === ($values['discount_type'] ?? '')
            && null !== $autoDiscount && '' !== $autoDiscount
            && abs((float)($values['discount'] ?? 0) - (float)$autoDiscount) < self::DISCOUNT_TOLERANCE;
    }
}
