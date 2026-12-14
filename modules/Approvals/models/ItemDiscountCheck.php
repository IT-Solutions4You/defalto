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
 * Item discount over a limit: the limit of an item comes from a grid of a product field (rows, for example the product
 * category) and optionally a field of a related record (columns, for example the price category of the organization).
 *
 * Effective discount of an item = 1 − (item total after the item and the overall discount) / (list price × quantity).
 * It covers a lowered unit price, every discount type and the overall discount of the document.
 *
 * Settings (check_config of the rule):
 * - row_field: field of Products whose value selects the row (productcategory)
 * - column_field: "<reference field>.<field>" of the record whose value selects the column (account_id.industry), empty for one column
 * - limits: [row value => [column value => max discount %]]; an empty cell is not checked
 * - default_row, default_column: used for an empty value or a value without limits
 * - skip_rows: row values that are not checked
 * - skip_services, skip_zero_price: services and products without a list price are not checked
 */
class Approvals_ItemDiscountCheck_Model extends Approvals_Check_Model
{
    /** Products and services loaded in this request [id => record model] */
    protected static array $products = [];

    /** Column values of the related records [record id => value] */
    protected array $columnValues = [];

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function evaluate(Vtiger_Record_Model $recordModel): array
    {
        $rows = [];

        foreach (Approvals_RecordItems_Model::getItems((int)$recordModel->getId()) as $item) {
            $row = $this->checkItem($recordModel, $item);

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
     * @param Vtiger_Record_Model $recordModel document (currency, partner)
     * @param array               $item        productid, quantity, pricebookid, price_after_overall_discount
     *
     * @return array|null null when the item is not checked, otherwise product, row, column, discount, limit,
     *                    difference and over (true when the discount is over the limit)
     * @throws Exception
     */
    public function checkItem(Vtiger_Record_Model $recordModel, array $item): ?array
    {
        $currencyId = (int)$recordModel->get('currency_id') ?: 1;
        $columnValue = $this->getColumnValue($recordModel);
        $productId = (int)$item['productid'];
        $quantity = (float)$item['quantity'];

        if (!$productId || $quantity <= 0 || !isRecordExists($productId)) {
            return null;
        }

        $product = $this->getProduct($productId);

        if ('Services' === $product->getModuleName() && !empty($this->config['skip_services'])) {
            return null;
        }

        // A deleted price book falls back to the list price of the product
        $priceBookId = (int)$item['pricebookid'];
        $priceBookId = $priceBookId && isRecordExists($priceBookId) ? $priceBookId : 0;
        $listPrice = (float)InventoryItem_Utils_Helper::decideItemPriceAndPriceBook($productId, $currencyId, $priceBookId)['price'];

        if ($listPrice <= 0) {
            // Price on request: nothing to compare with
            return null;
        }

        $rowValue = $this->getRowValue($product);

        if (in_array($rowValue, (array)($this->config['skip_rows'] ?? []), true)) {
            return null;
        }

        $limit = $this->getLimit($rowValue, $columnValue);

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

        return [
            'product' => decode_html($product->getName()),
            'row' => vtranslate($rowValue, $product->getModuleName()),
            'column' => '' !== $columnValue ? vtranslate($columnValue, $this->getColumnModule()) : '',
            'discount' => $discount,
            'limit' => $limit,
            'difference' => round($discount - $limit, 2),
            'over' => $discount > $limit,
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
     * Returns the row of a product: its value of the row field, or the default row for an empty value or a value without limits.
     *
     * @param Vtiger_Record_Model $product
     *
     * @return string
     */
    protected function getRowValue(Vtiger_Record_Model $product): string
    {
        $rowField = (string)($this->config['row_field'] ?? '');
        $value = $rowField ? trim(decode_html((string)$product->get($rowField))) : '';
        $limits = (array)($this->config['limits'] ?? []);

        if ('' === $value || !isset($limits[$value]) || !$this->hasLimits((array)$limits[$value])) {
            $isSkipped = '' !== $value && in_array($value, (array)($this->config['skip_rows'] ?? []), true);

            return $isSkipped ? $value : (string)($this->config['default_row'] ?? '');
        }

        return $value;
    }

    /**
     * @param array $limits
     *
     * @return bool
     */
    protected function hasLimits(array $limits): bool
    {
        foreach ($limits as $limit) {
            if ('' !== trim((string)$limit)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the column of the record: the value of the column field on the related record, or the default column.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string
     * @throws Exception
     */
    protected function getColumnValue(Vtiger_Record_Model $recordModel): string
    {
        [$referenceField, $fieldName] = array_pad(explode('.', (string)($this->config['column_field'] ?? ''), 2), 2, '');

        if (!$referenceField || !$fieldName) {
            return '';
        }

        $relatedId = (int)$recordModel->get($referenceField);

        if (!isset($this->columnValues[$relatedId])) {
            $value = '';

            if ($relatedId && isRecordExists($relatedId)) {
                $value = trim(decode_html((string)Vtiger_Record_Model::getInstanceById($relatedId)->get($fieldName)));
            }

            $this->columnValues[$relatedId] = $value;
        }

        $value = $this->columnValues[$relatedId];

        $columns = [];

        foreach ((array)($this->config['limits'] ?? []) as $rowLimits) {
            foreach ((array)$rowLimits as $column => $limit) {
                if ('' !== trim((string)$limit)) {
                    $columns[$column] = true;
                }
            }
        }

        // A column without any limit falls back to the default column like an empty value
        return '' !== $value && isset($columns[$value]) ? $value : (string)($this->config['default_column'] ?? '');
    }

    /**
     * Returns the module of the column field (for translating its values).
     *
     * @return string
     */
    protected function getColumnModule(): string
    {
        return (string)($this->config['column_module'] ?? 'Accounts');
    }

    /**
     * Returns the limit of a cell, or null when the cell is empty (not checked).
     *
     * @param string $rowValue
     * @param string $columnValue
     *
     * @return float|null
     */
    protected function getLimit(string $rowValue, string $columnValue): ?float
    {
        $limit = trim((string)($this->config['limits'][$rowValue][$columnValue] ?? ''));

        return '' === $limit ? null : (float)str_replace(',', '.', $limit);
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
                $row['row'],
                self::formatPercent($row['discount']),
                self::formatPercent($row['limit'])
            );
        }

        return implode("\n", $lines);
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
