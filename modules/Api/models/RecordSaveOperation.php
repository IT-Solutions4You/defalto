<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

include_once 'include/Webservices/Utils.php';
include_once 'include/Webservices/Create.php';
include_once 'include/Webservices/Revise.php';

/**
 * Creates or updates a record of a portal module with the fields the contact may write.
 *
 * Records are saved through the CRM web service layer (vtws_create, vtws_revise) as the technical portal user,
 * so workflows, mandatory checks and CRM permissions apply as for any other save. A new record is assigned to
 * the default assignee of the portal settings; a new ticket is linked to the contact and its organization;
 * any other new record outside the contact scope is related to the contact.
 */
class Api_RecordSaveOperation_Model extends Api_PortalOperation_Model
{
    protected const MULTI_VALUE_SEPARATOR = ' |##| ';

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.save';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Creates a record (id 0 or omitted) or updates a record (with id) of a portal module. Only fields editable according to portal.module.describe are accepted; '
            . 'dates use YYYY-MM-DD, currency a number, multi-select picklists a list of values. All invalid fields are reported at once in error.details.fields. '
            . 'An editable file field (the file of a document) takes one file sent as multipart files[0], never a value.';
    }

    /**
     * The operation writes data.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: module, record id (0 or omitted for a new record) and field values.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'values'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'id' => ['type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => 'Record id to update; 0 or omitted to create a record'],
                'values' => ['type' => 'object', 'description' => 'Field name => value'],
            ],
        ];
    }

    /**
     * Returns the output schema: id and label of the saved record.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'label' => ['type' => 'string']]];
    }

    /**
     * Validates the values against the contact policy and creates or updates the record.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['id' => record id, 'label' => record label]
     * @throws Exception ACCESS_DENIED, NOT_FOUND or VALIDATION_FAILED with details.fields
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $recordId = (int)($params['id'] ?? 0);
        $isCreate = $recordId === 0;
        $action = $isCreate ? Core_RecordScope_Model::ACTION_CREATE : Core_RecordScope_Model::ACTION_EDIT;

        if ($isCreate) {
            $this->checkModuleAccess($policy, $moduleName, $action);
        } else {
            $policy->checkRecordAccess($recordId, $moduleName, $action);
        }

        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $writableFields = $policy->getFieldNames($moduleName, $action);
        $uploadedFiles = $context->getUploadedFiles();
        $fileField = $this->getUploadedFileField($context, $policy, $moduleModel, $writableFields, $uploadedFiles);
        $element = $this->getCheckedValues($context, $policy, $moduleModel, $params['values'], $writableFields, $isCreate);
        $user = $context->getUser();
        $previousFiles = $_FILES;

        if ($fileField !== null) {
            // The CRM entity save of a document reads its file from $_FILES, like the file of a comment.
            $element[$fileField] = (string)$uploadedFiles[0]['name'];
            $element['filelocationtype'] = 'I';
            $element['filestatus'] = 1;
            $_FILES = [$fileField => $uploadedFiles[0]];
        }

        if ($isCreate) {
            $element = $this->addCreateValues($policy, $moduleModel, $element, $user);
            $result = vtws_create($moduleName, $element, $user);
            $recordId = (int)vtws_getIdComponents($result['id'])[1];
            $policy->saveContactRelation($recordId, $moduleName);
        } elseif (!empty($element)) {
            $element['id'] = vtws_getWebserviceEntityId($moduleName, $recordId);
            vtws_revise($element, $user);
        }

        $_FILES = $previousFiles;

        return ['id' => $recordId, 'label' => $this->getRecordLabel($recordId)];
    }

    /**
     * Returns the file field that receives the uploaded file: the editable file field of a document. Without an
     * uploaded file it returns null; a file for a record without an editable file field, more than one file or a file
     * outside the portal upload limits is refused.
     *
     * @param Core_OperationContext_Model $context        Call context
     * @param Api_PortalPolicy_Model      $policy         Contact policy
     * @param Vtiger_Module_Model         $moduleModel    Module of the record
     * @param array                       $writableFields Fields the contact may write
     * @param array                       $uploadedFiles  Uploaded files of the request
     * @return string|null Name of the file field, null without an uploaded file
     * @throws Exception VALIDATION_FAILED with details.fields.files
     */
    protected function getUploadedFileField(
        Core_OperationContext_Model $context,
        Api_PortalPolicy_Model $policy,
        Vtiger_Module_Model $moduleModel,
        array $writableFields,
        array $uploadedFiles
    ): ?string {
        if (empty($uploadedFiles)) {
            return null;
        }

        $fileField = null;

        foreach ($writableFields as $fieldName) {
            if ($moduleModel->getField($fieldName)->getFieldDataType() === 'documentsFileUpload') {
                $fileField = $fieldName;
            }
        }

        $error = match (true) {
            $fileField === null => ['LBL_FIELD_NOT_EDITABLE'],
            count($uploadedFiles) > 1 => ['LBL_FILES_TOO_MANY', 1],
            default => $policy->getUploadedFilesError($uploadedFiles),
        };

        if ($error !== null) {
            Api_Message_Helper::checkFieldErrors($context, ['files' => Api_Message_Helper::translate($context, ...$error)]);
        }

        return $fileField;
    }

    /**
     * Checks the values sent by the contact and converts them for the web service layer. All problems are reported
     * at once: fields the contact may not write, invalid values and missing mandatory values.
     *
     * @param Core_OperationContext_Model $context        Call context
     * @param Api_PortalPolicy_Model      $policy         Contact policy
     * @param Vtiger_Module_Model         $moduleModel    Module of the record
     * @param array                       $values         Field name => value sent by the contact
     * @param array                       $writableFields Fields the contact may write
     * @param bool                        $isCreate       True for a new record
     * @return array Converted values
     * @throws Exception VALIDATION_FAILED with details.fields
     */
    protected function getCheckedValues(
        Core_OperationContext_Model $context,
        Api_PortalPolicy_Model $policy,
        Vtiger_Module_Model $moduleModel,
        array $values,
        array $writableFields,
        bool $isCreate
    ): array {
        $element = [];
        $fieldErrors = [];

        foreach ($values as $fieldName => $value) {
            $fieldName = (string)$fieldName;
            $fieldModel = in_array($fieldName, $writableFields, true) ? $moduleModel->getField($fieldName) : false;
            $errorKey = $fieldModel ? $this->getInputErrorKey($policy, $fieldModel, $value) : 'LBL_FIELD_NOT_EDITABLE';

            if ($errorKey !== null) {
                $fieldErrors[$fieldName] = Api_Message_Helper::translate($context, $errorKey);

                continue;
            }

            $element[$fieldName] = $this->convertInputValue($fieldModel, $value);
        }

        $requiredMessage = Api_Message_Helper::translate($context, 'LBL_FIELD_REQUIRED');

        foreach ($this->getMissingMandatoryFields($moduleModel, $element, $writableFields, $isCreate) as $fieldName) {
            $fieldErrors[$fieldName] ??= $requiredMessage;
        }

        Api_Message_Helper::checkFieldErrors($context, $fieldErrors);

        return $element;
    }

    /**
     * Returns the mandatory fields the contact must fill but left empty: on a new record mandatory editable
     * fields without a default value that were not sent, on an update mandatory fields sent empty.
     *
     * @param Vtiger_Module_Model $moduleModel    Module
     * @param array               $element        Converted values sent by the contact
     * @param array               $writableFields Fields the contact may write
     * @param bool                $isCreate       True for a new record
     * @return array Field names
     */
    protected function getMissingMandatoryFields(Vtiger_Module_Model $moduleModel, array $element, array $writableFields, bool $isCreate): array
    {
        $missingFields = [];

        foreach ($moduleModel->getMandatoryFieldModels() as $fieldModel) {
            $fieldName = $fieldModel->getName();

            if (!in_array($fieldName, $writableFields, true) || !$fieldModel->isEditable()) {
                continue;
            }

            $isEmpty = !isset($element[$fieldName]) || $element[$fieldName] === '';
            $isMissing = $isCreate ? $isEmpty && !$this->hasDefaultValue($fieldModel) : array_key_exists($fieldName, $element) && $isEmpty;

            if ($isMissing) {
                $missingFields[] = $fieldName;
            }
        }

        return $missingFields;
    }

    /**
     * Adds the values a contact never sets on a new record: assignee, link to the contact and its organization,
     * source and defaults of mandatory fields left empty.
     *
     * @param Api_PortalPolicy_Model $policy      Contact policy
     * @param Vtiger_Module_Model    $moduleModel Module
     * @param array                  $element     Values sent by the contact, converted for the web service layer
     * @param Users                  $user        Technical portal user
     * @return array Complete values of the new record
     */
    protected function addCreateValues(Api_PortalPolicy_Model $policy, Vtiger_Module_Model $moduleModel, array $element, Users $user): array
    {
        $moduleName = $moduleModel->getName();
        $assigneeId = (int)Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getCurrentDefaultAssignee();
        $ownerId = $assigneeId > 0 ? $assigneeId : (int)$user->id;
        $element['assigned_user_id'] = vtws_getWebserviceEntityId($this->getOwnerModule($ownerId), $ownerId);

        if ($moduleName === 'HelpDesk') {
            $element['contact_id'] = vtws_getWebserviceEntityId('Contacts', $policy->getContactId());

            if ($policy->getAccountId() > 0) {
                $element['parent_id'] = vtws_getWebserviceEntityId('Accounts', $policy->getAccountId());
            }

            $element['from_portal'] = true;
        }

        if ($moduleModel->getField('source')) {
            $element['source'] = 'CUSTOMER PORTAL';
        }

        foreach ($moduleModel->getMandatoryFieldModels() as $fieldModel) {
            $fieldName = $fieldModel->getName();

            if ((isset($element[$fieldName]) && $element[$fieldName] !== '') || !$fieldModel->isEditable()) {
                continue;
            }

            $element[$fieldName] = $this->getMandatoryDefault($fieldModel, $moduleName);
        }

        return $element;
    }

    /**
     * Tells whether a mandatory field can be filled without a value from the contact: it has a default value,
     * or it is a picklist or checkbox, which always have a valid default (e.g. the status of a new ticket).
     *
     * @param Vtiger_Field_Model $fieldModel Mandatory field
     * @return bool True when the field gets a default value
     */
    protected function hasDefaultValue(Vtiger_Field_Model $fieldModel): bool
    {
        return (string)$fieldModel->getDefaultFieldValue() !== ''
            || in_array($fieldModel->getFieldDataType(), ['picklist', 'boolean'], true);
    }

    /**
     * Returns the default of a mandatory field the contact did not send, as the previous portal API did.
     *
     * @param Vtiger_Field_Model $fieldModel Mandatory field
     * @param string             $moduleName Module name
     * @return mixed Default value in the web service format
     */
    protected function getMandatoryDefault(Vtiger_Field_Model $fieldModel, string $moduleName): mixed
    {
        $value = Vtiger_Util_Helper::fillMandatoryFields($fieldModel->getName(), $moduleName);

        if ($fieldModel->getFieldDataType() === 'reference' && (int)$value > 0) {
            return vtws_getWebserviceEntityId(Vtiger_Functions::getCRMRecordType((int)$value), (int)$value);
        }

        return $value;
    }

    /**
     * Returns the module of an assignee id: Users or Groups.
     *
     * @param int $ownerId User or group id
     * @return string Users or Groups
     */
    protected function getOwnerModule(int $ownerId): string
    {
        return vtws_getOwnerType($ownerId) ?: 'Users';
    }


    /**
     * Returns the error of a value the contact sent, or null when the value can be saved.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param Vtiger_Field_Model     $fieldModel Writable field
     * @param mixed                  $value      Value sent by the contact
     * @return string|null Translation key of the error, e.g. LBL_FIELD_INVALID_NUMBER
     */
    protected function getInputErrorKey(Api_PortalPolicy_Model $policy, Vtiger_Field_Model $fieldModel, mixed $value): ?string
    {
        $type = $fieldModel->getFieldDataType();

        if (!Api_RecordData_Helper::isWritableField($fieldModel)) {
            return 'LBL_FIELD_NOT_EDITABLE';
        }

        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if ($type === 'multipicklist') {
            foreach ((array)$value as $item) {
                if (!$this->isPicklistValue($fieldModel, $item)) {
                    return 'LBL_FIELD_INVALID_OPTION';
                }
            }

            return null;
        }

        if ($type === 'currency' && is_array($value)) {
            $value = $value['amount'] ?? null;
        }

        if (!is_scalar($value)) {
            return 'LBL_FIELD_INVALID';
        }

        // A file is sent as an uploaded file (multipart files[0]), never as a value.
        if ($type === 'documentsFileUpload') {
            return 'LBL_FIELD_NOT_EDITABLE';
        }

        $isValid = match ($type) {
            'picklist' => $this->isPicklistValue($fieldModel, $value),
            'integer' => is_numeric($value) && (int)$value == $value,
            'double', 'currency', 'percentage' => is_numeric($value),
            'date' => $this->isDate((string)$value),
            'reference' => $this->isReferenceAvailable($policy, $fieldModel, (int)$value),
            default => true,
        };

        if ($isValid) {
            return null;
        }

        return match ($type) {
            'picklist' => 'LBL_FIELD_INVALID_OPTION',
            'integer', 'double', 'currency', 'percentage' => 'LBL_FIELD_INVALID_NUMBER',
            'date' => 'LBL_FIELD_INVALID_DATE',
            'reference' => 'LBL_FIELD_INVALID_REFERENCE',
            default => 'LBL_FIELD_INVALID',
        };
    }

    /**
     * Converts a value checked by getInputErrorKey() to the web service format.
     *
     * @param Vtiger_Field_Model $fieldModel Writable field
     * @param mixed              $value      Valid value sent by the contact
     * @return mixed Value for vtws_create() / vtws_revise()
     */
    protected function convertInputValue(Vtiger_Field_Model $fieldModel, mixed $value): mixed
    {
        $type = $fieldModel->getFieldDataType();

        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        if ($type === 'currency' && is_array($value)) {
            $value = $value['amount'];
        }

        return match ($type) {
            'multipicklist' => implode(self::MULTI_VALUE_SEPARATOR, array_map('strval', (array)$value)),
            'picklist' => (string)$value,
            'boolean' => in_array($value, [true, 1, '1', 'true', 'on'], true) ? 1 : 0,
            'integer' => (int)$value,
            'double', 'currency', 'percentage' => $value + 0,
            'date' => (string)$value,
            'reference' => vtws_getWebserviceEntityId((string)Vtiger_Functions::getCRMRecordType((int)$value), (int)$value),
            // The web service layer does not purify input like Vtiger_Request does in the web UI; rich text
            // keeps only the markup HTML Purifier allows, exactly as when a CRM user saves it.
            default => vtlib_purify((string)$value),
        };
    }

    /**
     * Tells whether a value is one of the picklist values of the field.
     *
     * @param Vtiger_Field_Model $fieldModel Picklist field
     * @param mixed              $value      Value sent by the contact
     * @return bool True for a known value
     */
    protected function isPicklistValue(Vtiger_Field_Model $fieldModel, mixed $value): bool
    {
        $values = array_map(fn($item) => decode_html((string)$item), array_keys((array)$fieldModel->getPicklistValues()));

        return is_scalar($value) && in_array((string)$value, $values, true);
    }

    /**
     * Tells whether a value is a valid calendar date in the format YYYY-MM-DD.
     *
     * @param string $value Value sent by the contact
     * @return bool True for a valid date
     */
    protected function isDate(string $value): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * Tells whether a reference points to a record of an allowed module that the contact may see.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param Vtiger_Field_Model     $fieldModel Reference field
     * @param int                    $recordId   Referenced record id
     * @return bool True for an available record
     */
    protected function isReferenceAvailable(Api_PortalPolicy_Model $policy, Vtiger_Field_Model $fieldModel, int $recordId): bool
    {
        $moduleName = $recordId > 0 ? (string)Vtiger_Functions::getCRMRecordType($recordId) : '';

        return in_array($moduleName, (array)$fieldModel->getReferenceList(), true) && $policy->isRecordAccessible($recordId, $moduleName);
    }
}
