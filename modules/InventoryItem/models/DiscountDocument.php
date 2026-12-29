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
 * Parent document of the automatic item discounts: its account, its date for the validity of the exceptions, its locked
 * state and whether its automatic discounts may be recalculated.
 */
class InventoryItem_DiscountDocument_Model
{
    /**
     * Field of the parent document that references its account.
     */
    public const PARENT_ACCOUNT_FIELD = 'account_id';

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
     * @param int $parentId document
     *
     * @return bool the stored status of the document is a locked state
     */
    public static function isParentLocked(int $parentId): bool
    {
        $module = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';
        $fieldName = InventoryItem_DiscountSettings_Model::getStatusField($module);

        return '' !== $fieldName && InventoryItem_DiscountSettings_Model::isLockedStatus($module, InventoryItem_DiscountRecord_Model::getRecordFieldValue($parentId, $module, $fieldName));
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

        return InventoryItem_DiscountSettings_Model::isLockedStatus(InventoryItem_DiscountRecord_Model::getRecordModule($parentId), trim(decode_html((string)$request->get('status'))));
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
     * module, discounts are used (isConfigured()) and the user can edit the document and the items. The locked state is not checked.
     *
     * @param int $parentId
     *
     * @return bool
     */
    public static function isRecalculationPermitted(int $parentId): bool
    {
        $module = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';

        return '' !== $module
            && InventoryItem_DiscountSettings_Model::isEnabledForModule($module)
            && InventoryItem_DiscountResolver_Model::isConfigured()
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
        $module = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';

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

        if ($parentId > 0 && '' !== InventoryItem_DiscountRecord_Model::getRecordModule($parentId)) {
            $storedDate = '' === $dateField ? '' : self::getNormalizedDate(InventoryItem_DiscountRecord_Model::fetchRecordFieldValue($parentId, $module, $dateField));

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

        return '' !== $fieldName && null !== InventoryItem_DiscountRecord_Model::getFieldStorage($module, $fieldName) ? $fieldName : '';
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
    public static function getNormalizedDate(mixed $value): string
    {
        $value = InventoryItem_DiscountRecord_Model::getTrimmedString($value);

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
    public static function getToday(): string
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
        $parentModule = $parentId > 0 ? InventoryItem_DiscountRecord_Model::getRecordModule($parentId) : '';

        if ('' === $parentModule) {
            return 0;
        }

        return (int)InventoryItem_DiscountRecord_Model::getRecordFieldValue($parentId, $parentModule, self::PARENT_ACCOUNT_FIELD);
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
     * @param CRMEntity $entity document being saved
     *
     * @return bool the status being saved (column_fields) is a locked state of the module
     */
    public static function isEntityLocked(CRMEntity $entity): bool
    {
        $module = (string)$entity->moduleName;
        $fieldName = InventoryItem_DiscountSettings_Model::getStatusField($module);

        return '' !== $fieldName && InventoryItem_DiscountSettings_Model::isLockedStatus($module, trim(decode_html((string)($entity->column_fields[$fieldName] ?? ''))));
    }
}
