<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

require_once 'include/Webservices/WebServiceError.php';
require_once 'include/Webservices/WebServiceErrorCode.php';

/**
 * Lead conversion used by the webservice operation convertlead. vtws_convertlead() creates the records as an
 * administrator, therefore everything the request may influence is checked here for the session user first.
 */
class Leads_Webservice_Model
{
    public const MODULE_NAME = 'Leads';

    /** Modules a lead is converted to, in the order of creation. */
    public const TARGET_MODULES = ['Accounts', 'Contacts', 'Potentials'];

    /** Modules that receive the related records of the lead when the request does not name one, by priority. */
    public const TRANSFER_MODULES = ['Potentials', 'Contacts', 'Accounts'];

    /** Keys of an entity that are not field values. */
    public const ENTITY_KEYS = ['create', 'name', 'source'];

    /**
     * Returns a new instance of the webservice model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Converts a lead into the requested records.
     *
     * @param array $element ['leadId' => string, 'assignedTo' => string, 'transferRelatedRecordsTo' => string,
     *     'entities' => [module => ['create' => bool, field name => value]]]. Only leadId and entities are required.
     * @param Users $user Session user.
     * @return array<string, string> Module name => webservice id of the created or reused record.
     * @throws Exception On access, parameter or save errors.
     */
    public function convertLead(array $element, $user): array
    {
        $leadId = $this->getText($element['leadId'] ?? '');
        $record = $this->getLead($leadId);
        $assignedTo = $this->getText($element['assignedTo'] ?? '') ?: vtws_getWebserviceEntityId('Users', $user->id);
        $entities = $this->getEntities($element['entities'] ?? [], $record);

        foreach ($entities as $moduleName => $entity) {
            $this->checkEntity($moduleName, $entity, $assignedTo, $user);
        }

        $images = $record->getImageDetails();
        $result = vtws_convertlead([
            'leadId' => $leadId,
            'assignedTo' => $assignedTo,
            'transferRelatedRecordsTo' => $this->getTransferModule($this->getText($element['transferRelatedRecordsTo'] ?? ''), $entities),
            'imageAttachmentId' => $images[0]['id'] ?? '',
            'entities' => $entities,
        ], $user);

        if (empty($result)) {
            throw new WebServiceException(WebServiceErrorCode::$INTERNALERROR, 'The lead was not converted.');
        }

        return $result;
    }

