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
 * Definition of a discount (df_discounts_definition): one row per product or service category and one row for all other
 * items, each with the automatic percentage and the maximum percentage of the approvals.
 */
class Discounts_Definition_Model extends Core_DatabaseData_Model
{
    /** Category of the row for the items without a row of their own category; its item_module is '' */
    public const OTHER_CATEGORY = '__default__';

    /** Item modules and their category picklist */
    public const CATEGORY_FIELDS = ['Products' => 'productcategory', 'Services' => 'servicecategory'];

    protected string $table = 'df_discounts_definition';
    protected string $tableId = 'id';

    /**
     * @var array discount id => getRowKey() => typed row, loaded once per request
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
    public function getDefinitionTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * @param string $itemModule Products, Services or '' for the other items
     * @param string $category
     *
     * @return string
     */
    protected static function getRowKey(string $itemModule, string $category): string
    {
        return $itemModule . '|' . $category;
    }

    /**
     * @param int $discountId
     *
     * @return array getRowKey() => ['id' => int, 'item_module' => string, 'category' => string, 'discount' => float, 'max_discount' => float|null]
     */
    public function getRows(int $discountId): array
    {
        if (isset(self::$rows[$discountId])) {
            return self::$rows[$discountId];
        }

        $rows = [];
        $db = $this->getDB();
        $result = $db->pquery('SELECT id, item_module, category, discount, max_discount FROM df_discounts_definition WHERE discountid = ? ORDER BY id', [$discountId]);

        while ($row = $db->fetchByAssoc($result)) {
            $itemModule = (string)$row['item_module'];
            $category = decode_html((string)$row['category']);
            $rows[self::getRowKey($itemModule, $category)] = [
                'id'           => (int)$row['id'],
                'item_module'  => $itemModule,
                'category'     => $category,
                'discount'     => (float)$row['discount'],
                'max_discount' => null === $row['max_discount'] || '' === $row['max_discount'] ? null : (float)$row['max_discount'],
            ];
        }

        self::$rows[$discountId] = $rows;

        return $rows;
    }

    /**
     * Row of a discount for an item: the row of its category, otherwise the row of the other items.
     *
     * @param int    $discountId
     * @param string $itemModule Products or Services
     * @param string $category   category of the item, '' without one
     *
     * @return array|null see getRows(); null when the discount has neither of the rows
     */
    public function getItemRow(int $discountId, string $itemModule, string $category): ?array
    {
        $rows = $this->getRows($discountId);

        return $rows[self::getRowKey($itemModule, $category)] ?? $rows[self::getRowKey('', self::OTHER_CATEGORY)] ?? null;
    }

