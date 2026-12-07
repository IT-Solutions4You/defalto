<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_Record_Model extends Vtiger_Record_Model
{
    /**
     * @inheritDoc
     */
    public function save(): void
    {
        $productId = $this->get('productid');

        if ($productId) {
            $this->recalculate();
        }

        parent::save();
    }

    /**
     * The rows are shown and printed in the currency of the document, the currency column of the row itself is not maintained.
     *
     * @inheritDoc
     */
    public function fetchCurrencyId(): int
    {
        $parentId = (int)$this->get('parentid');

        if (!$parentId && $this->getId()) {
            $db = PearDatabase::getInstance();
            $result = $db->pquery('SELECT parentid FROM df_inventoryitem WHERE inventoryitemid = ?', [$this->getId()]);
            $parentId = (int)$db->query_result($result, 0, 'parentid');
        }

        if ($parentId) {
            $parentModuleName = getSalesEntityType($parentId);
            $parentFocus = CRMEntity::getInstance($parentModuleName);

            if (columnExists('currency_id', $parentFocus->table_name)) {
                $db = PearDatabase::getInstance();
                $result = $db->pquery(
                    'SELECT currency_id FROM ' . $parentFocus->table_name . ' WHERE ' . $parentFocus->table_index . ' = ?',
                    [$parentId]
                );

                if ($db->num_rows($result)) {
                    return (int)$db->query_result($result, 0, 'currency_id');
                }
            }
        }

        return parent::fetchCurrencyId();
    }

    /**
     * Calculates the totals of the row (subtotal, discounts, tax, price total) from its quantity and price
     *
     * @return void
     */
    public function recalculate()
    {
        $quantity = (float)$this->get('quantity');
        $price = (float)$this->get('price');
        $subtotal = round($quantity * $price, 2);
        $discountType = $this->get('discount_type');
        $discount = (float)$this->get('discount');
        $discountAmount = 0;

        switch ($discountType) {
            case 'Percentage':
                $discountAmount = $subtotal * $discount / 100;
                break;
            case 'Direct':
                $discountAmount = (float)$this->get('discount_amount');
                break;
            case 'Discount per Unit':
                $discountAmount = $quantity * $discount;
        }

        $priceAfterDiscount = $subtotal - $discountAmount;
        $overallDiscount = (float)$this->get('overall_discount');
        $overallDiscountAmount = 0;

        if ($overallDiscount > 0) {
            $overallDiscountAmount = round($priceAfterDiscount * $overallDiscount / 100, 2);
        }

        $priceAfterOverallDiscount = $priceAfterDiscount - $overallDiscountAmount;
        $discountsAmount = $discountAmount + $overallDiscountAmount;
        $purchaseCost = (float)$this->get('purchase_cost');
        $purchaseCostAmount = round($purchaseCost * $quantity, 2);
        $decimals = InventoryItem_Utils_Helper::fetchDecimals();
        $marginDecimals = $decimals['margin'] ?? 2;
        $margin = $marginAmount = 0;
        $marginCombined = '';

        if ($priceAfterOverallDiscount > 0) {
            $marginAmount = $priceAfterOverallDiscount - $purchaseCostAmount;
            $margin = round(($marginAmount * 100) / $priceAfterOverallDiscount, $marginDecimals);
        }

        $marginCombined = InventoryItem_Utils_Helper::buildMarginCombinedValue($marginAmount, $margin);

        $tax = (float)$this->get('tax');
        $taxAmount = round($priceAfterOverallDiscount * $tax / 100, 2);
        $priceTotal = $priceAfterOverallDiscount + $taxAmount;

        if ($subtotal != $this->get('subtotal')) {
            $this->set('subtotal', $subtotal);
        }

        if ($discountAmount != $this->get('discount_amount')) {
            $this->set('discount_amount', $discountAmount);
        }

        if ($priceAfterDiscount != $this->get('price_after_discount')) {
            $this->set('price_after_discount', $priceAfterDiscount);
        }

        if ($overallDiscountAmount != $this->get('overall_discount_amount')) {
            $this->set('overall_discount_amount', $overallDiscountAmount);
        }

        if ($priceAfterOverallDiscount != $this->get('price_after_overall_discount')) {
            $this->set('price_after_overall_discount', $priceAfterOverallDiscount);
        }

        if ($discountsAmount != $this->get('discounts_amount')) {
            $this->set('discounts_amount', $discountsAmount);
        }

        if ($purchaseCostAmount != $this->get('purchase_cost_amount')) {
            $this->set('purchase_cost_amount', $purchaseCostAmount);
        }

        if ($taxAmount != $this->get('tax_amount')) {
            $this->set('tax_amount', $taxAmount);
        }

        if ($priceTotal != $this->get('price_total')) {
            $this->set('price_total', $priceTotal);
        }

        if ($margin != $this->get('margin')) {
            $this->set('margin', $margin);
        }

        if ($marginAmount != $this->get('margin_amount')) {
            $this->set('margin_amount', $marginAmount);
        }

        if ($marginCombined !== $this->get('margin_combined')) {
            $this->set('margin_combined', $marginCombined);
        }
    }

    /**
     * Saves the tax selected for the item. Without a selected tax the tax record is removed. A selected active tax keeps
     * its record also at 0 %, whatever type the percentage value has, so the line stays linked to it (for example an
     * exemption or reverse charge). A tax that is not active is removed at 0 %, because the readers do not see it.
     *
     * @param int $taxId Tax selected for the line, 0 for no tax
     *
     * @return void
     * @throws Exception
     */
    public function saveTaxId(int $taxId): void
    {
        if (!$this->getId()) {
            return;
        }

        $taxPercentage = $this->get('tax');
        $taxRel = $this->retrieveTaxRel();
        $oldTaxId = $taxRel['taxId'];
        $oldTaxPercentage = $taxRel['percentage'];

        if ($oldTaxId === $taxId && $oldTaxPercentage == $taxPercentage) {
            return;
        }

        $taxRecord = Core_TaxRecord_Model::getInstance($this->getId());
        $taxRecord->set('record_id', $this->getId());
        $taxRecord->set('tax_id', $oldTaxId);
        $taxRecord->retrieveId();

        if (!$taxId || (0.0 === (float)$taxPercentage && !$this->isActiveTax($taxId))) {
            $taxRecord->delete();
        } else {
            $taxRecord->set('tax_id', $taxId);
            $taxRecord->set('percentage', (float)$taxPercentage);
            $taxRecord->set('amount', (float)$this->get('tax_amount'));
            $taxRecord->save();
        }
    }

    /**
     * Checks whether the tax exists, is not deleted and is active, so that the readers of the item tax record see it.
     *
     * @param int $taxId Tax id
     *
     * @return bool True for an active tax
     * @throws Exception
     */
    public function isActiveTax(int $taxId): bool
    {
        $tax = Core_Tax_Model::getAllTaxes()[$taxId] ?? null;

        return $tax && $tax->isActive();
    }

    /**
     * @return array
     * @throws Exception
     */
    public function retrieveTaxRel(): array
    {
        $taxRecord = Core_TaxRecord_Model::getInstance($this->getId());
        /** @var Core_Tax_Model $tax */
        foreach ($taxRecord->getTaxes() as $tax) {
            if ($tax->isActiveForRecord()) {
                return [
                    'taxId' => $tax->getId(),
                    'percentage' => $tax->getPercentage(),
                ];
            }
        }

        return [
            'taxId' => 0,
            'percentage' => 0.0,
        ];
    }
}
