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
 * Converts records and field metadata to the API format of docs/Api-portal-kontrakt.md, chapter 2:
 * a record is a flat object {id, field: value}; values have clean types (numbers, booleans, ISO 8601 dates,
 * {amount, currency} for money, {id, label, module} for references and owners, {id, name, size} for files).
 */
class Api_RecordData_Helper
{
    protected const MULTI_VALUE_SEPARATOR = ' |##| ';

    /** Contact policy of the call; references outside it are returned empty. Set by Api_Server_Model. */
    protected static ?Api_PortalPolicy_Model $policy = null;

    /** Defalto field data types portal.records.save accepts; fields of other types are never editable in the API. */
    public const WRITABLE_DATA_TYPES = [
        'string', 'text', 'email', 'phone', 'url', 'picklist', 'multipicklist', 'boolean', 'integer', 'double',
        'currency', 'percentage', 'date', 'reference', 'salutation', 'CKEditor',
    ];

    /** API field types by Defalto field data type; types not listed are sent as string. */
    protected const API_TYPES = [
        'string' => 'string',
        'email' => 'email',
        'phone' => 'phone',
        'url' => 'url',
        'text' => 'text',
        'CKEditor' => 'html',
        'picklist' => 'picklist',
        'multipicklist' => 'multipicklist',
        'boolean' => 'boolean',
        'integer' => 'integer',
        'double' => 'number',
        'percentage' => 'percentage',
        'currency' => 'currency',
        'date' => 'date',
        'datetime' => 'datetime',
        'reference' => 'reference',
        'owner' => 'owner',
        'documentsFileUpload' => 'file',
    ];

    /**
     * Returns the API type of a field.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @return string API type, e.g. currency
     */
    public static function getApiType(Vtiger_Field_Model $fieldModel): string
    {
        return self::API_TYPES[$fieldModel->getFieldDataType()] ?? 'string';
    }

    /**
     * Returns a record as a flat object with the given fields.
     *
     * @param Vtiger_Record_Model $recordModel Record
     * @param array               $fieldNames  Fields to return
     * @return array ['id' => int, field => API value, ...]
     */
    public static function getRecordValues(Vtiger_Record_Model $recordModel, array $fieldNames): array
    {
        $moduleModel = $recordModel->getModule();
        $currencyCode = self::getRecordCurrencyCode($moduleModel, $recordModel->get('currency_id'));
        $values = ['id' => (int)$recordModel->getId()];

        foreach ($fieldNames as $fieldName) {
            $fieldModel = $moduleModel->getField($fieldName);

            if ($fieldModel) {
                $values[$fieldName] = self::convertValue($fieldModel, $recordModel->get($fieldName), (int)$recordModel->getId(), $currencyCode);
            }
        }

        return $values;
    }

    /**
     * Returns a row of a list query as a flat object. The row may contain currency_id of the record; without it
     * money values are in the base currency.
     *
     * @param Vtiger_Module_Model $moduleModel Module of the row
     * @param int                 $recordId    Record id
     * @param array               $row         Stored values by field name
     * @param array               $fieldNames  Fields to return
     * @return array ['id' => int, field => API value, ...]
     */
    public static function getRowValues(Vtiger_Module_Model $moduleModel, int $recordId, array $row, array $fieldNames): array
    {
        $currencyCode = self::getRecordCurrencyCode($moduleModel, $row['currency_id'] ?? null);
        $values = ['id' => $recordId];

        foreach ($fieldNames as $fieldName) {
            $values[$fieldName] = self::convertValue($moduleModel->getField($fieldName), $row[$fieldName] ?? null, $recordId, $currencyCode);
        }

        return $values;
    }

    /**
     * Returns the fields a list query must read besides the returned ones: currency_id of modules whose money
     * fields are stored in the record currency.
     *
     * @param Vtiger_Module_Model $moduleModel Module
     * @param array               $fieldNames  Returned fields
     * @return array Additional field names
     */
    public static function getAdditionalListFields(Vtiger_Module_Model $moduleModel, array $fieldNames): array
    {
        if (!$moduleModel->getField('currency_id') || in_array('currency_id', $fieldNames, true)) {
            return [];
        }

        foreach ($fieldNames as $fieldName) {
            if ($moduleModel->getField($fieldName)->getFieldDataType() === 'currency') {
                return ['currency_id'];
            }
        }

        return [];
    }

