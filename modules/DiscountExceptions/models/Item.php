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
 * Items of a discount exception (df_discountexceptions_item): discounts of single products and services with an optional
 * validity and minimum quantity. A product may have more rows (volume discounts).
 */
class DiscountExceptions_Item_Model extends Core_DatabaseData_Model
{
    public const ITEM_MODULES = ['Products', 'Services'];

    /** Tolerance for comparing item quantities */
    public const QUANTITY_TOLERANCE = 0.0000001;

    protected string $table = 'df_discountexceptions_item';
    protected string $tableId = 'id';

    /**
     * @var array exception id => row id => typed row, loaded once per request
     */
    protected static array $rows = [];

    /**
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * @return self
     */
    public function getItemTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * @param int $exceptionId
     *
     * @return array row id => ['id' => int, 'productid' => int, 'discount' => float, 'valid_from' => Y-m-d|null, 'valid_to' => Y-m-d|null, 'min_quantity' => float|null]
     */
    public function getRows(int $exceptionId): array
    {
        if (isset(self::$rows[$exceptionId])) {
            return self::$rows[$exceptionId];
        }

        $rows = [];
        $db = $this->getDB();
        $result = $db->pquery('SELECT id, productid, discount, valid_from, valid_to, min_quantity FROM df_discountexceptions_item WHERE exceptionid = ? ORDER BY id', [$exceptionId]);

        while ($row = $db->fetchByAssoc($result)) {
            $rows[(int)$row['id']] = [
                'id'           => (int)$row['id'],
                'productid'    => (int)$row['productid'],
                'discount'     => (float)$row['discount'],
                'valid_from'   => $row['valid_from'] ?: null,
                'valid_to'     => $row['valid_to'] ?: null,
                'min_quantity' => null === $row['min_quantity'] || '' === $row['min_quantity'] ? null : (float)$row['min_quantity'],
            ];
        }

        self::$rows[$exceptionId] = $rows;

        return $rows;
    }

    /**
     * @param array  $row  see getRows()
     * @param string $date Y-m-d
     *
     * @return bool the date is within the validity of the row (inclusive, open ends allowed)
     */
    public static function isValidOn(array $row, string $date): bool
    {
        return (null === $row['valid_from'] || $row['valid_from'] <= $date)
            && (null === $row['valid_to'] || $date <= $row['valid_to']);
    }

    /**
     * Row of an exception for an item: valid on the date, with a minimum quantity the item reaches. The highest discount
     * wins, on a tie the older row.
     *
     * @param int    $exceptionId
     * @param int    $productId
     * @param float  $quantity
     * @param string $date        Y-m-d
     *
     * @return array|null see getRows()
     */
    public function getItemRow(int $exceptionId, int $productId, float $quantity, string $date): ?array
    {
        $best = null;

        foreach ($this->getRows($exceptionId) as $row) {
            if ($row['productid'] !== $productId || !self::isValidOn($row, $date) || $quantity + self::QUANTITY_TOLERANCE < (float)$row['min_quantity']) {
                continue;
            }

            if (null === $best || $row['discount'] > $best['discount']) {
                $best = $row;
            }
        }

        return $best;
    }

    /**
     * @param array $row see getRows()
     *
     * @return string name of the product or service; '#<id>' of a deleted one
     */
    public static function getRowLabel(array $row): string
    {
        return InventoryItem_DiscountRecord_Model::getRecordLabel($row['productid'], InventoryItem_DiscountRecord_Model::getRecordModule($row['productid']) ?: 'Products');
    }

    /**
     * @param int $exceptionId
     *
     * @return array rows of the definition tab: ['id', 'item_module', 'productid', 'label', 'discount', 'valid_from', 'valid_to', 'min_quantity'],
     *               numbers and dates in the format of the user
     */
    public function getDisplayRows(int $exceptionId): array
    {
        $rows = [];

        foreach ($this->getRows($exceptionId) as $row) {
            $rows[] = [
                'id'           => $row['id'],
                'item_module'  => InventoryItem_DiscountRecord_Model::getRecordModule($row['productid']) ?: 'Products',
                'productid'    => $row['productid'],
                'label'        => self::getRowLabel($row),
                'discount'     => InventoryItem_DiscountInput_Helper::formatPercent($row['discount']),
                'valid_from'   => null === $row['valid_from'] ? '' : DateTimeField::convertToUserFormat($row['valid_from']),
                'valid_to'     => null === $row['valid_to'] ? '' : DateTimeField::convertToUserFormat($row['valid_to']),
                'min_quantity' => InventoryItem_DiscountInput_Helper::formatQuantity($row['min_quantity']),
            ];
        }

        return $rows;
    }

