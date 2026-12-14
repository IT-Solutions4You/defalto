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
 * Reads the items of an inventory record (df_inventoryitem) for the approval checks and the content fingerprint.
 */
class Approvals_RecordItems_Model
{
    /**
     * Returns the items of a record in their order.
     *
     * @param int $recordId
     *
     * @return array rows with productid, quantity, price, discount_type, discount, overall_discount,
     *               price_after_discount, price_after_overall_discount, pricebookid
     * @throws Exception
     */
    public static function getItems(int $recordId): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT i.inventoryitemid, i.productid, i.item_text, i.quantity, i.price, i.discount_type, i.discount,
                    i.overall_discount, i.price_after_discount, i.price_after_overall_discount, i.pricebookid
             FROM df_inventoryitem i
             INNER JOIN vtiger_crmentity e ON e.crmid = i.inventoryitemid AND e.deleted = 0
             WHERE i.parentid = ?
             ORDER BY i.sequence, i.inventoryitemid',
            [$recordId]
        );
        $items = [];

        while ($row = $db->fetchByAssoc($result)) {
            $items[] = $row;
        }

        return $items;
    }

    /**
     * Calculates the totals of an item being edited (not saved yet) the same way InventoryItem_Record_Model does
     * when it saves an item: subtotal rounded to cents, item discount, overall discount rounded to cents.
     *
     * @param array $data productid, quantity, price, discount_type, discount, discount_amount, overall_discount, pricebookid
     *
     * @return array item with price_after_overall_discount
     */
    public static function calculateItem(array $data): array
    {
        $quantity = (float)($data['quantity'] ?? 0);
        $price = (float)($data['price'] ?? 0);
        $discount = (float)($data['discount'] ?? 0);
        $subtotal = round($quantity * $price, 2);
        $discountAmount = match ((string)($data['discount_type'] ?? '')) {
            'Percentage' => $subtotal * $discount / 100,
            'Direct' => (float)($data['discount_amount'] ?? $discount),
            'Discount per Unit' => $quantity * $discount,
            default => 0.0,
        };
        $priceAfterDiscount = $subtotal - $discountAmount;
        $overallDiscount = (float)($data['overall_discount'] ?? 0);
        $overallDiscountAmount = $overallDiscount > 0 ? round($priceAfterDiscount * $overallDiscount / 100, 2) : 0.0;

        return [
            'productid' => (int)($data['productid'] ?? 0),
            'quantity' => $quantity,
            'pricebookid' => (int)($data['pricebookid'] ?? 0),
            'price_after_overall_discount' => $priceAfterDiscount - $overallDiscountAmount,
        ];
    }
}