    /**
     * Converts a stored value to its API value.
     *
     * @param Vtiger_Field_Model $fieldModel   Field
     * @param mixed              $value        Stored value
     * @param int                $recordId     Record of the value
     * @param string             $currencyCode Currency of money values of the record, e.g. EUR
     * @return mixed API value, null for an empty value
     */
    public static function convertValue(Vtiger_Field_Model $fieldModel, mixed $value, int $recordId, string $currencyCode): mixed
    {
        $type = self::getApiType($fieldModel);

        if ($type === 'boolean') {
            return in_array((string)$value, ['1', 'on', 'yes'], true);
        }

        if ($type === 'file') {
            return self::getFileValue($fieldModel, $recordId);
        }

        if ($value === null || $value === '') {
            return null;
        }

        // The currency of a document is stored as an internal id; clients get its code, e.g. EUR.
        if ($fieldModel->getFieldDataType() === 'currencyList') {
            return Vtiger_Functions::getCurrencyInfo((int)$value)['currency_code'] ?? null;
        }

        // Record models and list query rows return values decoded once (as the CRM shows them); never decode again.
        $value = (string)$value;

        return match ($type) {
            'reference' => self::getReferenceValue((int)$value),
            'owner' => self::getOwnerValue((int)$value),
            'integer' => (int)$value,
            'number', 'percentage' => is_numeric($value) ? $value + 0 : null,
            'currency' => is_numeric($value) ? ['amount' => (float)$value, 'currency' => $currencyCode] : null,
            'date' => self::convertDate($value),
            'datetime' => self::convertDateTime($value),
            'multipicklist' => array_values(array_filter(explode(self::MULTI_VALUE_SEPARATOR, $value), 'strlen')),
            'text' => self::convertToText($value),
            'html' => vtlib_purify($value),
            default => $value,
        };
    }

    /**
     * Returns the field metadata for portal.module.describe.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @param bool               $isEditable The contact may fill in or change the field
     * @param bool               $isList     The field is a column of the record list
     * @return array ['name', 'label', 'type', 'block', 'list', 'editable', 'mandatory', 'options', 'default']
     */
    public static function getFieldDescription(Vtiger_Field_Model $fieldModel, bool $isEditable, bool $isList): array
    {
        $moduleName = $fieldModel->getModuleName();
        $type = self::getApiType($fieldModel);
        $options = [];

        if (in_array($type, ['picklist', 'multipicklist'], true)) {
            foreach ((array)$fieldModel->getPicklistValues() as $value => $label) {
                $options[] = ['value' => decode_html((string)$value), 'label' => decode_html((string)$label)];
            }
        }

        return [
            'name' => $fieldModel->getName(),
            'label' => decode_html(vtranslate($fieldModel->get('label'), $moduleName)),
            'type' => $type,
            'block' => $fieldModel->getBlockId() ? decode_html(vtranslate((string)$fieldModel->block->label, $moduleName)) : '',
            'list' => $isList,
            // Types must be accepted by portal.records.save, otherwise a form with them could never be saved; a
            // reference also needs a referenced portal module to choose from (portal.reference.search).
            'editable' => $isEditable && self::isWritableField($fieldModel) && ($type !== 'reference' || self::hasReferenceModules($fieldModel)),
            'mandatory' => (bool)$fieldModel->isMandatory(),
            'options' => $options,
            'default' => self::getDefaultValue($fieldModel, $type, $options),
        ];
    }

    /**
     * Tells whether portal.records.save can write values of the field type.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @return bool True for a type in WRITABLE_DATA_TYPES
     */
    public static function isWritableField(Vtiger_Field_Model $fieldModel): bool
    {
        return in_array($fieldModel->getFieldDataType(), self::WRITABLE_DATA_TYPES, true);
    }

