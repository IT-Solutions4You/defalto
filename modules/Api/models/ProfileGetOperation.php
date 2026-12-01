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
 * Returns the profile of the signed-in contact and of its organization with the fields enabled for the portal.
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
        return 'Returns the signed-in contact and its organization with the fields enabled for the portal.';
    }

    /**
     * Returns the output schema: contact and organization records.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'contact' => $this->getRecordSchema(),
                'organization' => $this->getRecordSchema() + ['nullable' => true],
            ],
        ];
    }

    /**
     * Returns the contact and its organization. Without the Contacts or Accounts module in the portal
     * settings only the name of the record is returned.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array ['contact' => record data, 'organization' => record data or null]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $accountId = $policy->getAccountId();

        return [
            'contact' => $this->getProfileRecord($policy, $policy->getContactId(), 'Contacts'),
            'organization' => $accountId > 0 ? $this->getProfileRecord($policy, $accountId, 'Accounts') : null,
        ];
    }

    /**
     * Returns a profile record with the fields enabled for the portal.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param int                    $recordId   Contact or organization id
     * @param string                 $moduleName Contacts or Accounts
     * @return array Record data
     */
    protected function getProfileRecord(Api_PortalPolicy_Model $policy, int $recordId, string $moduleName): array
    {
        return Api_RecordData_Helper::getRecordData(
            Vtiger_Record_Model::getInstanceById($recordId, $moduleName),
            $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_VIEW)
        );
    }
}
