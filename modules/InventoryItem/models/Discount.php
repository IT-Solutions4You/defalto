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
     * Picklist uitypes that may define rows/columns (single value only).
     */
    protected const PICKLIST_UITYPES = [15, 16];

    protected const PERCENT_DECIMALS = 2;

    /**
     * Tolerance for comparing a stored discount with the stored automatic discount (decimal(25,4) values).
     */
    protected const DISCOUNT_TOLERANCE = 0.00005;

    protected static ?array $enabledModules = null;
    protected static ?array $matrix = null;
    protected static ?array $lockedStates = null;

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
     * Proposes the automatic discount of an item. Lookup: row × column → row × default → default × column →
     * default × default; when none of these cells exists the discount is 0 (source = the row and column of the item).
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     unused in phase 1
     * @param string $date         unused in phase 1
     *
     * @return array|null ['discount' => float, 'source' => 'matrix:<section>|<row>|<column>', 'label' => '<row> × <column>'];
     *                    null when the module is not enabled, the matrix is empty, the product is not an active
     *                    product/service, the account is not an active account, the section has no field or the row is skipped
     */
    public static function decide(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): ?array
    {
        if (!self::isEnabledForModule($parentModule) || self::isMatrixEmpty() || $productId <= 0 || $accountId <= 0) {
            return null;
        }

        $section = self::getRecordModule($productId);
        $fieldKey = self::getSectionFieldKeys()[$section] ?? '';

        if ('' === $fieldKey || 'Accounts' !== self::getRecordModule($accountId)) {
            return null;
        }

        $matrix = self::getMatrix();

        if ('' === $matrix[$fieldKey]) {
            return null;
        }

        $rows = $matrix['cells'][$section];
        $rowValue = self::getRecordFieldValue($productId, $section, $matrix[$fieldKey]);
        $rowKey = self::isMatrixKey($rowValue) && (isset($rows[$rowValue]) || in_array($rowValue, $matrix['skip_rows'][$section], true)) ? $rowValue : self::DEFAULT_KEY;

        if (in_array($rowKey, $matrix['skip_rows'][$section], true)) {
            return null;
        }

        $columnValue = '' === $matrix['account_field'] ? '' : self::getRecordFieldValue($accountId, 'Accounts', $matrix['account_field']);
        $columnKey = self::isMatrixKey($columnValue) ? $columnValue : self::DEFAULT_KEY;
        $candidates = [[$rowKey, $columnKey], [$rowKey, self::DEFAULT_KEY], [self::DEFAULT_KEY, $columnKey], [self::DEFAULT_KEY, self::DEFAULT_KEY]];
        $discount = 0.0;

        foreach ($candidates as [$candidateRow, $candidateColumn]) {
            if (isset($rows[$candidateRow][$candidateColumn])) {
                [$rowKey, $columnKey] = [$candidateRow, $candidateColumn];
                $discount = (float)$rows[$candidateRow][$candidateColumn]['auto'];
                break;
            }
        }

        return [
            'discount' => $discount,
            'source'   => sprintf('matrix:%s|%s|%s', $section, $rowKey, $columnKey),
            'label'    => self::getKeyLabel($rowKey, $section) . ' × ' . self::getKeyLabel($columnKey, 'Accounts'),
        ];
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
     *
     * @return array ['auto_discount' => float|null, 'auto_discount_source' => string|null, 'auto_discount_label' => string|null]; null values when decide() returns null
     */
    public static function getItemDetails(int $productId, int $accountId, string $parentModule): array
    {
        $decision = self::decide($productId, $accountId, $parentModule);

        return [
            'auto_discount'        => null === $decision ? null : (float)$decision['discount'],
            'auto_discount_source' => $decision['source'] ?? null,
            'auto_discount_label'  => $decision['label'] ?? null,
        ];
    }

    /**
     * Automatic discount of a new item created outside the item editors (webservice create, import, webservice line
     * items) that comes without a discount: when neither `discount` nor `discount_amount` has a value, the decision for
     * the product, the parent module and the parent's account sets the discount and the automatic fields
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

        $decision = self::decide((int)$get('productid'), self::getAccountIdForParent($parentId), $parentModule);

        if (null !== $decision) {
            self::applyDecision($item, $decision, true);
        }

        return $decision;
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
     * @param bool $save      false = dry run (preview), nothing is written
     *
     * @return array ['updated' => int, 'unchanged' => int, 'skipped_manual' => int, 'skipped_not_applicable' => int,
     *               'items' => list of ['id', 'name', 'old_discount', 'new_discount', 'source', 'label'] of the updated items,
     *               'manual_items' => list of ['id', 'auto_discount', 'source', 'label'] of the manual items whose automatic discount changes]
     * @throws Exception
     */
    public static function recalculateItems(int $parentId, int $accountId, bool $save): array
    {
        $result = ['updated' => 0, 'unchanged' => 0, 'skipped_manual' => 0, 'skipped_not_applicable' => 0, 'items' => [], 'manual_items' => []];
        $parentModule = self::getRecordModule($parentId);

        foreach (InventoryItem_Module_Model::fetchItemsForId($parentId) as $item) {
            if (!self::isAutomatic($item)) {
                $result['skipped_manual']++;
                self::recalculateManualItem($item, $accountId, $parentModule, $save, $result);
                continue;
            }

            $decision = self::decide((int)$item['productid'], $accountId, $parentModule);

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
     * @param bool   $save         false = dry run, only the result is extended
     * @param array  $result       result of recalculateItems(), gets the item in `manual_items`
     *
     * @return void
     */
    protected static function recalculateManualItem(array $item, int $accountId, string $parentModule, bool $save, array &$result): void
    {
        $productId = (int)$item['productid'];
        $decision = $productId > 0 ? self::decide($productId, $accountId, $parentModule) : null;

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
    protected static function isEntityLocked(CRMEntity $entity): bool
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
     * @param string|null $source stored auto_discount_source: 'matrix:<section>|<row>|<column>'
     *
     * @return string '<row> × <column>' like the label of decide(); '' for an empty or unknown source
     */
    public static function getSourceLabel(?string $source): string
    {
        $source = decode_html((string)$source);

        if (!str_starts_with($source, 'matrix:')) {
            return '';
        }

        $parts = explode('|', substr($source, strlen('matrix:')), 3);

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

        if (isset(self::$fieldValues[$cacheKey])) {
            return self::$fieldValues[$cacheKey];
        }

        $field = self::getFieldStorage($module, $fieldName);
        $value = '';

        if (null !== $field) {
            $db = PearDatabase::getInstance();
            $result = $db->pquery(
                sprintf('SELECT `%s` AS value FROM `%s` WHERE `%s` = ?', $field['column'], $field['table'], $field['index']),
                [$recordId]
            );
            $value = $db->num_rows($result) ? trim(decode_html((string)$db->query_result($result, 0, 'value'))) : '';
        }

        self::$fieldValues[$cacheKey] = $value;

        return $value;
    }
}