    /**
     * Tells whether the contact can choose a record in a reference field: the field refers to a module shown in the
     * portal. Without the contact policy no reference is choosable.
     *
     * @param Vtiger_Field_Model $fieldModel Reference field
     * @return bool True when portal.reference.search can offer records
     */
    protected static function hasReferenceModules(Vtiger_Field_Model $fieldModel): bool
    {
        return self::$policy !== null && !empty(self::$policy->getReferenceModuleNames($fieldModel));
    }

    /**
     * Returns the default value of a new record. A mandatory picklist without a default gets its first value,
     * the value portal.records.save fills in as well, so the customer is not forced to choose, e.g., the status
     * of a new ticket.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @param string             $type       API type of the field
     * @param array              $options    Picklist options [['value', 'label'], ...]
     * @return string Default value, empty when there is none
     */
    protected static function getDefaultValue(Vtiger_Field_Model $fieldModel, string $type, array $options): string
    {
        $default = decode_html((string)$fieldModel->getDefaultFieldValue());

        if ($default === '' && $type === 'picklist' && $fieldModel->isMandatory() && !empty($options)) {
            return $options[0]['value'];
        }

        return $default;
    }

    /**
     * Returns a public comment in the API format.
     *
     * @param int   $commentId Comment id
     * @param array $values    Decoded values: commentcontent, customer, assigned_user_id, createdtime
     * @param int   $contactId Signed-in portal contact
     * @return array ['id', 'text', 'author' => ['name', 'type' => contact|user], 'own', 'created', 'attachments']
     */
    public static function getCommentValue(int $commentId, array $values, int $contactId): array
    {
        $customerId = (int)($values['customer'] ?? 0);
        $attachments = [];

        foreach (Vtiger_Record_Model::getCleanInstance('ModComments')->set('id', $commentId)->getFileDetails() as $attachment) {
            $attachments[] = self::getAttachmentValue($attachment);
        }

        return [
            'id' => $commentId,
            'text' => self::convertToText((string)($values['commentcontent'] ?? '')),
            'author' => [
                'name' => decode_html($customerId > 0 ? (string)Vtiger_Functions::getCRMRecordLabel($customerId) : (string)getUserFullName((int)($values['assigned_user_id'] ?? 0))),
                'type' => $customerId > 0 ? 'contact' : 'user',
            ],
            'own' => $customerId === $contactId,
            'created' => self::convertDateTime((string)($values['createdtime'] ?? '')),
            'attachments' => $attachments,
        ];
    }

    /**
     * Returns the summary of a portal contact sent after sign-in and profile changes.
     *
     * @param int $contactId Contact id
     * @return array ['id', 'firstname', 'lastname', 'email', 'account' => organization name or '']
     */
    public static function getContactSummary(int $contactId): array
    {
        $contactModel = Vtiger_Record_Model::getInstanceById($contactId, 'Contacts');
        $accountId = (int)$contactModel->get('account_id');

        return [
            'id' => $contactId,
            'firstname' => (string)$contactModel->get('firstname'),
            'lastname' => (string)$contactModel->get('lastname'),
            'email' => (string)$contactModel->get('email'),
            'account' => $accountId > 0 ? decode_html((string)Vtiger_Functions::getCRMRecordLabel($accountId)) : '',
        ];
    }

    /**
     * Returns the currency code of money values of a record: the record currency when the module stores one
     * (inventory documents), otherwise the base currency of the CRM.
     *
     * @param Vtiger_Module_Model $moduleModel Module of the record
     * @param mixed               $currencyId  Stored currency_id of the record, null when not known
     * @return string Currency code, e.g. EUR
     */
    public static function getRecordCurrencyCode(Vtiger_Module_Model $moduleModel, mixed $currencyId): string
    {
        $currencyId = $moduleModel->getField('currency_id') ? (int)$currencyId : 0;
        $currencyInfo = $currencyId > 0 ? Vtiger_Functions::getCurrencyInfo($currencyId) : null;

        if (empty($currencyInfo)) {
            $currencyInfo = Vtiger_Util_Helper::getBaseCurrency();
        }

        return (string)($currencyInfo['currency_code'] ?? '');
    }