    /**
     * @param int $discountId
     * @param int $rowId
     *
     * @return array|null see getRows()
     */
    public function getRowById(int $discountId, int $rowId): ?array
    {
        foreach ($this->getRows($discountId) as $row) {
            if ($row['id'] === $rowId) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array $row see getRows()
     *
     * @return string translated category, or the label of the other items
     */
    public static function getRowLabel(array $row): string
    {
        return self::OTHER_CATEGORY === $row['category'] ? vtranslate('LBL_OTHER_ITEMS', 'Discounts') : vtranslate($row['category'], $row['item_module']);
    }

    /**
     * Rows of the definition tab: every value of the category picklists and the other items, with the stored percentages
     * in the format of the user.
     *
     * @param int $discountId
     *
     * @return array list of ['label' => string, 'rows' => list of ['item_module', 'category', 'label', 'discount', 'max_discount']]
     */
    public function getSections(int $discountId): array
    {
        $sections = [];

        foreach (self::CATEGORY_FIELDS as $itemModule => $fieldName) {
            $rows = [];

            foreach (Vtiger_Util_Helper::getPickListValues($fieldName) as $category) {
                $rows[] = $this->getDisplayRow($discountId, $itemModule, (string)$category);
            }

            $sections[] = ['label' => vtranslate($itemModule, $itemModule), 'rows' => $rows];
        }

        $sections[] = ['label' => vtranslate('LBL_OTHER_ITEMS', 'Discounts'), 'rows' => [$this->getDisplayRow($discountId, '', self::OTHER_CATEGORY)]];

        return $sections;
    }

    /**
     * @param int    $discountId
     * @param string $itemModule
     * @param string $category
     *
     * @return array see getSections()
     */
    protected function getDisplayRow(int $discountId, string $itemModule, string $category): array
    {
        $row = $this->getRows($discountId)[self::getRowKey($itemModule, $category)] ?? null;

        return [
            'item_module'  => $itemModule,
            'category'     => $category,
            'label'        => self::getRowLabel(['item_module' => $itemModule, 'category' => $category]),
            'discount'     => InventoryItem_DiscountInput_Helper::formatPercent($row['discount'] ?? null),
            'max_discount' => InventoryItem_DiscountInput_Helper::formatPercent($row['max_discount'] ?? null),
        ];
    }

    /**
     * Validates all posted rows and saves them. A row without percentages is deleted, so its items use the row of the other
     * items. Rows which are not posted stay unchanged and an updated row keeps its id (the items store it as their source).
     *
     * @param int   $discountId
     * @param array $rows list of ['item_module', 'category', 'discount', 'max_discount'], percentages in the format of the user
     *
     * @return void
     * @throws Exception with a translated message on invalid data; nothing is saved then
     */
    public function saveRows(int $discountId, array $rows): void
    {
        $values = array_map([$this, 'getValidatedRow'], array_values($rows));
        $storedRows = $this->getRows($discountId);

        foreach ($values as $row) {
            $storedRow = $storedRows[self::getRowKey($row['item_module'], $row['category'])] ?? null;

            if (null === $row['discount'] && null === $row['max_discount']) {
                if (null !== $storedRow) {
                    $this->getDefinitionTable()->deleteData(['id' => $storedRow['id'], 'discountid' => $discountId]);
                }

                continue;
            }

            $percentages = ['discount' => (float)$row['discount'], 'max_discount' => $row['max_discount']];

            if (null === $storedRow) {
                $this->insertRow($discountId, $row['item_module'], $row['category'], $percentages);
            } else {
                $this->getDefinitionTable()->updateData($percentages, ['id' => $storedRow['id']]);
            }
        }

        unset(self::$rows[$discountId]);
    }

    /**
     * @param int    $discountId
     * @param string $itemModule
     * @param string $category
     * @param array  $percentages ['discount' => float, 'max_discount' => float|null]
     *
     * @return void
     * @throws Exception
     */
    protected function insertRow(int $discountId, string $itemModule, string $category, array $percentages): void
    {
        $this->getDefinitionTable()->insertData(['discountid' => $discountId, 'item_module' => $itemModule, 'category' => $category] + $percentages);
    }

    /**
     * @param mixed $row posted row
     *
     * @return array ['item_module' => string, 'category' => string, 'discount' => float|null, 'max_discount' => float|null]
     * @throws Exception with a translated message
     */
    protected function getValidatedRow(mixed $row): array
    {
        $row = is_array($row) ? $row : [];
        $itemModule = InventoryItem_DiscountRecord_Model::getTrimmedString($row['item_module'] ?? '');
        $category = decode_html((string)($row['category'] ?? ''));

        if (!self::isCategory($itemModule, $category)) {
            throw new Exception(vtranslate('LBL_INVALID_CATEGORY', 'Discounts'));
        }

        $discount = self::getValidatedPercent($row['discount'] ?? '');
        $maxDiscount = self::getValidatedPercent($row['max_discount'] ?? '');

        if (null !== $maxDiscount && $maxDiscount < (float)$discount) {
            throw new Exception(vtranslate('LBL_MAXIMUM_LOWER', 'Discounts'));
        }

        return ['item_module' => $itemModule, 'category' => $category, 'discount' => $discount, 'max_discount' => $maxDiscount];
    }

    /**
     * @param string $itemModule
     * @param string $category
     *
     * @return bool the row of the other items or a value of the category picklist of the module
     */
    protected static function isCategory(string $itemModule, string $category): bool
    {
        if ('' === $itemModule) {
            return self::OTHER_CATEGORY === $category;
        }

        return isset(self::CATEGORY_FIELDS[$itemModule])
            && in_array($category, array_map('strval', Vtiger_Util_Helper::getPickListValues(self::CATEGORY_FIELDS[$itemModule])), true);
    }

    /**
     * @param mixed $value percentage in the format of the user
     *
     * @return float|null null when empty
     * @throws Exception when it is not a number from 0 to 100
     */
    protected static function getValidatedPercent(mixed $value): ?float
    {
        if (InventoryItem_DiscountInput_Helper::isEmpty($value)) {
            return null;
        }

        $percent = InventoryItem_DiscountInput_Helper::getPercent($value);

        if (null === $percent) {
            throw new Exception(vtranslate('LBL_INVALID_PERCENT', 'Discounts'));
        }

        return $percent;
    }

    /**
     * Copies the definition of a discount to a new discount without a definition (duplicated record).
     *
     * @param int $sourceId
     * @param int $discountId
     *
     * @return void
     * @throws Exception
     */
    public function copyRows(int $sourceId, int $discountId): void
    {
        foreach ($this->getRows($sourceId) as $row) {
            $this->insertRow($discountId, $row['item_module'], $row['category'], ['discount' => $row['discount'], 'max_discount' => $row['max_discount']]);
        }

        unset(self::$rows[$discountId]);
    }

    /**
     * Follows a renamed value of a category picklist. A leftover row of the new name would break the unique key, so it is
     * removed first; a change of letter case only is the same key for the database and removes nothing.
     *
     * @param string $itemModule
     * @param string $oldCategory
     * @param string $newCategory
     *
     * @return void
     */
    public function updateCategory(string $itemModule, string $oldCategory, string $newCategory): void
    {
        $db = $this->getDB();
        $db->pquery(
            'DELETE renamed FROM df_discounts_definition renamed
                INNER JOIN df_discounts_definition original ON original.discountid = renamed.discountid AND original.item_module = renamed.item_module AND original.id <> renamed.id
                WHERE renamed.item_module = ? AND renamed.category = ? AND original.category = ?',
            [$itemModule, $newCategory, $oldCategory]
        );
        $db->pquery('UPDATE df_discounts_definition SET category = ? WHERE item_module = ? AND category = ?', [$newCategory, $itemModule, $oldCategory]);
        self::$rows = [];
    }

    /**
     * Removes the rows of deleted values of a category picklist.
     *
     * @param string $itemModule
     * @param array  $categories
     *
     * @return void
     * @throws Exception
     */
    public function deleteCategories(string $itemModule, array $categories): void
    {
        foreach ($categories as $category) {
            $this->getDefinitionTable()->deleteData(['item_module' => $itemModule, 'category' => $category]);
        }

        self::$rows = [];
    }
}
