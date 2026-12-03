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
include_once 'include/Webservices/Revise.php';

/**
 * Changes the profile fields of the signed-in contact that Settings → Customer Portal marks editable. Values are
 * checked and converted like in portal.records.save; the e-mail (portal user name) can never be changed.
 */
class Api_ProfileUpdateOperation_Model extends Api_RecordSaveOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.profile.update';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Changes the editable profile fields of the signed-in contact (editable: true in portal.profile.get). All invalid fields are reported at once in error.details.fields.';
    }

    /**
     * Returns the input schema: field values.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['values'],
            'properties' => [
                'values' => ['type' => 'object', 'description' => 'Field name => value'],
            ],
        ];
    }

    /**
     * Returns the output schema: the contact summary as after sign-in.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['contact' => ['type' => 'object', 'description' => 'id, firstname, lastname, email, account']]];
    }

    /**
     * Checks the values and updates the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['contact' => contact summary]
     * @throws Exception ACCESS_DENIED when the profile is not editable, VALIDATION_FAILED with details.fields
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $contactId = $policy->getContactId();
        $writableFields = $policy->getProfileFieldNames('Contacts', Core_RecordScope_Model::ACTION_EDIT);

        if (empty($writableFields)) {
            throw new Exception('LBL_ERROR_ACCESS_DENIED', Core_OperationError_Helper::ACCESS_DENIED);
        }

        $moduleModel = Vtiger_Module_Model::getInstance('Contacts');
        $element = $this->getCheckedValues($context, $policy, $moduleModel, $params['values'], $writableFields, false);

        if (!empty($element)) {
            $element['id'] = vtws_getWebserviceEntityId('Contacts', $contactId);
            vtws_revise($element, $context->getUser());
        }

        return ['contact' => Api_RecordData_Helper::getContactSummary($contactId)];
    }
}