    /**
     * Returns the lead when the session user may convert it.
     *
     * @param string $leadId Webservice id of the lead.
     * @return Vtiger_Record_Model
     * @throws WebServiceException When the record is not a lead or the user may not convert it.
     */
    protected function getLead(string $leadId): Vtiger_Record_Model
    {
        [$recordId, $moduleName] = Core_Webservice_Helper::getRecordInfo($leadId);

        if (self::MODULE_NAME !== $moduleName) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'The record is not a lead.');
        }

        foreach (['ConvertLead', 'EditView'] as $action) {
            if (!Users_Privileges_Model::isPermitted(self::MODULE_NAME, $action, $recordId)) {
                throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to convert this lead.');
            }
        }

        return Vtiger_Record_Model::getInstanceById($recordId, self::MODULE_NAME);
    }

    /**
     * Returns the records to create. The module is taken from the key, never from the submitted "name". An organization
     * without a name (neither submitted nor on the lead) is left out, as in the Convert Lead window.
     *
     * @param mixed $input Submitted entities.
     * @param Vtiger_Record_Model $record Converted lead.
     * @return array<string, array> Module name => values for vtws_convertlead().
     * @throws WebServiceException When neither an organization nor a contact would be created.
     */
    protected function getEntities(mixed $input, Vtiger_Record_Model $record): array
    {
        $input = is_array($input) ? $input : [];
        $entities = [];

        foreach (self::TARGET_MODULES as $moduleName) {
            $entity = $input[$moduleName] ?? [];

            if (!is_array($entity) || empty($entity['create'])) {
                continue;
            }

            $entities[$moduleName] = array_merge(
                array_diff_key($entity, array_flip(self::ENTITY_KEYS)),
                ['create' => true, 'name' => $moduleName]
            );
        }

        if (isset($entities['Accounts']) && empty($entities['Accounts']['accountname'])) {
            $leadField = (string)$record->getConvertLeadMappedField('accountname', 'Accounts');
            $accountName = '' === $leadField ? '' : trim(decode_html((string)$record->get($leadField)));

            if ('' === $accountName) {
                unset($entities['Accounts']);
            } else {
                $entities['Accounts']['accountname'] = $accountName;
            }
        }

        if (!isset($entities['Accounts']) && !isset($entities['Contacts'])) {
            throw new WebServiceException(
                WebServiceErrorCode::$INVALIDPARAMETER,
                'A lead is converted to a contact or an organization with a name (accountname). Nothing was converted.'
            );
        }

        return $entities;
    }

    /**
     * Checks that the session user may create the record, assign it to the owner and set the submitted fields.
     *
     * @param string $moduleName Module of the created record.
     * @param array $entity Values from getEntities().
     * @param string $assignedTo Webservice id of the owner.
     * @param Users $user Session user.
     * @return void
     * @throws WebServiceException When the module, the owner or a field is not allowed.
     */
    protected function checkEntity(string $moduleName, array $entity, string $assignedTo, $user): void
    {
        if (!vtlib_isModuleActive($moduleName) || !Users_Privileges_Model::isPermitted($moduleName, 'CreateView')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, sprintf('You are not allowed to create records in %s.', $moduleName));
        }

        $meta = vtws_getModuleHandlerFromName($moduleName, $user)->getMeta();

        if (!preg_match('/^\d+x\d+$/', $assignedTo) || !$meta->hasOwnerAssignPrivilege($assignedTo)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to assign records to the given user or group.');
        }

        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $referenceFields = $meta->getReferenceFieldDetails();
        $ownerFields = (array)$meta->getOwnerFields();

        foreach (array_diff_key($entity, array_flip(self::ENTITY_KEYS)) as $fieldName => $value) {
            $fieldModel = $moduleModel->getField($fieldName);

            if ('assigned_user_id' === $fieldName || !$fieldModel || !$fieldModel->isEditable() || !$fieldModel->getPermissions('readwrite')) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, sprintf('Field %s of %s cannot be set.', $fieldName, $moduleName));
            }

            if (is_array($value)) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, sprintf('Field %s of %s must be a single value.', $fieldName, $moduleName));
            }

            if (empty($value)) {
                continue;
            }

            if (in_array($fieldName, $ownerFields, true) && !$meta->hasOwnerAssignPrivilege((string)$value)) {
                throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, sprintf('You are not allowed to set %s to the given user or group.', $fieldName));
            }

            if (isset($referenceFields[$fieldName])) {
                $this->checkReference($fieldName, (string)$value, $meta);
            }
        }
    }

    /**
     * Checks that the session user may use the referenced user or view the referenced record.
     *
     * @param string $fieldName Reference field.
     * @param string $webserviceId Submitted webservice id.
     * @param EntityMeta $meta Metadata of the created module for the session user.
     * @return void
     * @throws WebServiceException When the reference is malformed or not allowed.
     */
    protected function checkReference(string $fieldName, string $webserviceId, EntityMeta $meta): void
    {
        if (!preg_match('/^\d+x\d+$/', $webserviceId)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, sprintf('Field %s needs a record ID.', $fieldName));
        }

        $referencedModule = VtigerWebserviceObject::fromId(PearDatabase::getInstance(), vtws_getIdComponents($webserviceId)[0])->getEntityName();

        if ('Users' === $referencedModule) {
            if (!$meta->hasAssignPrivilege($webserviceId)) {
                throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, sprintf('You are not allowed to set %s to the given user.', $fieldName));
            }
        } elseif ('Currency' !== $referencedModule) {
            Core_Webservice_Helper::getRecordInfo($webserviceId);
        }
    }

    /**
     * Returns the module whose new record receives the related records of the lead.
     *
     * @param string $moduleName Requested module, empty for the default.
     * @param array $entities Records to create by module name.
     * @return string
     * @throws WebServiceException When no record of the requested module is created.
     */
    protected function getTransferModule(string $moduleName, array $entities): string
    {
        if ('' === $moduleName) {
            return (string)current(array_intersect(self::TRANSFER_MODULES, array_keys($entities)));
        }

        if (!isset($entities[$moduleName])) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'transferRelatedRecordsTo must be one of the created modules.');
        }

        return $moduleName;
    }

    /**
     * Returns a submitted scalar as trimmed text; anything else is empty.
     *
     * @param mixed $value Submitted value.
     * @return string
     */
    protected function getText(mixed $value): string
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }
}
