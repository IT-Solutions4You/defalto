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
    /** Field types the portal can write in this version. */
    protected const WRITABLE_TYPES = [
        'string', 'text', 'email', 'phone', 'url', 'picklist', 'multipicklist', 'boolean', 'integer', 'double',
        'currency', 'percentage', 'date', 'reference', 'salutation', 'CKEditor',
    ];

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
        return 'Creates a record (without id) or updates a record (with id) of a portal module. Only fields writable according to portal.module.describe are accepted; dates use YYYY-MM-DD, references the record id.';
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
     * Returns the input schema: module, optional record id and field values.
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
                'id' => $this->getRecordIdSchema() + ['description' => 'Record id to update; omit to create a record'],
                'values' => ['type' => 'object', 'description' => 'Field name => value'],
            ],
        ];
    }

    /**
     * Returns the output schema: the saved record.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['record' => $this->getRecordSchema()]];
    }

    /**
     * Validates the values against the contact policy and creates or updates the record.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['record' => saved record data]
     * @throws Exception ACCESS_DENIED, NOT_FOUND or VALIDATION_FAILED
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
        $element = [];

        foreach ($params['values'] as $fieldName => $value) {
            if (!in_array($fieldName, $writableFields, true)) {
                throw new Exception('values.' . $fieldName . ' is not writable', Core_OperationError_Helper::VALIDATION_FAILED);
            }

            $element[$fieldName] = $this->convertInputValue($policy, $moduleModel->getField($fieldName), $value);
        }

        $user = $context->getUser();

        if ($isCreate) {
            $element = $this->addCreateValues($policy, $moduleModel, $element, $writableFields, $user);
            $result = vtws_create($moduleName, $element, $user);
            $recordId = (int)vtws_getIdComponents($result['id'])[1];
            $policy->saveContactRelation($recordId, $moduleName);
        } elseif (!empty($element)) {
            $element['id'] = vtws_getWebserviceEntityId($moduleName, $recordId);
            vtws_revise($element, $user);
        }

        return [
            'record' => Api_RecordData_Helper::getRecordData(
                Vtiger_Record_Model::getInstanceById($recordId, $moduleName),
                $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_VIEW)
            ),
        ];
    }

    /**
     * Adds the values a contact never sets on a new record: assignee, link to the contact and its organization,
     * source and defaults of mandatory fields the contact cannot write.
     *
     * @param Api_PortalPolicy_Model $policy         Contact policy
     * @param Vtiger_Module_Model    $moduleModel    Module
     * @param array                  $element        Values sent by the contact, converted for the web service layer
     * @param array                  $writableFields Fields the contact may write
     * @param Users                  $user           Technical portal user
     * @return array Complete values of the new record
     * @throws Exception VALIDATION_FAILED for a missing mandatory field the contact must fill
     */
    protected function addCreateValues(Api_PortalPolicy_Model $policy, Vtiger_Module_Model $moduleModel, array $element, array $writableFields, Users $user): array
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

            if (in_array($fieldName, $writableFields, true) && !$this->hasDefaultValue($fieldModel)) {
                throw new Exception('values.' . $fieldName . ' is required', Core_OperationError_Helper::VALIDATION_FAILED);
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
     * Validates one value sent by the contact and converts it to the web service format.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param Vtiger_Field_Model     $fieldModel Field
     * @param mixed                  $value      Value sent by the contact
     * @return mixed Converted value
     * @throws Exception VALIDATION_FAILED for an unsupported type or an invalid value
     */
    protected function convertInputValue(Api_PortalPolicy_Model $policy, Vtiger_Field_Model $fieldModel, mixed $value): mixed
    {
        $fieldName = $fieldModel->getName();
        $type = $fieldModel->getFieldDataType();

        if (!in_array($type, self::WRITABLE_TYPES, true)) {
            $this->throwInvalid($fieldName, 'cannot be written through the API');
        }

        if ($value === null || $value === '') {
            return '';
        }

        if ($type === 'multipicklist') {
            if (!is_array($value)) {
                $this->throwInvalid($fieldName, 'must be a list of values');
            }

            foreach ($value as $item) {
                $this->checkPicklistValue($fieldModel, $item);
            }

            return implode(self::MULTI_VALUE_SEPARATOR, $value);
        }

        if (!is_scalar($value)) {
            $this->throwInvalid($fieldName, 'must be a single value');
        }

        return match ($type) {
            'picklist' => $this->checkPicklistValue($fieldModel, $value),
            'boolean' => in_array($value, [true, 1, '1', 'true', 'on'], true) ? 1 : 0,
            'integer' => is_numeric($value) && (int)$value == $value ? (int)$value : $this->throwInvalid($fieldName, 'must be an integer'),
            'double', 'currency', 'percentage' => is_numeric($value) ? $value + 0 : $this->throwInvalid($fieldName, 'must be a number'),
            'date' => Core_OperationSchema_Helper::validate(
                ['type' => 'object', 'properties' => [$fieldName => ['type' => 'string', 'format' => 'date']]],
                [$fieldName => (string)$value]
            )[$fieldName],
            'reference' => $this->convertReference($policy, $fieldModel, (int)$value),
            // The web service layer does not purify input like Vtiger_Request does in the web UI; rich text
            // keeps only the markup HTML Purifier allows, exactly as when a CRM user saves it.
            default => vtlib_purify((string)$value),
        };
    }

    /**
     * Checks a picklist value against the values available to the technical user.
     *
     * @param Vtiger_Field_Model $fieldModel Picklist field
     * @param mixed              $value      Value sent by the contact
     * @return string Valid value
     * @throws Exception VALIDATION_FAILED for an unknown value
     */
    protected function checkPicklistValue(Vtiger_Field_Model $fieldModel, mixed $value): string
    {
        $values = array_map(fn($item) => decode_html((string)$item), array_keys((array)$fieldModel->getPicklistValues()));

        if (!is_scalar($value) || !in_array((string)$value, $values, true)) {
            $this->throwInvalid($fieldModel->getName(), 'has an unknown value');
        }

        return (string)$value;
    }

    /**
     * Checks that a referenced record is allowed for the field and visible to the contact.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param Vtiger_Field_Model     $fieldModel Reference field
     * @param int                    $recordId   Referenced record id
     * @return string Web service id of the record
     * @throws Exception VALIDATION_FAILED for a record of another module or outside the contact scope
     */
    protected function convertReference(Api_PortalPolicy_Model $policy, Vtiger_Field_Model $fieldModel, int $recordId): string
    {
        $moduleName = $recordId > 0 ? (string)Vtiger_Functions::getCRMRecordType($recordId) : '';

        if (!in_array($moduleName, (array)$fieldModel->getReferenceList(), true) || !$policy->isRecordAccessible($recordId, $moduleName)) {
            $this->throwInvalid($fieldModel->getName(), 'refers to an unavailable record');
        }

        return vtws_getWebserviceEntityId($moduleName, $recordId);
    }

    /**
     * Throws the validation error of one value.
     *
     * @param string $fieldName Field name
     * @param string $message   What is wrong with the value
     * @return never
     * @throws Exception VALIDATION_FAILED
     */
    protected function throwInvalid(string $fieldName, string $message): never
    {
        throw new Exception('values.' . $fieldName . ' ' . $message, Core_OperationError_Helper::VALIDATION_FAILED);
    }
}
