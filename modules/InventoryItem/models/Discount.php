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
 * Automatic item discounts: the discount matrix (settings), the parent modules where it applies and the resolver that
 * proposes a percentage for an item from a picklist value of its product/service (row) and of the document's account (column).
 */
class InventoryItem_Discount_Model
{
    public const SECTION_PRODUCTS = 'Products';
    public const SECTION_SERVICES = 'Services';

    /**
     * Row or column key used for a product/service/account whose field is empty or has no row/column in the matrix.
     */
    public const DEFAULT_KEY = '__default__';

    public const DEFAULT_MODULES = ['Quotes', 'SalesOrder', 'Invoice'];

    /**
     * Field of the parent document that references its account.
     */
    public const PARENT_ACCOUNT_FIELD = 'account_id';

    /**
     * Hidden input of the edit view of a saved document: the user confirmed the recalculation of the automatic discounts
     * (after an account change or with the Recalculate button), it is done when the document is saved.
     */
    public const REQUEST_RECALCULATE = 'recalculate_auto_discounts';

    /**
     * Status field of each document module; a document in a locked state of its module is not recalculated.
     * A module without an entry has no locked states.
     */
    public const STATUS_FIELDS = [
        'Quotes'        => 'quotestage',
        'SalesOrder'    => 'sostatus',
        'Invoice'       => 'invoicestatus',
        'PurchaseOrder' => 'postatus',
    ];

    /**
     * Prefixes of the source of a decision (`auto_discount_source`).
     */
    public const SOURCE_MATRIX = 'matrix:';
    public const SOURCE_EXCEPTION = 'exception:';

    /**
     * Scopes ("for whom") and targets ("on what") of the exceptions, in their priority order: an exception for the account
     * beats one for its group, which beats one for all customers; inside a scope an item beats a category, which beats all items.
     */
    public const EXCEPTION_SCOPES = ['account', 'group', 'all'];
    public const EXCEPTION_TARGETS = ['item', 'category', 'all'];

    /**
     * States of an exception for the settings list (getExceptionState()).
     */
    public const EXCEPTION_STATES = ['active', 'scheduled', 'expired', 'inactive'];

    /**
     * Date field of a document module that is the date of the document; other modules use the creation date.
     */
    public const DATE_FIELDS = ['Invoice' => 'invoicedate'];

    /**
     * Request parameter with the date of the document being edited (Y-m-d or the user's date format); like a posted
     * date field, it is used only for a module of DATE_FIELDS.
     */
    public const REQUEST_DOCUMENT_DATE = 'document_date';

    /**
     * Picklist uitypes that may define rows/columns (single value only).
     */
    protected const PICKLIST_UITYPES = [15, 16];

    protected const PERCENT_DECIMALS = 2;

    /**
     * Tolerance for comparing a stored discount with the stored automatic discount (decimal(25,4) values).
     */
    protected const DISCOUNT_TOLERANCE = 0.00005;

    protected const QUANTITY_DECIMALS = 3;

    /**
     * Tolerance for comparing an item quantity with the minimum quantity of an exception.
     */
    protected const QUANTITY_TOLERANCE = 0.0000001;

    protected const NOTE_LENGTH = 255;

    protected static ?array $enabledModules = null;
    protected static ?array $matrix = null;
    protected static ?array $lockedStates = null;

    /**
     * @var array|null id => exception (InventoryItem_DiscountException_Model typed row), loaded once per request
     */
    protected static ?array $exceptions = null;

    /**
     * @var array module => field name => ['table' => string, 'column' => string, 'index' => string] or null (not a usable field)
     */
    protected static array $fields = [];

    /**
     * @var array record id => module name ('' for a missing or deleted record)
     */
    protected static array $recordModules = [];

    /**
     * @var array "record id:field name" => decoded value
     */
    protected static array $fieldValues = [];

    /**
     * @var array document id => true when its items were recalculated by the save of the edit view in this request
     */
    protected static array $recalculatedOnSave = [];

    /**
     * @var bool automatic discounts are switched off for the rest of the request (import keeps the items as imported)
     */
    protected static bool $suspended = false;

    /**
     * Switches automatic discounts off (or on again) for the current request. Import_Data_Action uses it so that imported
     * items keep their discounts exactly as in the file: no automatic discount for new lines, no volume recalculation.
     *
     * @param bool $suspended
     *
     * @return void
     */
    public static function setSuspended(bool $suspended): void
    {
        self::$suspended = $suspended;
    }

    /**
     * @return bool
     */
    public static function isSuspended(): bool
    {
        return self::$suspended;
    }

    /**
     * @param string $parentModule
     *
     * @return bool
     */
    public static function isEnabledForModule(string $parentModule): bool
    {
        return in_array($parentModule, self::getEnabledModules(), true);
    }

    /**
     * Parent modules where the matrix is applied; without the setting Quotes, SalesOrder and Invoice.
     * The settings are read through PearDatabase, which HTML-encodes values ($doconvert), hence decode_html() before json_decode().
     *
     * @return array
     */
    public static function getEnabledModules(): array
    {
        if (null !== self::$enabledModules) {
            return self::$enabledModules;
        }

        $value = InventoryItem_Module_Model::getSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_MODULES);
        $modules = '' === $value ? self::DEFAULT_MODULES : json_decode(decode_html($value), true);
        self::$enabledModules = is_array($modules) ? array_values(array_filter($modules, 'is_string')) : [];

