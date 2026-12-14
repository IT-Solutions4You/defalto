<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_SaveFromPopup_Action extends Vtiger_SaveAjax_Action
{
    /**
     * Fields of the automatic discount; request values are always ignored.
     */
    protected const AUTO_DISCOUNT_FIELDS = ['auto_discount', 'auto_discount_source'];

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
        $response = new Vtiger_Response();

        try {
            $moduleName = 'InventoryItem';

            if ($request->has('insert_after_sequence') && !empty($request->get('insert_after_sequence'))) {
                $allItems = InventoryItem_Module_Model::fetchItemsForId((int)$request->get('source_record'), true);

                foreach ($allItems as $item) {
                    $itemModel = Vtiger_Record_Model::getInstanceById($item['inventoryitemid'], $moduleName);

                    if ($itemModel->get('sequence') > $request->get('insert_after_sequence')) {
                        $itemModel->set('sequence', $itemModel->get('sequence') + 1);
                        $itemModel->set('mode', 'edit');
                        $itemModel->save();
                    }

                    unset($itemModel);
                }

                $request->set('sequence', (int)$request->get('insert_after_sequence') + 1);
            }

            $itemModel = Vtiger_Record_Model::getCleanInstance($moduleName);

            if ($request->get('record')) {
                $itemModel = Vtiger_Record_Model::getInstanceById($request->get('record'), $moduleName);
                $itemModel->set('mode', 'edit');
            }

            // Values of the item before the request (empty for a new item), for the automatic discount
            $storedItem = $itemModel->getId() ? $itemModel->getData() : [];
            $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
            $fieldModelList = $moduleModel->getFields();
            $protectedFields = $this->getProtectedDiscountFields((int)$request->get('source_record'));

            foreach ($fieldModelList as $fieldName => $fieldModel) {
                if (in_array($fieldName, self::AUTO_DISCOUNT_FIELDS, true)) {
                    // Set by the server only (setAutomaticDiscount())
                    continue;
                }

                if (in_array($fieldName, $protectedFields, true) || ($protectedFields && !$fieldModel->isEditable() && !in_array($fieldName, ['price', 'purchase_cost'], true))) {
                    // Stored values stay as they are, they are only recalculated
                    continue;
                }

                $fieldValue = $request->get($fieldName, null);
                $fieldValue = $fieldModel->getUITypeModel()->getRequestValue($fieldValue);

                if ('unit' === $fieldName && null !== $fieldValue) {
                    $fieldValue = InventoryItem_Utils_Helper::getUnitValue((string)$fieldValue);
                }

                if (null !== $fieldValue) {
                    $itemModel->set($fieldName, $fieldValue);
                }
            }

            $itemModel->set('parentid', $request->get('source_record'));
            $itemModel->set('sequence', $this->decideSequence((int)$request->get('sequence'), (int)$request->get('source_record')));
            $this->setReadOnlyPrices($itemModel, $request);
            $automaticDiscount = $this->setAutomaticDiscount($itemModel, $request, $storedItem);

            if ($protectedFields) {
                $this->setProtectedDiscountDefaults($itemModel, $protectedFields, (int)$request->get('source_record'));
                // Calculated discount values are written by the system, even when the profile has the discount fields read-only
                $itemModel->getEntity()->isWorkFlowFieldUpdate = true;
            }

            $itemModel->save();
            $itemModel->saveTaxId((int)$request->get('taxid'));

            if ($automaticDiscount['decided']) {
                InventoryItem_Discount_Model::saveAutoDiscount((int)$itemModel->getId(), $automaticDiscount['decision']);
            }

            InventoryItem_ParentEntity_Model::updateTotals((int)$request->get('source_record'));

            $entity = $itemModel->getEntity();
            $response->setResult($entity->column_fields->getColumnFields());
        } catch (Exception $e) {
            $response->setError($e->getMessage());
        }

        $response->emit();
    }

    /**
     * Item fields the profile of the user is not allowed to change; the request values of these fields are ignored.
     *
     * @param int $parentId
     *
     * @return array
     */
    protected function getProtectedDiscountFields(int $parentId): array
    {
        $fields = [];

        if (!InventoryItem_ParentEntity_Model::isDiscountEditable()) {
            $fields = InventoryItem_ParentEntity_Model::itemDiscountFields;
        }

        if (!InventoryItem_ParentEntity_Model::isOverallDiscountEditable($parentId)) {
            $fields[] = 'overall_discount';
        }

        return $fields;
    }

    /**
     * A new item takes the overall discount of the document, even when the user cannot change it.
     *
     * @param Vtiger_Record_Model $itemModel
     * @param array               $protectedFields
     * @param int                 $parentId
     *
     * @return void
     * @throws Exception
     */
    protected function setProtectedDiscountDefaults(Vtiger_Record_Model $itemModel, array $protectedFields, int $parentId): void
    {
        if ($itemModel->getId() || !in_array('overall_discount', $protectedFields, true)) {
            return;
        }

        $parentRecordModel = Vtiger_Record_Model::getInstanceById($parentId, getSalesEntityType($parentId));
        $itemModel->set('overall_discount', (float)$parentRecordModel->get('overall_discount'));
    }

    /**
     * Unit price and purchase cost the user's profile does not allow to edit are set on the server:
     * - price: catalogue price of the item; when the catalogue price is 0 (price on request) the entered price is kept,
     * - purchase cost: purchase cost of the item.
     * An existing item keeps its stored values unless the product was changed.
     * CRMEntity saves only fields editable by the profile, so the save is allowed to write these values.
     *
     * @param Vtiger_Record_Model $itemModel
     * @param Vtiger_Request      $request
     *
     * @return void
     * @throws Exception
     */
    protected function setReadOnlyPrices(Vtiger_Record_Model $itemModel, Vtiger_Request $request): void
    {
        $productId = (int)$itemModel->get('productid');

        if (!$productId) {
            return;
        }

        $moduleModel = $itemModel->getModule();
        $priceField = $moduleModel->getField('price');
        $purchaseCostField = $moduleModel->getField('purchase_cost');
        $protectPrice = $priceField && !$priceField->isEditable();
        $protectPurchaseCost = $purchaseCostField && !$purchaseCostField->isEditable();

        if (!$protectPrice && !$protectPurchaseCost) {
            return;
        }

        $storedItem = $itemModel->getId() ? Vtiger_Record_Model::getInstanceById($itemModel->getId(), 'InventoryItem') : null;
        $productChanged = !$storedItem || (int)$storedItem->get('productid') !== $productId;
        $sourceRecordModel = Vtiger_Record_Model::getInstanceById($request->get('source_record'), $request->get('source_module'));
        $currencyId = (int)$sourceRecordModel->get('currency_id');

        if ($protectPrice) {
            $priceData = InventoryItem_Utils_Helper::decideItemPriceAndPriceBook($productId, $currencyId, (int)$sourceRecordModel->get('pricebookid'));
            $catalogPrice = (float)$priceData['price'];

            if ($catalogPrice > 0) {
                $itemModel->set('price', $productChanged ? $catalogPrice : $storedItem->get('price'));
            }
        }

        if ($protectPurchaseCost) {
            $itemModel->set('purchase_cost', $productChanged ? InventoryItem_Utils_Helper::getItemPurchaseCost($productId, $currencyId) : $storedItem->get('purchase_cost'));
        }

        $itemModel->getEntity()->isWorkFlowFieldUpdate = true;
    }

    /**
     * Automatic discount of a new item or of an item whose product/service changed (otherwise nothing is changed):
     * - a user who may edit the discount keeps the posted discount (prefilled from GetItemDetails),
     * - for a user who may not edit it the decision sets the discount type and percentage before the save, so
     *   recalculate() uses it, and the save is allowed to write it (isWorkFlowFieldUpdate),
     * - the automatic fields always come from the decision (cleared when decide() returns null); the caller stores
     *   them with InventoryItem_Discount_Model::saveAutoDiscount() after the save.
     * An existing item with the same product is decided again only when its quantity changes and the document is not locked
     * (volume discounts, InventoryItem_Discount_Model::applyQuantityChange()): an automatic item follows the decision unless the
     * user changed the discount too, a manual item gets only the automatic fields.
     * The account is the posted `account_id` (edit view of the document), otherwise the account of the document; the
     * decision uses the quantity of the item and the date of the document (getDocumentDate()).
     *
     * @param Vtiger_Record_Model $itemModel
     * @param Vtiger_Request      $request
     * @param array               $storedItem values of the item before the request, empty for a new item
     *
     * @return array ['decided' => bool, 'decision' => array|null]
     */
    protected function setAutomaticDiscount(Vtiger_Record_Model $itemModel, Vtiger_Request $request, array $storedItem): array
    {
        $productId = (int)$itemModel->get('productid');
        $parentId = (int)$request->get('source_record');
        $accountId = InventoryItem_Discount_Model::getAccountIdForRequest($request, $parentId);
        $parentModule = (string)getSalesEntityType($parentId);

        if ($itemModel->getId() && $productId === (int)($storedItem['productid'] ?? 0)) {
            return $this->setQuantityDiscount($itemModel, $request, $storedItem, $accountId, $parentModule);
        }

        $decision = InventoryItem_Discount_Model::decide(
            $productId,
            $accountId,
            $parentModule,
            (float)$itemModel->get('quantity'),
            InventoryItem_Discount_Model::getDocumentDate($parentId, $request)
        );
        $discountEditable = InventoryItem_ParentEntity_Model::isDiscountEditable();
        InventoryItem_Discount_Model::applyDecision($itemModel, $decision, !$discountEditable);

        if (!$discountEditable && null !== $decision) {
            $itemModel->getEntity()->isWorkFlowFieldUpdate = true;
        }

        return ['decided' => true, 'decision' => $decision];
    }

    /**
     * Volume recalculation of an existing item whose quantity changed; nothing on a locked document (the stored status
     * decides, like every save of items).
     *
     * @param Vtiger_Record_Model $itemModel
     * @param Vtiger_Request      $request
     * @param array               $storedItem values of the item before the request
     * @param int                 $accountId
     * @param string              $parentModule
     *
     * @return array ['decided' => bool, 'decision' => array|null]
     */
    protected function setQuantityDiscount(Vtiger_Record_Model $itemModel, Vtiger_Request $request, array $storedItem, int $accountId, string $parentModule): array
    {
        $parentId = (int)$request->get('source_record');

        if (!InventoryItem_Discount_Model::isQuantityChanged($storedItem, (int)$itemModel->get('productid'), (float)$itemModel->get('quantity'))
            || InventoryItem_Discount_Model::isParentLocked($parentId)) {
            return ['decided' => false, 'decision' => null];
        }

        $decision = InventoryItem_Discount_Model::applyQuantityChange($itemModel, $storedItem, $accountId, $parentModule, InventoryItem_Discount_Model::getDocumentDate($parentId, $request));

        if (null !== $decision) {
            // The discount follows the decision also for a profile that cannot edit the discount fields
            $itemModel->getEntity()->isWorkFlowFieldUpdate = true;
        }

        return ['decided' => null !== $decision, 'decision' => $decision];
    }

    /**
     * If the record comes with sequence, return this sequence
     * If there are some lines in the parent record, get the max sequence + 1 and return it
     * Otherwise return 1 - supposing it is the newly created first line
     *
     * @param int $sequence
     * @param int $parentId
     *
     * @return int
     */
    protected function decideSequence(int $sequence, int $parentId): int
    {
        if ($sequence > 0) {
            return $sequence;
        }

        $db = PearDatabase::getInstance();
        $sql = 'SELECT COALESCE(MAX(sequence)+1, 1) AS new_sequence 
                FROM df_inventoryitem
                INNER JOIN vtiger_crmentity ON vtiger_crmentity.crmid = df_inventoryitem.inventoryitemid AND vtiger_crmentity.deleted = 0
                WHERE parentid = ?';
        $res = $db->pquery($sql, [$parentId]);

        if ($db->num_rows($res)) {
            $row = $db->fetchByAssoc($res);

            return $row['new_sequence'];
        }

        return 1;
    }
}