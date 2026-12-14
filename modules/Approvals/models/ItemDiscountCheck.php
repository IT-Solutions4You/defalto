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
 * Item discount over a limit: the limit of an item comes from the discount matrix of InventoryItem
 * (InventoryItem_Discount_Model::getItemLimit(): the max % of the matrix cell of the item and the account group, raised
 * by an exception or promotion), for the account and the date of the document, and is adjusted by the own limit of the
 * role of the requester (Approvals_RoleLimit_Model::getOwnLimit(); without role settings it is the matrix max).
 *
 * Effective discount of an item = 1 − (item total after the item and the overall discount) / (list price × quantity).
 * It covers a lowered unit price, every discount type and the overall discount of the document. A negative adjustment of
 * the document is a discount too: it is split among the items in proportion to their totals (getAdjustmentFactor()).
 * A positive adjustment (a fee) does not lower the discounts and is ignored.
 *
 * Not checked: documents of a module without automatic discounts, products without a list price, items whose matrix cell
 * has no max and no exception applies. The check has no settings of its own (check_config of the rule is ignored).
 */
class Approvals_ItemDiscountCheck_Model extends Approvals_Check_Model
{
    /** Products and services loaded in this request [id => record model] */
    protected static array $products = [];

    /** Dates of the documents [record id => Y-m-d] */
    protected array $documentDates = [];

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function evaluate(Vtiger_Record_Model $recordModel, int $requesterId = 0): array
    {
        $rows = [];
        $items = Approvals_RecordItems_Model::getItems((int)$recordModel->getId());
        $factor = self::getAdjustmentFactor((float)$recordModel->get('adjustment'), self::getItemsTotal($items));

        foreach ($items as $item) {
            $item['price_after_overall_discount'] = round((float)$item['price_after_overall_discount'] * $factor, 2);
            $row = $this->checkItem($recordModel, $item, $requesterId);

            if ($row && $row['over']) {
                unset($row['over']);
                $rows[] = $row;
            }
        }

        return [
            'required' => !empty($rows),
            'reason' => $this->getReason($rows),
            'rows' => $rows,
        ];
    }

    /**
     * Checks one item of a document – a stored item or an item being edited (totals from
     * Approvals_RecordItems_Model::calculateItem()).
     *
     * @param Vtiger_Record_Model $recordModel document (module, currency, account, date)
     * @param array               $item        productid, quantity, pricebookid, price_after_overall_discount
     * @param int                 $requesterId user whose role gives the own limit; 0 = current user
     *
     * @return array|null null when the item is not checked, otherwise product, discount, limit (own limit of the
     *                    requester), difference, limit_source (label of the origin of the limit and the role),
     *                    matrix_limit (max of the matrix, for the approve limits of the roles) and over (true when the
     *                    discount is over the limit)
     * @throws Exception
     */
    public function checkItem(Vtiger_Record_Model $recordModel, array $item, int $requesterId = 0): ?array
    {
        $moduleName = $recordModel->getModuleName();
        $productId = (int)$item['productid'];
        $quantity = (float)$item['quantity'];

        if (!InventoryItem_Discount_Model::isEnabledForModule($moduleName) || !$productId || $quantity <= 0 || !isRecordExists($productId)) {
            return null;
        }

        $currencyId = (int)$recordModel->get('currency_id') ?: 1;
        $product = $this->getProduct($productId);

        // A deleted price book falls back to the list price of the product
        $priceBookId = (int)$item['pricebookid'];
        $priceBookId = $priceBookId && isRecordExists($priceBookId) ? $priceBookId : 0;
        $listPrice = (float)InventoryItem_Utils_Helper::decideItemPriceAndPriceBook($productId, $currencyId, $priceBookId)['price'];

        if ($listPrice <= 0) {
            // Price on request: nothing to compare with
            return null;
        }

        $accountId = (int)$recordModel->get(InventoryItem_Discount_Model::PARENT_ACCOUNT_FIELD);
        $limit = InventoryItem_Discount_Model::getItemLimit($productId, $accountId, $moduleName, $quantity, $this->getDocumentDate($recordModel));

        if (null === $limit) {
            return null;
        }

        // Item totals are rounded to cents, so the list price total is rounded the same way
        $listTotal = round($listPrice * $quantity, 2);

        if ($listTotal <= 0) {
            return null;
        }

        $total = (float)$item['price_after_overall_discount'];
        $discount = round((1 - $total / $listTotal) * 100, 2);
        $requesterId = $requesterId ?: (int)Users_Record_Model::getCurrentUserModel()->getId();
        $roleLimit = Approvals_RoleLimit_Model::getInstance();
        $roleId = $roleLimit->getUserRoleId($requesterId);
        $limitValue = $roleId ? $roleLimit->getOwnLimit($roleId, $limit) : round((float)$limit['base'], 2);
        $limitSource = decode_html((string)$limit['label']);

        if ($roleId) {
            $limitSource = sprintf(vtranslate('LBL_LIMIT_SOURCE_ROLE', 'Approvals'), $limitSource, $roleLimit->getRoleName($roleId));
        }

        return [
            'product' => decode_html($product->getName()),
            'discount' => $discount,
            'limit' => $limitValue,
            'difference' => round($discount - $limitValue, 2),
            'limit_source' => $limitSource,
            'matrix_limit' => round((float)$limit['base'], 2),
            'over' => $discount > $limitValue,
        ];
    }