    /**
     * Validates all posted rows, then deletes, updates and inserts them. Rows which are neither posted nor deleted stay
     * unchanged and an updated row keeps its id (the items store it as their source).
     *
     * @param int   $exceptionId
     * @param array $rows       list of ['id', 'productid', 'discount', 'valid_from', 'valid_to', 'min_quantity'] in the format of the user
     * @param array $deletedIds ids of the removed rows
     *
     * @return void
     * @throws Exception with a translated message on invalid data; nothing is saved then
     */
    public function saveRows(int $exceptionId, array $rows, array $deletedIds): void
    {
        $storedRows = $this->getRows($exceptionId);
        $values = [];

        foreach (array_values($rows) as $row) {
            $row = is_array($row) ? $row : [];
            $rowId = (int)($row['id'] ?? 0);

            if ($rowId && !isset($storedRows[$rowId])) {
                throw new Exception(vtranslate('LBL_ITEM_NOT_FOUND', 'DiscountExceptions'));
            }

            $values[] = [$rowId, self::getValidatedRow($row, $storedRows[$rowId]['productid'] ?? 0)];
        }

        foreach ($deletedIds as $deletedId) {
            $this->getItemTable()->deleteData(['id' => (int)$deletedId, 'exceptionid' => $exceptionId]);
        }

        foreach ($values as [$rowId, $row]) {
            if ($rowId) {
                $this->getItemTable()->updateData($row, ['id' => $rowId]);
            } else {
                $this->getItemTable()->insertData(['exceptionid' => $exceptionId] + $row);
            }
        }

        unset(self::$rows[$exceptionId]);
    }

    /**
     * @param array $row             posted row
     * @param int   $storedProductId product of the stored row, 0 for a new row
     *
     * @return array column => database value
     * @throws Exception with a translated message
     */
    protected static function getValidatedRow(array $row, int $storedProductId): array
    {
        $productId = (int)($row['productid'] ?? 0);

        // A stored row stays editable after its product was deactivated
        if ($productId <= 0 || ($productId !== $storedProductId && !self::isSelectableItem($productId))) {
            throw new Exception(vtranslate('LBL_ITEM_REQUIRED', 'DiscountExceptions'));
        }

        $discount = InventoryItem_DiscountInput_Helper::getPercent($row['discount'] ?? '');

        if (null === $discount) {
            throw new Exception(vtranslate('LBL_INVALID_DISCOUNT', 'DiscountExceptions'));
        }

        $validFrom = self::getValidatedDate($row['valid_from'] ?? '');
        $validTo = self::getValidatedDate($row['valid_to'] ?? '');

        if (null !== $validFrom && null !== $validTo && $validFrom > $validTo) {
            throw new Exception(vtranslate('LBL_INVALID_PERIOD', 'DiscountExceptions'));
        }

        return [
            'productid'    => $productId,
            'discount'     => $discount,
            'valid_from'   => $validFrom,
            'valid_to'     => $validTo,
            'min_quantity' => self::getValidatedQuantity($row['min_quantity'] ?? ''),
        ];
    }

    /**
     * @param int $productId
     *
     * @return bool an active product or service the current user can see
     */
    protected static function isSelectableItem(int $productId): bool
    {
        $itemModule = InventoryItem_DiscountRecord_Model::getRecordModule($productId);

        return in_array($itemModule, self::ITEM_MODULES, true)
            && InventoryItem_DiscountRecord_Model::isActiveItem($productId, $itemModule)
            && Users_Privileges_Model::isPermitted($itemModule, 'DetailView', $productId);
    }

    /**
     * @param mixed $value date in the format of the user
     *
     * @return string|null Y-m-d; null when empty
     * @throws Exception on an invalid date
     */
    protected static function getValidatedDate(mixed $value): ?string
    {
        $date = Core_DateOnly_Helper::convertToDBFormat(InventoryItem_DiscountRecord_Model::getTrimmedString($value));

        if (null === $date) {
            throw new Exception(vtranslate('LBL_INVALID_DATE', 'DiscountExceptions'));
        }

        return '' === $date ? null : $date;
    }

    /**
     * @param mixed $value quantity in the format of the user
     *
     * @return float|null null when empty
     * @throws Exception when it is not a number of at least 0
     */
    protected static function getValidatedQuantity(mixed $value): ?float
    {
        if (InventoryItem_DiscountInput_Helper::isEmpty($value)) {
            return null;
        }

        $quantity = InventoryItem_DiscountInput_Helper::getNumber($value);

        if (null === $quantity || $quantity < 0) {
            throw new Exception(vtranslate('LBL_INVALID_QUANTITY', 'DiscountExceptions'));
        }

        return round($quantity, InventoryItem_DiscountInput_Helper::QUANTITY_DECIMALS);
    }

    /**
     * Copies the items of an exception to a new exception without items (duplicated record).
     *
     * @param int $sourceId
     * @param int $exceptionId
     *
     * @return void
     * @throws Exception
     */
    public function copyRows(int $sourceId, int $exceptionId): void
    {
        foreach ($this->getRows($sourceId) as $row) {
            unset($row['id']);
            $this->getItemTable()->insertData(['exceptionid' => $exceptionId] + $row);
        }

        unset(self::$rows[$exceptionId]);
    }
}
