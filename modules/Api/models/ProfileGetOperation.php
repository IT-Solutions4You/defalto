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
 * Returns the profile of the signed-in contact (fields enabled for the portal, which of them the contact may change)
 * and its organization (read only).
 */
class Api_ProfileGetOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.profile.get';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the fields of the signed-in contact enabled for the portal with their values and whether the contact may change them, and the organization of the contact (read only).';
    }

    /**
     * Returns the output schema: contact fields and organization.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'fields' => ['type' => 'array', 'description' => 'Contact fields {name, label, type, block, editable, mandatory, options [{value, label}], value}; the e-mail (user name) is never editable'],
                'account' => ['type' => 'object', 'nullable' => true, 'description' => 'Organization {name, fields: [{label, value (display text)}]}, null without an organization'],
            ],
        ];
    }

    /**
     * Returns the contact fields and the organization of the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array ['fields' => list, 'account' => organization or null]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $contactId = $policy->getContactId();
        $contactModel = Vtiger_Record_Model::getInstanceById($contactId, 'Contacts');
        $visibleFields = $policy->getProfileFieldNames('Contacts', Core_RecordScope_Model::ACTION_VIEW);
        $values = Api_RecordData_Helper::getRecordValues($contactModel, $visibleFields);
        $editableFields = $policy->getProfileFieldNames('Contacts', Core_RecordScope_Model::ACTION_EDIT);
        $fields = [];

        foreach ($visibleFields as $fieldName) {
            $fieldModel = $contactModel->getModule()->getField($fieldName);
            // portal.reference.search serves portal modules only, so the profile never offers choosing a record.
            $isEditable = in_array($fieldName, $editableFields, true) && Api_RecordData_Helper::getApiType($fieldModel) !== 'reference';
            $description = Api_RecordData_Helper::getFieldDescription($fieldModel, $isEditable, false);
            $fields[] = [
                'name' => $description['name'],
                'label' => $description['label'],
                'type' => $description['type'],
                'block' => $description['block'],
                'editable' => $description['editable'],
                'mandatory' => $description['mandatory'],
                'options' => $description['options'],
                'value' => $values[$fieldName] ?? null,
            ];
        }

        return ['fields' => $fields, 'account' => $this->getAccount($policy)];
    }

    /**
     * Returns the organization of the contact with the fields enabled for the portal as display texts.
     *
     * @param Api_PortalPolicy_Model $policy Contact policy
     * @return array|null ['name', 'fields' => [['label', 'value'], ...]], null without an organization
     */
    protected function getAccount(Api_PortalPolicy_Model $policy): ?array
    {
        $accountId = $policy->getAccountId();

        if ($accountId < 1) {
            return null;
        }

        $accountModel = Vtiger_Record_Model::getInstanceById($accountId, 'Accounts');
        $fields = [];

        foreach ($policy->getProfileFieldNames('Accounts', Core_RecordScope_Model::ACTION_VIEW) as $fieldName) {
            $fieldModel = $accountModel->getModule()->getField($fieldName);
            $value = $accountModel->get($fieldName);
            $display = $value === null || $value === '' ? '' : $fieldModel->getDisplayValue($value, $accountId, $accountModel);
            $fields[] = [
                'label' => decode_html(vtranslate($fieldModel->get('label'), 'Accounts')),
                'value' => Api_RecordData_Helper::convertToText((string)$display),
            ];
        }

        return ['name' => $this->getRecordLabel($accountId), 'fields' => $fields];
    }
}