    /**
     * @param int $productId
     *
     * @return Vtiger_Record_Model
     * @throws Exception
     */
    protected function getProduct(int $productId): Vtiger_Record_Model
    {
        if (!isset(self::$products[$productId])) {
            self::$products[$productId] = Vtiger_Record_Model::getInstanceById($productId);
        }

        return self::$products[$productId];
    }

    /**
     * Returns the share of the item totals left after a negative adjustment of the document: (S + adjustment) / S, where
     * S is the sum of the item totals after the overall discount. Every item total is multiplied by it, so the
     * adjustment is split among the items in proportion to their totals. A positive adjustment is ignored (1).
     *
     * @param float $adjustment adjustment of the document
     * @param float $itemsTotal sum of the item totals after the overall discount
     *
     * @return float 0–1
     */
    public static function getAdjustmentFactor(float $adjustment, float $itemsTotal): float
    {
        if ($adjustment >= 0 || $itemsTotal <= 0) {
            return 1.0;
        }

        return max(0.0, ($itemsTotal + $adjustment) / $itemsTotal);
    }

    /**
     * @param array $items items of Approvals_RecordItems_Model::getItems()
     *
     * @return float sum of the item totals after the overall discount
     */
    public static function getItemsTotal(array $items): float
    {
        return round(array_sum(array_map('floatval', array_column($items, 'price_after_overall_discount'))), 2);
    }

    /**
     * Sets the date of a document that is not saved yet, or whose date was changed in the edit form (the date posted
     * by the form, InventoryItem_Discount_Model::getDocumentDate() with the request).
     *
     * @param int    $recordId document; 0 = a new document
     * @param string $date     Y-m-d
     *
     * @return void
     */
    public function setDocumentDate(int $recordId, string $date): void
    {
        $this->documentDates[$recordId] = $date;
    }

    /**
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string date of the document for the exceptions of the matrix (InventoryItem_Discount_Model::getDocumentDate())
     */
    protected function getDocumentDate(Vtiger_Record_Model $recordModel): string
    {
        $recordId = (int)$recordModel->getId();

        if (!isset($this->documentDates[$recordId])) {
            $this->documentDates[$recordId] = InventoryItem_Discount_Model::getDocumentDate($recordId);
        }

        return $this->documentDates[$recordId];
    }

    /**
     * Returns the reason of the request: one line per item over its limit.
     *
     * @param array $rows
     *
     * @return string
     */
    protected function getReason(array $rows): string
    {
        if (empty($rows)) {
            return vtranslate('LBL_REASON_WITHIN_LIMITS', 'Approvals');
        }

        $lines = [vtranslate('LBL_REASON_DISCOUNT_OVER_LIMIT', 'Approvals')];

        foreach ($rows as $row) {
            $lines[] = sprintf(
                vtranslate('LBL_REASON_DISCOUNT_ROW', 'Approvals'),
                $row['product'],
                $row['limit_source'],
                self::formatPercent($row['discount']),
                self::formatPercent($row['limit'])
            );
        }

        return implode("\n", $lines);
    }

    /**
     * Returns the source of the limit of a result row; rows stored by Approvals 1.0 have the grid row and column instead.
     *
     * @param array $row row of evaluate() or of the stored details of a request
     *
     * @return string
     */
    public static function getLimitSource(array $row): string
    {
        if (isset($row['limit_source'])) {
            return (string)$row['limit_source'];
        }

        return implode(' / ', array_filter([(string)($row['row'] ?? ''), (string)($row['column'] ?? '')], 'strlen'));
    }

    /**
     * @param float $value
     *
     * @return string
     */
    public static function formatPercent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