    /**
     * Sets the contact policy that decides which referenced records may be shown with their names.
     *
     * @param Api_PortalPolicy_Model|null $policy Policy of the signed-in contact, null for no restriction
     * @return void
     */
    public static function setPolicy(?Api_PortalPolicy_Model $policy): void
    {
        self::$policy = $policy;
    }

    /**
     * Returns a referenced record as {id, label, module}.
     *
     * @param int $recordId Referenced record id
     * @return array|null Reference, or null for an empty or deleted reference or a record the contact may not see
     */
    protected static function getReferenceValue(int $recordId): ?array
    {
        $moduleName = $recordId > 0 ? (string)Vtiger_Functions::getCRMRecordType($recordId) : '';

        if ($moduleName === '' || (self::$policy !== null && !self::$policy->isReferenceVisible($recordId, $moduleName))) {
            return null;
        }

        return ['id' => $recordId, 'label' => decode_html((string)Vtiger_Functions::getCRMRecordLabel($recordId)), 'module' => $moduleName];
    }

    /**
     * Returns the owner (a user or a group) as {id, label, module}.
     *
     * @param int $ownerId User or group id
     * @return array|null Owner, or null when not set
     */
    protected static function getOwnerValue(int $ownerId): ?array
    {
        if ($ownerId < 1) {
            return null;
        }

        return [
            'id' => $ownerId,
            'label' => decode_html((string)getOwnerName($ownerId)),
            'module' => vtws_getOwnerType($ownerId) === 'Groups' ? 'Groups' : 'Users',
        ];
    }

    /**
     * Returns the file of a document as {id, name, size}; id is the opaque id for portal.files.download.
     *
     * @param Vtiger_Field_Model $fieldModel File field
     * @param int                $recordId   Document id
     * @return array|null File, or null when the document has no stored file
     */
    protected static function getFileValue(Vtiger_Field_Model $fieldModel, int $recordId): ?array
    {
        if ($fieldModel->getModuleName() !== 'Documents' || $recordId < 1) {
            return null;
        }

        $fileDetails = Vtiger_Record_Model::getInstanceById($recordId, 'Documents')->getFileDetails();

        if (empty($fileDetails['attachmentsid'])) {
            return null;
        }

        return self::getAttachmentValue($fileDetails);
    }

    /**
     * Returns a stored attachment (row of vtiger_attachments) as {id, name, size}.
     *
     * @param array $attachment Attachment row with attachmentsid, name, path, storedname
     * @return array ['id' => 'a<attachmentsid>', 'name' => file name, 'size' => bytes]
     */
    public static function getAttachmentValue(array $attachment): array
    {
        $path = Core_Storage_Model::getInstance()->getAttachmentFilePath($attachment);

        return [
            'id' => 'a' . (int)$attachment['attachmentsid'],
            'name' => decode_html((string)$attachment['name']),
            'size' => is_file($path) ? (int)filesize($path) : 0,
        ];
    }

    /**
     * Returns a date-only value as YYYY-MM-DD without any time-zone conversion.
     *
     * @param string $value Stored date
     * @return string|null Date, or null for an empty date
     */
    protected static function convertDate(string $value): ?string
    {
        $date = substr($value, 0, 10);

        return $date === '0000-00-00' ? null : $date;
    }

    /**
     * Returns a stored date and time (database time zone) as ISO 8601 with its offset.
     *
     * @param string $value Stored date and time
     * @return string|null ISO 8601 date and time, or null for an empty value
     */
    public static function convertDateTime(string $value): ?string
    {
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $dateTime = date_create($value, new DateTimeZone(DateTimeField::getDBTimeZone()));

        return $dateTime ? $dateTime->format(DATE_ATOM) : null;
    }

    /**
     * Converts decoded text to plain text: <br> as line breaks, other tags removed, remaining entities decoded.
     *
     * @param string $value Stored text
     * @return string Plain text
     */
    public static function convertToText(string $value): string
    {
        $text = preg_replace('/<br\s*\/?>(\r?\n)?/i', "\n", $value);

        return trim(html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