        return self::$enabledModules;
    }

    /**
     * @param array $modules names of inventory modules (df_inventoryitem_modules); an empty list disables the feature everywhere
     *
     * @return void
     * @throws Exception when a module is not an inventory module
     */
    public static function saveEnabledModules(array $modules): void
    {
        $inventoryModules = InventoryItem_Utils_Helper::getInventoryItemModules();
        $enabledModules = [];

        foreach ($modules as $module) {
            if (!is_string($module) || !in_array($module, $inventoryModules, true)) {
                throw new Exception('Automatic discounts: ' . (is_scalar($module) ? $module : gettype($module)) . ' is not an inventory module');
            }

            $enabledModules[$module] = $module;
        }

        InventoryItem_Module_Model::saveSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_MODULES, json_encode(array_values($enabledModules)));
        self::$enabledModules = null;
    }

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
     * @param string $module document module
     *
     * @return string status field of the module (STATUS_FIELDS) when it is an active picklist field; '' otherwise
     */
    public static function getStatusField(string $module): string
    {
        $fieldName = self::STATUS_FIELDS[$module] ?? '';

        return '' !== $fieldName && self::isPicklistField($module, $fieldName) ? $fieldName : '';
    }

    /**
     * @param string $module document module
     *
     * @return array status value => translated label, all values of the status picklist; [] without a status field
     */
    public static function getStatusValues(string $module): array
    {
        $fieldName = self::getStatusField($module);
        $values = [];

        if ('' === $fieldName) {
            return $values;
        }

        foreach (Vtiger_Util_Helper::getPickListValues($fieldName) as $value) {
            $values[(string)$value] = vtranslate($value, $module);
        }

        return $values;
    }

    /**
     * Status values in which the items of a document are not recalculated; without the setting none.
     *
     * @return array module => list of status values
     */
    public static function getLockedStates(): array
    {
        if (null !== self::$lockedStates) {
            return self::$lockedStates;
        }

        $value = InventoryItem_Module_Model::getSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_LOCKED_STATES);
        $lockedStates = '' === $value ? [] : json_decode(decode_html($value), true);
        self::$lockedStates = [];

        foreach (is_array($lockedStates) ? $lockedStates : [] as $module => $states) {
            if (is_string($module) && is_array($states)) {
                self::$lockedStates[$module] = array_values(array_map('strval', array_filter($states, 'is_scalar')));
            }
        }

        return self::$lockedStates;
    }

    /**
     * @param array $lockedStates module => list of status values
     *
     * @return array the same without duplicates and modules without values
     * @throws Exception when a module is not an inventory module with a status field or a value is not a value of its status picklist
     */
    public static function getNormalizedLockedStates(array $lockedStates): array
    {
        $inventoryModules = InventoryItem_Utils_Helper::getInventoryItemModules();
        $normalized = [];

        foreach ($lockedStates as $module => $states) {
            if (!is_string($module) || !in_array($module, $inventoryModules, true) || '' === self::getStatusField($module)) {
                throw new Exception('Automatic discounts: ' . $module . ' has no status field');
            }

            if (!is_array($states)) {
                throw new Exception('Automatic discounts: invalid locked states of ' . $module);
            }

            $statusValues = self::getStatusValues($module);

            foreach ($states as $state) {
                $state = is_scalar($state) ? decode_html((string)$state) : '';

                if (!isset($statusValues[$state])) {
                    throw new Exception('Automatic discounts: ' . $state . ' is not a status of ' . $module);
                }

                $normalized[$module][$state] = $state;
            }
        }

        return array_map('array_values', $normalized);
    }

    /**
     * @param array $lockedStates module => list of status values (validated by getNormalizedLockedStates())
     *
     * @return void
     * @throws Exception on invalid input
     */
    public static function saveLockedStates(array $lockedStates): void
    {
        $normalized = self::getNormalizedLockedStates($lockedStates);

        InventoryItem_Module_Model::saveSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_LOCKED_STATES, json_encode((object)$normalized, JSON_UNESCAPED_UNICODE));
        self::$lockedStates = null;
    }

    /**
     * @param string $module document module
     * @param string $status value of its status field
     *
     * @return bool documents of the module in this status are not recalculated
     */
    public static function isLockedStatus(string $module, string $status): bool
    {
        return '' !== $status && in_array($status, self::getLockedStates()[$module] ?? [], true);
    }

    /**
     * @param int $parentId document
     *
     * @return bool the stored status of the document is a locked state
     */
    public static function isParentLocked(int $parentId): bool
    {
        $module = $parentId > 0 ? self::getRecordModule($parentId) : '';
        $fieldName = self::getStatusField($module);

        return '' !== $fieldName && self::isLockedStatus($module, self::getRecordFieldValue($parentId, $module, $fieldName));
    }

    /**
     * Locked state of the document being edited: the posted `status` when the request carries it (status selected in the
     * edit view, preview only), otherwise the stored status.
     *
     * @param Vtiger_Request $request
     * @param int            $parentId
     *
     * @return bool
     */
    public static function isParentLockedForRequest(Vtiger_Request $request, int $parentId): bool
    {
        if (!$request->has('status')) {
            return self::isParentLocked($parentId);
        }

        return self::isLockedStatus(self::getRecordModule($parentId), trim(decode_html((string)$request->get('status'))));
    }

    /**
     * @param int $parentId document
     *
     * @return void
     * @throws Exception when the stored status of the document is a locked state
     */
    public static function requireUnlockedParent(int $parentId): void
    {
        if (self::isParentLocked($parentId)) {
            throw new Exception(vtranslate('LBL_AUTO_DISCOUNTS_LOCKED', 'InventoryItem'));
        }
    }

    /**
     * The user may recalculate the automatic discounts of the saved document (button): the feature is enabled for its
     * module, the matrix is not empty and the user can edit the document and the items. The locked state is not checked.
     *
     * @param int $parentId
     *
     * @return bool
     */
    public static function isRecalculationPermitted(int $parentId): bool
    {
        $module = $parentId > 0 ? self::getRecordModule($parentId) : '';

        return '' !== $module
            && self::isEnabledForModule($module)
            && !self::isMatrixEmpty()
            && Users_Privileges_Model::isPermitted('InventoryItem', 'EditView')
            && InventoryItem_ParentEntity_Model::isParentEditable($parentId);
    }

    /**
     * @param int $parentId
     *
     * @return bool isRecalculationPermitted() and the stored status of the document is not locked
     */
    public static function isRecalculationAvailable(int $parentId): bool
    {
        return self::isRecalculationPermitted($parentId) && !self::isParentLocked($parentId);
    }

    /**
     * Proposes the automatic discount of an item (PT0040 phase 2 spec "Resolution"):
     * 1. null when the parent module is not enabled or the product is not a Products/Services record;
     * 2. the exceptions that apply (active, valid on $date, $quantity >= min_quantity, matching the account and the item)
     *    in the priority levels account × item, account × category, account × all, group × item, group × category,
     *    group × all, all × item, all × category, all × all: the first non-empty level wins, inside it the highest
     *    discount (on a tie the older exception); an exception wins over the matrix even when it is lower;
     * 3. otherwise the matrix: row × column → row × default → default × column → default × default; when none of these
     *    cells exists the discount is 0 (source = the row and column of the item);
     * 4. otherwise null.
     * A skipped matrix row (skip_rows) blocks the matrix and exceptions on all items; exceptions on its category or on the
     * item still apply. Without an account (0 or not an Accounts record) only exceptions for all customers can apply.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['discount' => float, 'source' => 'matrix:<section>|<row>|<column>' or 'exception:<id>',
     *                    'label' => '<row> × <column>' or getExceptionLabel(), 'max' => float|null (limit: the max of the
     *                    matrix cell; for an exception the higher of the cell max and the exception discount, null when
     *                    the matrix gives no max)]; null when nothing applies
     */
    public static function decide(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): ?array
    {
        if (self::$suspended) {
            return null;
        }

        $candidates = self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$matrixDecision, $exception] = $candidates;

        if (null === $exception) {
            return $matrixDecision;
        }

        $matrixMax = $matrixDecision['max'] ?? null;

        return [
            'discount' => $exception['discount'],
            'source'   => self::SOURCE_EXCEPTION . $exception['id'],
            'label'    => self::getExceptionLabel($exception),
            'max'      => null === $matrixMax ? null : max($matrixMax, $exception['discount']),
        ];
    }

    /**
     * Candidates of the decision of an item (see decide()), without the suspension of the request.
     *
     * @param int    $productId
     * @param int    $accountId
     * @param string $parentModule
     * @param float  $quantity
     * @param string $date Y-m-d; '' = today
     *
     * @return array|null [matrix decision (getMatrixDecision()) or null, winning exception (getBestException()) or null];
     *                    null when the parent module is not enabled or the product is not a Products/Services record
     */
    protected static function getDecisionCandidates(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        if (!self::isEnabledForModule($parentModule) || $productId <= 0) {
            return null;
        }

        $section = self::getRecordModule($productId);

        if (!isset(self::getSectionFieldKeys()[$section])) {
            return null;
        }

        if ($accountId > 0 && 'Accounts' !== self::getRecordModule($accountId)) {
            $accountId = 0;
        }

        $rowKey = self::getMatrixRowKey($productId, $section);
        $matrixDecision = self::getMatrixDecision($section, $rowKey, $accountId);
        $exception = self::getBestException($productId, $section, max(0, $accountId), $quantity, self::getNormalizedDate($date) ?: self::getToday(), self::isMatrixRowSkipped($section, $rowKey));

        return [$matrixDecision, $exception];
    }

    /**
     * Discount limit of an item for approvals (PT0040 phase 3a): the maximum (max %) of the matrix cell of the item and
     * the account group, raised to the discount of decide() (an exception or a promotion may give more than the cell max).
     * Unlike decide() it does not depend on the suspension of the request (import), so a document saved by an import is
     * still checked.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['base' => float (the limit: max(cell max, auto)), 'auto' => float (discount of decide(), 0
     *                    without a decision), 'label' => string (source of the limit: '<row> × <column>' of the cell, or
     *                    getExceptionLabel() when the exception gives the limit)]; null when nothing is to be checked: the
     *                    module is not enabled, the item is not a product/service, or the cell has no max and no exception applies
     */
    public static function getItemLimit(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        $candidates = self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$matrixDecision, $exception] = $candidates;
        $cellMax = $matrixDecision['max'] ?? null;

        if (null === $cellMax && null === $exception) {
            return null;
        }

        $auto = (float)(null !== $exception ? $exception['discount'] : ($matrixDecision['discount'] ?? 0.0));
        $label = self::isLimitFromException($cellMax, $exception) ? self::getExceptionLabel($exception) : (string)$matrixDecision['label'];

        return ['base' => max((float)$cellMax, $auto), 'auto' => $auto, 'label' => $label];
    }

    /**
     * @param float|null $cellMax   max of the matrix cell of the item
     * @param array|null $exception winning exception of the item
     *
     * @return bool the exception gives the limit: there is no cell max or the exception discount is higher
     */
    protected static function isLimitFromException(?float $cellMax, ?array $exception): bool
    {
        return null !== $exception && (null === $cellMax || $exception['discount'] > $cellMax);
    }

    /**
     * @param int    $productId
     * @param string $section Products or Services
     *
     * @return string matrix row of the product: its field value when it has a row or a skip entry, otherwise DEFAULT_KEY;
     *                '' when the section has no field
     */
    protected static function getMatrixRowKey(int $productId, string $section): string
    {
        $matrix = self::getMatrix();
        $fieldName = $matrix[self::getSectionFieldKeys()[$section]];

        if ('' === $fieldName) {
            return '';
        }

        $rowValue = self::getRecordFieldValue($productId, $section, $fieldName);
        $isRow = isset($matrix['cells'][$section][$rowValue]) || in_array($rowValue, $matrix['skip_rows'][$section], true);

        return self::isMatrixKey($rowValue) && $isRow ? $rowValue : self::DEFAULT_KEY;
    }

    /**
     * @param string $section
     * @param string $rowKey getMatrixRowKey()
     *
     * @return bool the row is excluded from the automatic discounts (Do not apply)
     */
    protected static function isMatrixRowSkipped(string $section, string $rowKey): bool
    {
        return '' !== $rowKey && in_array($rowKey, self::getMatrix()['skip_rows'][$section], true);
    }

    /**
     * Decision of the matrix (phase 1 rules).
     *
     * @param string $section
     * @param string $rowKey    getMatrixRowKey()
     * @param int    $accountId a valid account or 0
     *
     * @return array|null ['discount', 'source', 'label', 'max']; null when the matrix is empty, the section has no field,
     *                    there is no account or the row is skipped
     */
    protected static function getMatrixDecision(string $section, string $rowKey, int $accountId): ?array
    {
        if ('' === $rowKey || $accountId <= 0 || self::isMatrixEmpty() || self::isMatrixRowSkipped($section, $rowKey)) {
            return null;
        }

        $columnValue = self::getAccountGroup($accountId);
        $columnKey = self::isMatrixKey($columnValue) ? $columnValue : self::DEFAULT_KEY;
        $cell = self::getMatrixCell($section, $rowKey, $columnKey);
        $discount = 0.0;
        $max = null;

        if (null !== $cell) {
            [$rowKey, $columnKey] = [$cell['row'], $cell['column']];
            $discount = (float)$cell['auto'];
            $max = $cell['max'];
        }

        return [
            'discount' => $discount,
            'source'   => sprintf('%s%s|%s|%s', self::SOURCE_MATRIX, $section, $rowKey, $columnKey),
            'label'    => self::getKeyLabel($rowKey, $section) . ' × ' . self::getKeyLabel($columnKey, 'Accounts'),
            'max'      => null === $max ? null : (float)$max,
        ];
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
    protected static function getMatrixCell(string $section, string $rowKey, string $columnKey): ?array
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
    protected static function getAccountGroup(int $accountId): string
    {
        $fieldName = self::getMatrix()['account_field'];

        if ($accountId <= 0 || '' === $fieldName || 'Accounts' !== self::getRecordModule($accountId)) {
            return '';
        }

        return self::getRecordFieldValue($accountId, 'Accounts', $fieldName);
    }

    /**
     * @param int    $productId
     * @param string $section    Products or Services
     * @param int    $accountId  a valid account or 0
     * @param float  $quantity
     * @param string $date       Y-m-d
     * @param bool   $rowSkipped the matrix row of the item is skipped: exceptions on all items do not apply
     *
     * @return array|null the winning exception (see decide())
     */
    protected static function getBestException(int $productId, string $section, int $accountId, float $quantity, string $date, bool $rowSkipped): ?array
    {
        $fieldName = self::getMatrix()[self::getSectionFieldKeys()[$section]];
        $category = '' === $fieldName ? '' : self::getRecordFieldValue($productId, $section, $fieldName);
        $group = self::getAccountGroup($accountId);
        $best = null;
        $bestLevel = PHP_INT_MAX;

        foreach (self::getExceptions(['active' => true, 'date' => $date]) as $exception) {
            $scopeRank = self::getExceptionScopeRank($exception, $accountId, $group);
            $targetRank = self::getExceptionTargetRank($exception, $productId, $section, $category, $rowSkipped);

            if (null === $scopeRank || null === $targetRank || !self::isExceptionQuantityMet($exception, $quantity)) {
                continue;
            }

            $level = $scopeRank * count(self::EXCEPTION_TARGETS) + $targetRank;

            if ($level < $bestLevel || ($level === $bestLevel && $exception['discount'] > $best['discount'])) {
                $best = $exception;
                $bestLevel = $level;
            }
        }

        return $best;
    }

    /**
     * @param array  $exception
     * @param int    $accountId a valid account or 0
     * @param string $group     getAccountGroup() of the account
     *
     * @return int|null index of the scope in EXCEPTION_SCOPES when the exception is for the account; null otherwise
     */
    protected static function getExceptionScopeRank(array $exception, int $accountId, string $group): ?int
    {
        $matches = match ($exception['scope']) {
            'account' => $accountId > 0 && (int)$exception['scope_value'] === $accountId,
            'group' => '' !== $group && $exception['scope_value'] === $group,
            'all' => true,
            default => false,
        };

        return $matches ? (int)array_search($exception['scope'], self::EXCEPTION_SCOPES, true) : null;
    }

    /**
     * @param array  $exception
     * @param int    $productId
     * @param string $section    Products or Services
     * @param string $category   value of the matrix row field of the item ('' without a field)
     * @param bool   $rowSkipped
     *
     * @return int|null index of the target in EXCEPTION_TARGETS when the exception is for the item; null otherwise
     */
    protected static function getExceptionTargetRank(array $exception, int $productId, string $section, string $category, bool $rowSkipped): ?int
    {
        $matches = match ($exception['target']) {
            'item' => $exception['target_module'] === $section && (int)$exception['target_value'] === $productId,
            'category' => $exception['target_module'] === $section && '' !== $category && $exception['target_value'] === $category,
            'all' => !$rowSkipped,
            default => false,
        };

        return $matches ? (int)array_search($exception['target'], self::EXCEPTION_TARGETS, true) : null;
    }

    /**
     * @param array $exception
     * @param float $quantity
     *
     * @return bool the exception has no minimum quantity (null or 0) or the quantity reaches it
     */
    protected static function isExceptionQuantityMet(array $exception, float $quantity): bool
    {
        $minQuantity = $exception['min_quantity'];

        return null === $minQuantity || $minQuantity <= 0 || $quantity + self::QUANTITY_TOLERANCE >= $minQuantity;
    }

    /**
     * @param array  $exception
     * @param string $date Y-m-d
     *
     * @return bool the date is within the validity of the exception (inclusive, open ends allowed)
     */
    protected static function isExceptionValidOn(array $exception, string $date): bool
    {
        return (null === $exception['valid_from'] || $exception['valid_from'] <= $date)
            && (null === $exception['valid_to'] || $date <= $exception['valid_to']);
    }

    /**
     * @param array $exception
     * @param int   $accountId a valid account or 0
     * @param string $group    getAccountGroup() of the account
     *
     * @return bool the exception is for the account: for this account, for its group or for all customers
     */
    protected static function isExceptionForAccount(array $exception, int $accountId, string $group): bool
    {
        return null !== self::getExceptionScopeRank($exception, $accountId, $group);
    }

    /**
     * Exceptions of the automatic discounts (InventoryItem_DiscountException_Model rows), loaded once per request.
     *
     * @param array $filter optional: `active` (bool), `account_id` (int: exceptions for the account, its group and all
     *                      customers; only those for all customers when it is not an account), `date` (Y-m-d: valid on that date)
     *
     * @return array list of exceptions ordered by id: id (int), scope, scope_value, target, target_module, target_value,
     *               note (strings), discount (float), valid_from, valid_to (Y-m-d|null), min_quantity (float|null),
     *               active (bool), created_by (int|null), created_time, modified_time (Y-m-d H:i:s|null)
     */
    public static function getExceptions(array $filter = []): array
    {
        self::$exceptions ??= InventoryItem_DiscountException_Model::getInstance()->fetchExceptions();
        $exceptions = self::$exceptions;

        if (array_key_exists('active', $filter)) {
            $active = (bool)$filter['active'];
            $exceptions = array_filter($exceptions, static fn(array $exception) => $exception['active'] === $active);
        }

        if (array_key_exists('account_id', $filter)) {
            $accountId = (int)$filter['account_id'];
            $accountId = $accountId > 0 && 'Accounts' === self::getRecordModule($accountId) ? $accountId : 0;
            $group = self::getAccountGroup($accountId);
            $exceptions = array_filter($exceptions, static fn(array $exception) => self::isExceptionForAccount($exception, $accountId, $group));
        }

        if (!empty($filter['date'])) {
            $date = self::getNormalizedDate($filter['date']);
            $exceptions = array_filter($exceptions, static fn(array $exception) => self::isExceptionValidOn($exception, $date));
        }

        return array_values($exceptions);
    }

    /**
     * @param int $id
     *
     * @return array|null the exception (see getExceptions()); null when it does not exist
     */
    public static function getException(int $id): ?array
    {
        self::$exceptions ??= InventoryItem_DiscountException_Model::getInstance()->fetchExceptions();

        return self::$exceptions[$id] ?? null;
    }

    /**
     * Validates and saves an exception: inserts it without `id`, otherwise updates the stored one (values missing in
     * $data keep their stored values). Validation (getNormalizedException()) throws Exception with a translated message.
     *
     * @param array $data scope, scope_value, target, target_module, target_value, discount, valid_from, valid_to,
     *                    min_quantity, note, active, optional id
     *
     * @return int id of the exception
     * @throws Exception on invalid data or an unknown id
     */
    public static function saveException(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $model = InventoryItem_DiscountException_Model::getInstance();
        $now = date('Y-m-d H:i:s');

        if ($id) {
            $values = self::getNormalizedException($data + self::requireException($id));
            $values['modified_time'] = $now;
            $model->updateException($id, $values);
        } else {
            $values = self::getNormalizedException($data);
            $values['created_by'] = (int)Users_Record_Model::getCurrentUserModel()->getId() ?: null;
            $values['created_time'] = $now;
            $values['modified_time'] = $now;
            $id = $model->insertException($values);
        }

        self::$exceptions = null;

        return $id;
    }

    /**
     * @param int $id
     *
     * @return void
     * @throws Exception
     */
    public static function deleteException(int $id): void
    {
        InventoryItem_DiscountException_Model::getInstance()->deleteException($id);
        self::$exceptions = null;
    }

    /**
     * @param int  $id
     * @param bool $active
     *
     * @return void
     * @throws Exception when the exception does not exist
     */
    public static function setExceptionActive(int $id, bool $active): void
    {
        self::requireException($id);
        InventoryItem_DiscountException_Model::getInstance()->updateException($id, ['active' => (int)$active, 'modified_time' => date('Y-m-d H:i:s')]);
        self::$exceptions = null;
    }

    /**
     * @param array  $exception
     * @param string $date Y-m-d; '' = today (time zone of the current user)
     *
     * @return string one of EXCEPTION_STATES: `inactive` (switched off), `expired` (valid_to before the date),
     *                `scheduled` (valid_from after the date) or `active`
     */
    public static function getExceptionState(array $exception, string $date = ''): string
    {
        $date = '' === $date ? self::getToday() : $date;

        return match (true) {
            !$exception['active'] => 'inactive',
            null !== $exception['valid_to'] && $exception['valid_to'] < $date => 'expired',
            null !== $exception['valid_from'] && $date < $exception['valid_from'] => 'scheduled',
            default => 'active',
        };
    }

    /**
     * @param int $id
     *
     * @return array
     * @throws Exception when the exception does not exist
     */
    protected static function requireException(int $id): array
    {
        $exception = self::getException($id);

        if (null === $exception) {
            throw new Exception(vtranslate('LBL_DISCOUNT_EXCEPTION_NOT_FOUND', 'InventoryItem'));
        }

        return $exception;
    }

    /**
     * @param array $data see saveException()
     *
     * @return array column => database value of df_inventoryitem_discount_exceptions (without id and the audit columns)
     * @throws Exception with a translated message on invalid data
     */
    protected static function getNormalizedException(array $data): array
    {
        $scope = self::getTrimmedString($data['scope'] ?? '');
        $target = self::getTrimmedString($data['target'] ?? '');

        if (!in_array($scope, self::EXCEPTION_SCOPES, true)) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_SCOPE');
        }

        if (!in_array($target, self::EXCEPTION_TARGETS, true)) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_TARGET');
        }

        $targetModule = 'all' === $target ? '' : self::getTrimmedString($data['target_module'] ?? '');

        if ('all' !== $target && !isset(self::getSectionFieldKeys()[$targetModule])) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_MODULE');
        }

        $discount = self::getParsedNumber($data['discount'] ?? null, 'LBL_DISCOUNT_EXCEPTION_INVALID_DISCOUNT');
        $discount = null === $discount ? null : round($discount, self::PERCENT_DECIMALS);

        if (null === $discount || $discount < 0 || $discount > 100) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_DISCOUNT');
        }

        $validFrom = self::getExceptionDate($data['valid_from'] ?? null);
        $validTo = self::getExceptionDate($data['valid_to'] ?? null);

        if (null !== $validFrom && null !== $validTo && $validFrom > $validTo) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_PERIOD');
        }

        $minQuantity = self::getParsedNumber($data['min_quantity'] ?? null, 'LBL_DISCOUNT_EXCEPTION_INVALID_QUANTITY');

        if (null !== $minQuantity && $minQuantity < 0) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_QUANTITY');
        }

        $active = $data['active'] ?? true;

        return [
            'scope'         => $scope,
            'scope_value'   => self::getExceptionScopeValue($scope, $data['scope_value'] ?? ''),
            'target'        => $target,
            'target_module' => $targetModule,
            'target_value'  => self::getExceptionTargetValue($target, $targetModule, $data['target_value'] ?? ''),
            'discount'      => $discount,
            'valid_from'    => $validFrom,
            'valid_to'      => $validTo,
            'min_quantity'  => null === $minQuantity ? null : round($minQuantity, self::QUANTITY_DECIMALS),
            'note'          => mb_substr(self::getTrimmedString($data['note'] ?? ''), 0, self::NOTE_LENGTH),
            'active'        => is_string($active) ? (int)in_array(strtolower(trim($active)), ['1', 'on', 'true', 'yes'], true) : (int)(bool)$active,
        ];
    }

    /**
     * @param string $scope
     * @param mixed  $value
     *
     * @return string '' for all customers, the group value, or the account id
     * @throws Exception
     */
    protected static function getExceptionScopeValue(string $scope, mixed $value): string
    {
        $value = self::getTrimmedString($value);

        if ('group' === $scope && '' === $value) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_GROUP_REQUIRED');
        }

        if ('account' === $scope && (!ctype_digit($value) || 'Accounts' !== self::getRecordModule((int)$value))) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_ACCOUNT_REQUIRED');
        }

        return match ($scope) {
            'all' => '',
            'account' => (string)(int)$value,
            default => $value,
        };
    }

    /**
     * @param string $target
     * @param string $targetModule Products or Services ('' for all items)
     * @param mixed  $value
     *
     * @return string '' for all items, the category value, or the product/service id
     * @throws Exception
     */
    protected static function getExceptionTargetValue(string $target, string $targetModule, mixed $value): string
    {
        $value = self::getTrimmedString($value);

        if ('category' === $target && '' === $value) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_CATEGORY_REQUIRED');
        }

        if ('item' === $target && (!ctype_digit($value) || !self::isActiveItem((int)$value, $targetModule))) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_ITEM_REQUIRED');
        }

        return match ($target) {
            'all' => '',
            'item' => (string)(int)$value,
            default => $value,
        };
    }

    /**
     * @param int    $recordId
     * @param string $module Products or Services
     *
     * @return bool an existing record of the module that is active (`discontinued` = 1, labelled Product/Service Active)
     */
    protected static function isActiveItem(int $recordId, string $module): bool
    {
        return $recordId > 0 && self::getRecordModule($recordId) === $module && '1' === self::fetchRecordFieldValue($recordId, $module, 'discontinued');
    }

    /**
     * @param mixed $value
     *
     * @return string|null Y-m-d; null when empty
     * @throws Exception on an invalid date
     */
    protected static function getExceptionDate(mixed $value): ?string
    {
        if (null === $value || '' === self::getTrimmedString($value)) {
            return null;
        }

        $date = self::getNormalizedDate($value);

        if ('' === $date) {
            self::throwExceptionError('LBL_DISCOUNT_EXCEPTION_INVALID_DATE');
        }

        return $date;
    }

    /**
     * @param mixed  $value      number or numeric string, decimal comma accepted
     * @param string $errorLabel label of the error for a value that is not a number
     *
     * @return float|null null when empty
     * @throws Exception
     */
    protected static function getParsedNumber(mixed $value, string $errorLabel): ?float
    {
        if (null === $value || (is_string($value) && '' === trim($value))) {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (is_bool($value) || !is_numeric($value)) {
            self::throwExceptionError($errorLabel);
        }

        return (float)$value;
    }

    /**
     * @param mixed $value
     *
     * @return string decoded and trimmed scalar value; '' otherwise
     */
    protected static function getTrimmedString(mixed $value): string
    {
        return is_scalar($value) ? trim(decode_html((string)$value)) : '';
    }

    /**
     * @param string $label InventoryItem label
     *
     * @return never
     * @throws Exception
     */
    protected static function throwExceptionError(string $label): never
    {
        throw new Exception(vtranslate($label, 'InventoryItem'));
    }

    /**
     * Short text of an exception: "<for whom> × <on what>", with the note in brackets when it has one,
     * e.g. "B × Hardware (Christmas promotion)".
     *
     * @param array $exception
     *
     * @return string
     */
    public static function getExceptionLabel(array $exception): string
    {
        $label = self::getExceptionScopeLabel($exception) . ' × ' . self::getExceptionTargetLabel($exception);

        return '' === $exception['note'] ? $label : $label . ' (' . $exception['note'] . ')';
    }

    /**
     * @param array $exception
     *
     * @return string all customers, the translated group value or the name of the account
     */
    public static function getExceptionScopeLabel(array $exception): string
    {
        return match ($exception['scope']) {
            'group' => vtranslate($exception['scope_value'], 'Accounts'),
            'account' => self::getRecordLabel((int)$exception['scope_value'], 'Accounts'),
            default => vtranslate('LBL_DISCOUNT_SCOPE_ALL', 'InventoryItem'),
        };
    }

    /**
     * @param array $exception
     *
     * @return string all items, the translated category value or the name of the product/service
     */
    public static function getExceptionTargetLabel(array $exception): string
    {
        return match ($exception['target']) {
            'category' => vtranslate($exception['target_value'], $exception['target_module']),
            'item' => self::getRecordLabel((int)$exception['target_value'], $exception['target_module']),
            default => vtranslate('LBL_DISCOUNT_TARGET_ALL', 'InventoryItem'),
        };
    }

    /**
     * @param array $exception
     *
     * @return string label of the kind of the exception: account exception, group exception or promotion (all customers)
     */
    public static function getExceptionSourceLabel(array $exception): string
    {
        return vtranslate(match ($exception['scope']) {
            'account' => 'LBL_DISCOUNT_SOURCE_ACCOUNT_EXCEPTION',
            'group' => 'LBL_DISCOUNT_SOURCE_GROUP_EXCEPTION',
            default => 'LBL_DISCOUNT_SOURCE_PROMOTION',
        }, 'InventoryItem');
    }

    /**
     * @param int    $recordId
     * @param string $module
     *
     * @return string name of the record; '#<id>' when it has none (deleted record)
     */
    protected static function getRecordLabel(int $recordId, string $module): string
    {
        $name = $recordId > 0 ? decode_html((string)(getEntityName($module, [$recordId])[$recordId] ?? '')) : '';

        return '' === trim($name) ? '#' . $recordId : $name;
    }

    /**
     * Discounts of an account for the Accounts widget: its discount group, for each matrix row the cell decide() would use
     * for the account (getMatrixCell(): row × column, row × default, default × column, default × default) when its
     * automatic discount is non-zero (the default row included, skipped rows left out, both sections) and the active
     * exceptions valid for the account on the date.
     *
     * @param int    $accountId
     * @param string $date Y-m-d; '' = today
     *
     * @return array ['group' => translated group value ('' without one), 'rows' => list of ['target_label', 'discount'
     *               (float), 'source_label', 'min_quantity' (float|null), 'valid_to' (Y-m-d|null), 'valid_from', 'source'
     *               ('matrix:…' or 'exception:<id>'), 'scope' ('matrix', 'account', 'group' or 'all'), 'note']]; the
     *               exceptions first in their priority order (higher discount first inside a level), then the matrix
     */
    public static function getAccountOverview(int $accountId, string $date = ''): array
    {
        $accountId = $accountId > 0 && 'Accounts' === self::getRecordModule($accountId) ? $accountId : 0;
        $group = self::getAccountGroup($accountId);
        $exceptions = self::getExceptions(['active' => true, 'account_id' => $accountId, 'date' => self::getNormalizedDate($date) ?: self::getToday()]);
        $rank = static fn(array $exception) => [
            array_search($exception['scope'], self::EXCEPTION_SCOPES, true),
            array_search($exception['target'], self::EXCEPTION_TARGETS, true),
            -$exception['discount'],
            $exception['id'],
        ];
        usort($exceptions, static fn(array $a, array $b) => $rank($a) <=> $rank($b));
        $rows = [];

        foreach ($exceptions as $exception) {
            $rows[] = [
                'target_label' => self::getExceptionTargetLabel($exception),
                'discount'     => $exception['discount'],
                'source_label' => self::getExceptionSourceLabel($exception),
                'min_quantity' => $exception['min_quantity'],
                'valid_to'     => $exception['valid_to'],
                'valid_from'   => $exception['valid_from'],
                'source'       => self::SOURCE_EXCEPTION . $exception['id'],
                'scope'        => $exception['scope'],
                'note'         => $exception['note'],
            ];
        }

        return [
            'group' => '' === $group ? '' : vtranslate($group, 'Accounts'),
            'rows'  => array_merge($rows, self::getAccountMatrixRows($accountId, $group)),
        ];
    }

    /**
     * @param int    $accountId a valid account or 0
     * @param string $group     getAccountGroup() of the account
     *
     * @return array rows of getAccountOverview() for the matrix
     */
    protected static function getAccountMatrixRows(int $accountId, string $group): array
    {
        $rows = [];

        if ($accountId <= 0 || self::isMatrixEmpty()) {
            return $rows;
        }

        $matrix = self::getMatrix();
        $columnKey = self::isMatrixKey($group) ? $group : self::DEFAULT_KEY;

        foreach (self::getSectionFieldKeys() as $section => $fieldKey) {
            if ('' === $matrix[$fieldKey]) {
                continue;
            }

            foreach (array_keys($matrix['cells'][$section]) as $rowKey) {
                $rowKey = (string)$rowKey;

                if (in_array($rowKey, $matrix['skip_rows'][$section], true)) {
                    continue;
                }

                $cell = self::getMatrixCell($section, $rowKey, $columnKey);

                if (null === $cell || $cell['auto'] < self::DISCOUNT_TOLERANCE) {
                    continue;
                }

                $rows[] = [
                    'target_label' => self::DEFAULT_KEY === $rowKey ? vtranslate('LBL_DISCOUNT_TARGET_OTHER_' . strtoupper($section), 'InventoryItem') : vtranslate($rowKey, $section),
                    'discount'     => $cell['auto'],
                    'source_label' => vtranslate('LBL_DISCOUNT_SOURCE_MATRIX', 'InventoryItem'),
                    'min_quantity' => null,
                    'valid_to'     => null,
                    'valid_from'   => null,
                    'source'       => sprintf('%s%s|%s|%s', self::SOURCE_MATRIX, $section, $cell['row'], $cell['column']),
                    'scope'        => 'matrix',
                    'note'         => '',
                ];
            }
        }

        return $rows;
    }

    /**
     * @return string translated label of the matrix account field (the discount group field); '' when the matrix has none
     */
    public static function getAccountFieldLabel(): string
    {
        $fieldName = self::getMatrix()['account_field'];
        $fieldModel = '' === $fieldName ? false : Vtiger_Field_Model::getInstance($fieldName, Vtiger_Module_Model::getInstance('Accounts'));

        return $fieldModel ? vtranslate($fieldModel->get('label'), 'Accounts') : '';
    }

    /**
     * @return bool automatic discounts are switched on for a document module and the matrix or an active exception is
     *              configured (the Accounts widget is shown)
     */
    public static function hasAccountOverview(): bool
    {
        return !empty(self::getEnabledModules()) && (!self::isMatrixEmpty() || !empty(self::getExceptions(['active' => true])));
    }

    /**
     * Link handler of the Accounts summary widget (InventoryItem_Install_Model::$registerSummaryWidgets).
     *
     * @param Vtiger_LinkData $linkData
     *
     * @return bool
     */
    public static function isAccountWidgetPermitted(Vtiger_LinkData $linkData): bool
    {
        return self::hasAccountOverview();
    }

    /**
     * @return bool the current user may manage the discount exceptions (Settings > Inventory Items is admin only)
     */
    public static function isExceptionManagementPermitted(): bool
    {
        return Users_Record_Model::getCurrentUserModel()->isAdminUser();
    }

    /**
     * Date of a document for the validity of the exceptions (never "today" for a saved document):
     * - a posted date of the edit form wins: the date field of the module (DATE_FIELDS, Invoice `invoicedate`) or
     *   REQUEST_DOCUMENT_DATE, both only for a module with a date field (Y-m-d or the user's date format);
     * - a saved document: the stored date field (Invoice), otherwise the creation date in the user's time zone;
     * - a new document: today in the user's time zone.
     * The module of a new document comes from the request (`sourceModule`, `source_module` or `module`).
     *
     * @param int                 $parentId 0 for a document being created
     * @param Vtiger_Request|null $request
     *
     * @return string Y-m-d
     */
    public static function getDocumentDate(int $parentId, ?Vtiger_Request $request = null): string
    {
        $module = $parentId > 0 ? self::getRecordModule($parentId) : '';

        if ('' === $module && null !== $request) {
            $module = (string)($request->get('sourceModule') ?: $request->get('source_module') ?: $request->get('module'));
        }

        $dateField = self::getDocumentDateField($module);

        if (null !== $request && '' !== $dateField) {
            foreach ([$dateField, self::REQUEST_DOCUMENT_DATE] as $name) {
                $postedDate = $request->has($name) ? self::getNormalizedDate($request->get($name)) : '';

                if ('' !== $postedDate) {
                    return $postedDate;
                }
            }
        }

        if ($parentId > 0 && '' !== self::getRecordModule($parentId)) {
            $storedDate = '' === $dateField ? '' : self::getNormalizedDate(self::fetchRecordFieldValue($parentId, $module, $dateField));

            if ('' !== $storedDate) {
                return $storedDate;
            }

            $createdTime = self::fetchCreatedTime($parentId);

            if ('' !== $createdTime) {
                return self::getUserDate($createdTime);
            }
        }

        return self::getToday();
    }

    /**
     * @param string $module document module
     *
     * @return string its date field (DATE_FIELDS) when it is an active field; '' otherwise
     */
    public static function getDocumentDateField(string $module): string
    {
        $fieldName = self::DATE_FIELDS[$module] ?? '';

        return '' !== $fieldName && null !== self::getFieldStorage($module, $fieldName) ? $fieldName : '';
    }

    /**
     * @param int $recordId
     *
     * @return string createdtime of the record (database time zone); '' when it does not exist
     */
    protected static function fetchCreatedTime(int $recordId): string
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT createdtime FROM vtiger_crmentity WHERE crmid = ? AND deleted = 0', [$recordId]);

        return $db->num_rows($result) ? (string)$db->query_result($result, 0, 'createdtime') : '';
    }

    /**
     * @param mixed $value date (Y-m-d, optionally with a time, or the user's date format)
     *
     * @return string Y-m-d; '' when empty or not a valid date
     */
    protected static function getNormalizedDate(mixed $value): string
    {
        $value = self::getTrimmedString($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}(\s|$)/', $value)) {
            $date = substr($value, 0, 10);
        } elseif (preg_match('/^\d{1,2}[.\/-]\d{1,2}[.\/-]\d{4}$/', $value)) {
            $date = (string)DateTimeField::convertToDBFormat($value);
        } else {
            return '';
        }

        $parts = array_map('intval', explode('-', $date));

        return 3 === count($parts) && checkdate($parts[1], $parts[2], $parts[0]) ? sprintf('%04d-%02d-%02d', $parts[0], $parts[1], $parts[2]) : '';
    }

    /**
     * @param string $dateTime date and time in the database time zone
     *
     * @return string Y-m-d of the date and time in the time zone of the current user (database time zone without a user)
     */
    protected static function getUserDate(string $dateTime): string
    {
        global $current_user;

        if (empty($current_user)) {
            return substr($dateTime, 0, 10);
        }

        return DateTimeField::convertToUserTimeZone($dateTime)->format('Y-m-d');
    }

    /**
     * @return string today, Y-m-d, in the time zone of the current user
     */
    protected static function getToday(): string
    {
        return self::getUserDate(date('Y-m-d H:i:s'));
    }

    /**
     * @param int $parentId document of an inventory module
     *
     * @return int account of the document; 0 when the module has no account field, the record does not exist or has no account
     */
    public static function getAccountIdForParent(int $parentId): int
    {
        $parentModule = $parentId > 0 ? self::getRecordModule($parentId) : '';

        if ('' === $parentModule) {
            return 0;
        }

        return (int)self::getRecordFieldValue($parentId, $parentModule, self::PARENT_ACCOUNT_FIELD);
    }

    /**
     * Account of the document being edited: the posted `account_id` when the request carries it (edit view, also an
     * account not saved yet or cleared), otherwise the stored account of the parent record.
     *
     * @param Vtiger_Request $request
     * @param int            $parentId 0 for a document being created
     *
     * @return int
     */
    public static function getAccountIdForRequest(Vtiger_Request $request, int $parentId = 0): int
    {
        if ($request->has(self::PARENT_ACCOUNT_FIELD)) {
            return max(0, (int)$request->get(self::PARENT_ACCOUNT_FIELD));
        }

        return self::getAccountIdForParent($parentId);
    }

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
        $decision = self::decide($productId, $accountId, $parentModule, $quantity, $date);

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
        $parentModule = $parentId > 0 ? self::getRecordModule($parentId) : '';

        if ('' === $parentModule) {
            return null;
        }

        $quantity = $get('quantity');
        $quantity = null === $quantity || '' === trim((string)$quantity) ? 1.0 : (float)$quantity;
        $decision = self::decide((int)$get('productid'), self::getAccountIdForParent($parentId), $parentModule, $quantity, self::getDocumentDate($parentId));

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
            && abs($quantity - (float)($storedItem['quantity'] ?? 0)) >= self::QUANTITY_TOLERANCE;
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

        $decision = self::decide($productId, $accountId, $parentModule, $quantity, $date);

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
        $parentModule = $parentId > 0 ? self::getRecordModule($parentId) : '';

        if ('' === $parentModule || self::isParentLocked($parentId)) {
            return null;
        }

        return self::applyQuantityChange($item, $storedItem, self::getAccountIdForParent($parentId), $parentModule, self::getDocumentDate($parentId));
    }

    /**
     * Recalculates the automatic items of a document, e.g. after its account changed. Only items that are still
     * automatic (isAutomatic()) get the new decision; items with a manual discount, text items and items for which
     * decide() returns null (feature not applicable, row skipped, no account) keep their values. A changed item is saved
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
        $parentModule = self::getRecordModule($parentId);
        $date = self::getNormalizedDate($date) ?: self::getDocumentDate($parentId);

        foreach (InventoryItem_Module_Model::fetchItemsForId($parentId) as $item) {
            if (!self::isAutomatic($item)) {
                $result['skipped_manual']++;
                self::recalculateManualItem($item, $accountId, $parentModule, $date, $save, $result);
                continue;
            }

            $decision = self::decide((int)$item['productid'], $accountId, $parentModule, (float)$item['quantity'], $date);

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
        $decision = $productId > 0 ? self::decide($productId, $accountId, $parentModule, (float)$item['quantity'], $date) : null;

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

        if (!self::isRecalculationRequested($entity, $request) || self::isEntityLocked($entity)) {
            return null;
        }

        $parentId = (int)$entity->id;
        self::$recalculatedOnSave[$parentId] = true;

        return self::recalculateItems($parentId, max(0, (int)($entity->column_fields[self::PARENT_ACCOUNT_FIELD] ?? 0)), true);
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
     * @param CRMEntity $entity document being saved
     *
     * @return bool the status being saved (column_fields) is a locked state of the module
     */
    public static function isEntityLocked(CRMEntity $entity): bool
    {
        $module = (string)$entity->moduleName;
        $fieldName = self::getStatusField($module);

        return '' !== $fieldName && self::isLockedStatus($module, trim(decode_html((string)($entity->column_fields[$fieldName] ?? ''))));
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

    /**
     * @param string|null $source stored auto_discount_source: 'matrix:<section>|<row>|<column>' or 'exception:<id>'
     *
     * @return string the label of decide(): '<row> × <column>' or getExceptionLabel(); for a deleted exception
     *                "Exception #<id>"; '' for an empty or unknown source
     */
    public static function getSourceLabel(?string $source): string
    {
        $source = decode_html((string)$source);

        if (str_starts_with($source, self::SOURCE_EXCEPTION)) {
            $id = substr($source, strlen(self::SOURCE_EXCEPTION));

            if (!ctype_digit($id)) {
                return '';
            }

            $exception = self::getException((int)$id);

            return null === $exception ? sprintf('%s #%d', vtranslate('LBL_DISCOUNT_SOURCE_EXCEPTION', 'InventoryItem'), $id) : self::getExceptionLabel($exception);
        }

        if (!str_starts_with($source, self::SOURCE_MATRIX)) {
            return '';
        }

        $parts = explode('|', substr($source, strlen(self::SOURCE_MATRIX)), 3);

        if (3 !== count($parts)) {
            return '';
        }

        [$section, $rowKey, $columnKey] = $parts;

        return self::getKeyLabel($rowKey, $section) . ' × ' . self::getKeyLabel($columnKey, 'Accounts');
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
        $field = self::getFieldStorage($module, $fieldName);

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
    protected static function isMatrixKey(string $value): bool
    {
        return '' !== $value && self::DEFAULT_KEY !== $value;
    }

    /**
     * @param string $key
     * @param string $module
     *
     * @return string
     */
    protected static function getKeyLabel(string $key, string $module): string
    {
        return self::DEFAULT_KEY === $key ? vtranslate('LBL_DEFAULT', 'Core') : vtranslate($key, $module);
    }

    /**
     * @param int $recordId
     *
     * @return string module of an existing, not deleted record; '' otherwise
     */
    protected static function getRecordModule(int $recordId): string
    {
        if (!isset(self::$recordModules[$recordId])) {
            $db = PearDatabase::getInstance();
            $result = $db->pquery('SELECT setype FROM vtiger_crmentity WHERE crmid = ? AND deleted = 0', [$recordId]);
            self::$recordModules[$recordId] = $db->num_rows($result) ? (string)$db->query_result($result, 0, 'setype') : '';
        }

        return self::$recordModules[$recordId];
    }

    /**
     * @param string $module
     * @param string $fieldName
     *
     * @return array|null ['uitype' => int, 'table' => string, 'column' => string, 'index' => string] of an active field
     */
    protected static function getFieldStorage(string $module, string $fieldName): ?array
    {
        if (array_key_exists($fieldName, self::$fields[$module] ?? [])) {
            return self::$fields[$module][$fieldName];
        }

        $field = null;
        $tabId = getTabid($module);

        if ($tabId) {
            $db = PearDatabase::getInstance();
            $result = $db->pquery(
                'SELECT uitype, tablename, columnname FROM vtiger_field WHERE tabid = ? AND fieldname = ? AND presence IN (0, 2)',
                [$tabId, $fieldName]
            );
            $row = $db->fetchByAssoc($result);
            $tableIndexes = $row ? CRMEntity::getInstance($module)->tab_name_index : [];

            if ($row && !empty($tableIndexes[$row['tablename']])) {
                $field = [
                    'uitype' => (int)$row['uitype'],
                    'table'  => $row['tablename'],
                    'column' => $row['columnname'],
                    'index'  => $tableIndexes[$row['tablename']],
                ];
            }
        }

        self::$fields[$module][$fieldName] = $field;

        return $field;
    }

    /**
     * @param int    $recordId
     * @param string $module
     * @param string $fieldName
     *
     * @return string decoded value of the field; '' when the field does not exist
     */
    protected static function getRecordFieldValue(int $recordId, string $module, string $fieldName): string
    {
        $cacheKey = $recordId . ':' . $fieldName;

        if (!isset(self::$fieldValues[$cacheKey])) {
            self::$fieldValues[$cacheKey] = self::fetchRecordFieldValue($recordId, $module, $fieldName);
        }

        return self::$fieldValues[$cacheKey];
    }

    /**
     * Uncached getRecordFieldValue(), for values that may change during the request (date of a document, active item).
     *
     * @param int    $recordId
     * @param string $module
     * @param string $fieldName
     *
     * @return string decoded value of the field; '' when the field does not exist
     */
    protected static function fetchRecordFieldValue(int $recordId, string $module, string $fieldName): string
    {
        $field = self::getFieldStorage($module, $fieldName);

        if (null === $field) {
            return '';
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            sprintf('SELECT `%s` AS value FROM `%s` WHERE `%s` = ?', $field['column'], $field['table'], $field['index']),
            [$recordId]
        );

        return $db->num_rows($result) ? trim(decode_html((string)$db->query_result($result, 0, 'value'))) : '';
    }
}
