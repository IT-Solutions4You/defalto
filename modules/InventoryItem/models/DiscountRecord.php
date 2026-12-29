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
 * Record helpers of the automatic item discounts: module, field storage and decoded field values of records, cached for
 * the request.
 */
class InventoryItem_DiscountRecord_Model
{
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
     * @param int    $recordId
     * @param string $module Products or Services
     *
     * @return bool an existing record of the module that is active (`discontinued` = 1, labelled Product/Service Active)
     */
    public static function isActiveItem(int $recordId, string $module): bool
    {
        return $recordId > 0 && self::getRecordModule($recordId) === $module && '1' === self::fetchRecordFieldValue($recordId, $module, 'discontinued');
    }

    /**
     * @param mixed $value
     *
     * @return string decoded and trimmed scalar value; '' otherwise
     */
    public static function getTrimmedString(mixed $value): string
    {
        return is_scalar($value) ? trim(decode_html((string)$value)) : '';
    }

    /**
     * @param int    $recordId
     * @param string $module
     *
     * @return string name of the record; '#<id>' when it has none (deleted record)
     */
    public static function getRecordLabel(int $recordId, string $module): string
    {
        $name = $recordId > 0 ? decode_html((string)(getEntityName($module, [$recordId])[$recordId] ?? '')) : '';

        return '' === trim($name) ? '#' . $recordId : $name;
    }

    /**
     * @param int $recordId
     *
     * @return string module of an existing, not deleted record; '' otherwise
     */
    public static function getRecordModule(int $recordId): string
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
     *
     * @return bool the module has a record, also one in the recycle bin
     */
    public static function hasModuleRecord(string $module): bool
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT 1 FROM vtiger_crmentity WHERE setype = ? LIMIT 1', [$module]);

        return $db->num_rows($result) > 0;
    }

    /**
     * @param string $module
     * @param string $fieldName
     *
     * @return array|null ['uitype' => int, 'table' => string, 'column' => string, 'index' => string] of an active field
     */
    public static function getFieldStorage(string $module, string $fieldName): ?array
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
    public static function getRecordFieldValue(int $recordId, string $module, string $fieldName): string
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
    public static function fetchRecordFieldValue(int $recordId, string $module, string $fieldName): string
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
