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
 * Settings of the automatic item discounts: the parent modules where they apply, the status field and the locked
 * states of each document module, and the suspension of the feature for the current request (import).
 */
class InventoryItem_DiscountSettings_Model
{
    public const DEFAULT_MODULES = ['Quotes', 'SalesOrder', 'Invoice'];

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
     * Locked states until an administrator saves the settings.
     */
    public const DEFAULT_LOCKED_STATES = [
        'Quotes'     => ['Accepted', 'Rejected'],
        'SalesOrder' => ['Delivered', 'Cancelled'],
        'Invoice'    => ['Cancel', 'Sent', 'Credit Invoice', 'Paid'],
    ];

    /**
     * Uitypes of the single-value picklists.
     */
    protected const PICKLIST_UITYPES = [15, 16];

    protected static ?array $enabledModules = null;

    protected static ?array $lockedStates = null;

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
     * Parent modules where the automatic discounts apply; without the setting Quotes, SalesOrder and Invoice.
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
     * @param string $module
     * @param string $fieldName
     *
     * @return bool an active single-value picklist field of the module
     */
    protected static function isPicklistField(string $module, string $fieldName): bool
    {
        $field = InventoryItem_DiscountRecord_Model::getFieldStorage($module, $fieldName);

        return null !== $field && in_array($field['uitype'], self::PICKLIST_UITYPES, true);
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
     * Status values in which the items of a document are not recalculated; without the setting DEFAULT_LOCKED_STATES.
     *
     * @return array module => list of status values
     */
    public static function getLockedStates(): array
    {
        if (null !== self::$lockedStates) {
            return self::$lockedStates;
        }

        $value = InventoryItem_Module_Model::getSetting(InventoryItem_Module_Model::SETTING_DISCOUNT_LOCKED_STATES);
        $lockedStates = '' === $value ? self::DEFAULT_LOCKED_STATES : json_decode(decode_html($value), true);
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
}
