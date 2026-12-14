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
 * Discount matrix of the automatic item discounts: storage and validation of the matrix, its rows (picklist value of
 * the product/service) and columns (discount group of the account), the cell lookup and the labels of its keys.
 */
class InventoryItem_DiscountMatrix_Model
{
    public const SECTION_PRODUCTS = 'Products';
    public const SECTION_SERVICES = 'Services';

    /**
     * Row or column key used for a product/service/account whose field is empty or has no row/column in the matrix.
     */
    public const DEFAULT_KEY = '__default__';

    /**
     * Picklist uitypes that may define rows/columns (single value only).
     */
    protected const PICKLIST_UITYPES = [15, 16];

    public const PERCENT_DECIMALS = 2;

    protected static ?array $matrix = null;

    /**
     * Normalized matrix (see PT0040 spec "Storage"); without the setting an empty matrix with no fields.
     *
     * @return array
     */
    public static function getMatrix(): array
    {
        if (null !== self::$matrix) {
            return self::$matrix;
        }

        $value = InventoryItem_Module_Model::getSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_MATRIX);
        $matrix = '' === $value ? [] : json_decode(decode_html($value), true);
        self::$matrix = self::getMatrixWithDefaults(is_array($matrix) ? $matrix : []);

        return self::$matrix;
    }

    /**
     * Validates and normalizes the matrix and saves it. The fields must be picklist fields of Products, Services and
     * Accounts (an empty field turns its section off and drops its cells); percentages are numbers 0–100 rounded to
     * 2 decimals, `max` (optional, null = no limit) must not be lower than `auto`, a missing `auto` is 0 and cells
     * with neither value are dropped.
     *
     * @param array $matrix
     *
     * @return void
     * @throws Exception on invalid input
     */
    public static function saveMatrix(array $matrix): void
    {
        $normalized = self::getMatrixWithDefaults([]);
        $fieldKeys = self::getSectionFieldKeys() + ['Accounts' => 'account_field'];

        foreach ($fieldKeys as $module => $fieldKey) {
            $fieldName = $matrix[$fieldKey] ?? '';

            if (!is_string($fieldName)) {
                throw new Exception('Automatic discounts: invalid ' . $fieldKey);
            }

            $fieldName = trim($fieldName);

            if ('' !== $fieldName && !self::isPicklistField($module, $fieldName)) {
                throw new Exception('Automatic discounts: ' . $fieldName . ' is not a picklist field of ' . $module);
            }

            $normalized[$fieldKey] = $fieldName;
        }

        $cells = $matrix['cells'] ?? [];
        $skipRows = $matrix['skip_rows'] ?? [];

        if (!is_array($cells) || !is_array($skipRows)) {
            throw new Exception('Automatic discounts: invalid cells or skip_rows');
        }

        foreach (array_merge(array_keys($cells), array_keys($skipRows)) as $section) {
            if (!isset($fieldKeys[$section]) || 'Accounts' === $section) {
                throw new Exception('Automatic discounts: unknown section ' . $section);
            }
        }

        foreach (self::getSectionFieldKeys() as $section => $fieldKey) {
            if ('' === $normalized[$fieldKey]) {
                continue;
            }

            $normalized['cells'][$section] = self::getNormalizedRows($cells[$section] ?? []);
            $normalized['skip_rows'][$section] = self::getNormalizedSkipRows($skipRows[$section] ?? []);
        }

        InventoryItem_Module_Model::saveSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_MATRIX, json_encode($normalized, JSON_UNESCAPED_UNICODE));
        self::$matrix = null;
    }

    /**
     * @param int    $productId
     * @param string $section Products or Services
     *
     * @return string matrix row of the product: its field value when it has a row or a skip entry, otherwise DEFAULT_KEY;
     *                '' when the section has no field
     */
    public static function getMatrixRowKey(int $productId, string $section): string
    {
        $matrix = self::getMatrix();
        $fieldName = $matrix[self::getSectionFieldKeys()[$section]];

        if ('' === $fieldName) {
            return '';
        }

        $rowValue = InventoryItem_DiscountRecord_Model::getRecordFieldValue($productId, $section, $fieldName);
        $isRow = isset($matrix['cells'][$section][$rowValue]) || in_array($rowValue, $matrix['skip_rows'][$section], true);

        return self::isMatrixKey($rowValue) && $isRow ? $rowValue : self::DEFAULT_KEY;
    }

    /**
     * @param string $section
     * @param string $rowKey getMatrixRowKey()
     *
     * @return bool the row is excluded from the automatic discounts (Do not apply)
     */
    public static function isMatrixRowSkipped(string $section, string $rowKey): bool
    {
        return '' !== $rowKey && in_array($rowKey, self::getMatrix()['skip_rows'][$section], true);
    }

    /**
     * Cell of the matrix for a row and a column in the lookup order of the decision: row × column, row × default,
     * default × column, default × default.
     *
     * @param string $section   Products or Services
     * @param string $rowKey    row key (a field value or DEFAULT_KEY)
     * @param string $columnKey column key (a field value or DEFAULT_KEY)
     *
     * @return array|null ['row' => found row key, 'column' => found column key, 'auto' => float, 'max' => float|null];
     *                    null when no cell matches
     */
    public static function getMatrixCell(string $section, string $rowKey, string $columnKey): ?array
    {
        $rows = self::getMatrix()['cells'][$section];
        $candidates = [[$rowKey, $columnKey], [$rowKey, self::DEFAULT_KEY], [self::DEFAULT_KEY, $columnKey], [self::DEFAULT_KEY, self::DEFAULT_KEY]];

        foreach ($candidates as [$candidateRow, $candidateColumn]) {
            if (isset($rows[$candidateRow][$candidateColumn])) {
                $cell = $rows[$candidateRow][$candidateColumn];

                return [
                    'row'    => $candidateRow,
                    'column' => $candidateColumn,
                    'auto'   => (float)$cell['auto'],
                    'max'    => isset($cell['max']) ? (float)$cell['max'] : null,
                ];
            }
        }

        return null;
    }

    /**
     * @param int $accountId
     *
     * @return string value of the matrix account field (the discount group) of the account; '' without an account or field
     */
    public static function getAccountGroup(int $accountId): string
    {
        $fieldName = self::getMatrix()['account_field'];

        if ($accountId <= 0 || '' === $fieldName || 'Accounts' !== InventoryItem_DiscountRecord_Model::getRecordModule($accountId)) {
            return '';
        }

        return InventoryItem_DiscountRecord_Model::getRecordFieldValue($accountId, 'Accounts', $fieldName);
    }

    /**
     * @return bool
     */
    public static function isMatrixEmpty(): bool
    {
        $matrix = self::getMatrix();

        return empty($matrix['cells'][self::SECTION_PRODUCTS]) && empty($matrix['cells'][self::SECTION_SERVICES]);
    }

    /**
     * @param string $module
     * @param string $fieldName
     *
     * @return bool active single-value picklist field of the module
     */
    public static function isPicklistField(string $module, string $fieldName): bool
    {
        $field = InventoryItem_DiscountRecord_Model::getFieldStorage($module, $fieldName);

        return null !== $field && in_array($field['uitype'], self::PICKLIST_UITYPES, true);
    }

    /**
     * Fields of a module that can define rows (Products, Services) or columns (Accounts) of the matrix.
     *
     * @param string $module
     *
     * @return array field name => Vtiger_Field_Model
     */
    public static function getPicklistFields(string $module): array
    {
        $moduleModel = Vtiger_Module_Model::getInstance($module);

        if (!$moduleModel) {
            return [];
        }

        return array_filter(
            $moduleModel->getFields(),
            static fn($fieldModel, $fieldName) => in_array((int)$fieldModel->get('uitype'), self::PICKLIST_UITYPES, true) && self::isPicklistField($module, (string)$fieldName),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * @return array section => matrix key of its field
     */
    public static function getSectionFieldKeys(): array
    {
        return [self::SECTION_PRODUCTS => 'product_field', self::SECTION_SERVICES => 'service_field'];
    }

    /**
     * @param array $matrix
     *
     * @return array
     */
    protected static function getMatrixWithDefaults(array $matrix): array
    {
        $normalized = [
            'product_field' => (string)($matrix['product_field'] ?? ''),
            'service_field' => (string)($matrix['service_field'] ?? ''),
            'account_field' => (string)($matrix['account_field'] ?? ''),
            'cells'         => [],
            'skip_rows'     => [],
        ];

        foreach (array_keys(self::getSectionFieldKeys()) as $section) {
            $normalized['cells'][$section] = is_array($matrix['cells'][$section] ?? null) ? $matrix['cells'][$section] : [];
            $normalized['skip_rows'][$section] = is_array($matrix['skip_rows'][$section] ?? null) ? array_map('strval', array_values($matrix['skip_rows'][$section])) : [];
        }

        return $normalized;
    }

    /**
     * @param mixed $rows row value => column value => ['auto' => number, 'max' => number]
     *
     * @return array
     * @throws Exception
     */
    protected static function getNormalizedRows(mixed $rows): array
    {
        if (!is_array($rows)) {
            throw new Exception('Automatic discounts: invalid rows');
        }

        $normalized = [];

        foreach ($rows as $rowKey => $columns) {
            $rowKey = self::getNormalizedKey($rowKey);

            if (!is_array($columns)) {
                throw new Exception('Automatic discounts: invalid row ' . $rowKey);
            }

            foreach ($columns as $columnKey => $cell) {
                $columnKey = self::getNormalizedKey($columnKey);

                if (!is_array($cell)) {
                    throw new Exception('Automatic discounts: invalid cell ' . $rowKey . ' × ' . $columnKey);
                }

                $auto = self::getNormalizedPercent($cell['auto'] ?? null);
                $max = self::getNormalizedPercent($cell['max'] ?? null);

                if (null === $auto && null === $max) {
                    continue;
                }

                $auto ??= 0.0;

                if (null !== $max && $max < $auto) {
                    throw new Exception('Automatic discounts: maximum is lower than the automatic discount in ' . $rowKey . ' × ' . $columnKey);
                }

                $normalized[$rowKey][$columnKey] = ['auto' => $auto, 'max' => $max];
            }
        }

        return $normalized;
    }

    /**
     * @param mixed $skipRows list of row values
     *
     * @return array
     * @throws Exception
     */
    protected static function getNormalizedSkipRows(mixed $skipRows): array
    {
        if (!is_array($skipRows)) {
            throw new Exception('Automatic discounts: invalid skip_rows');
        }

        $normalized = [];

        foreach ($skipRows as $rowKey) {
            $rowKey = self::getNormalizedKey($rowKey);
            $normalized[$rowKey] = $rowKey;
        }

        return array_values($normalized);
    }

    /**
     * @param mixed $key picklist value or DEFAULT_KEY; HTML entities are decoded like the stored field values
     *
     * @return string
     * @throws Exception
     */
    protected static function getNormalizedKey(mixed $key): string
    {
        $key = is_scalar($key) ? trim(decode_html((string)$key)) : '';

        if ('' === $key) {
            throw new Exception('Automatic discounts: empty row or column value');
        }

        return $key;
    }

    /**
     * @param mixed $value number or numeric string (decimal comma accepted); empty = not set
     *
     * @return float|null
     * @throws Exception when not a number between 0 and 100
     */
    protected static function getNormalizedPercent(mixed $value): ?float
    {
        if (null === $value || (is_string($value) && '' === trim($value))) {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (is_bool($value) || !is_numeric($value)) {
            throw new Exception('Automatic discounts: ' . var_export($value, true) . ' is not a number');
        }

        $percent = round((float)$value, self::PERCENT_DECIMALS);

        if ($percent < 0 || $percent > 100) {
            throw new Exception('Automatic discounts: ' . $percent . ' is not between 0 and 100');
        }

        return $percent;
    }

    /**
     * @param string $value
     *
     * @return bool a field value that can be a row/column of the matrix
     */
    public static function isMatrixKey(string $value): bool
    {
        return '' !== $value && self::DEFAULT_KEY !== $value;
    }

    /**
     * @param string $key
     * @param string $module
     *
     * @return string
     */
    public static function getKeyLabel(string $key, string $module): string
    {
        return self::DEFAULT_KEY === $key ? vtranslate('LBL_DEFAULT', 'Core') : vtranslate($key, $module);
    }
}
