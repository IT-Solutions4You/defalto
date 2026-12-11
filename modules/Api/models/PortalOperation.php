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
 * Base of the generic customer portal operations of the Api module: portal channel only, access to the
 * contact policy and common parameter schemas.
 */
abstract class Api_PortalOperation_Model extends Core_Operation_Model
{
    /**
     * Portal operations are available only to portal contacts.
     *
     * @return array [CHANNEL_PORTAL]
     */
    public function getChannels(): array
    {
        return [self::CHANNEL_PORTAL];
    }

    /**
     * Returns the access policy of the signed-in contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @return Api_PortalPolicy_Model Policy
     * @throws Exception INTERNAL when the context has no portal policy
     */
    protected function getPolicy(Core_OperationContext_Model $context): Api_PortalPolicy_Model
    {
        $scope = $context->getRecordScope();

        if (!$scope instanceof Api_PortalPolicy_Model) {
            throw new Exception('The portal policy is missing', Core_OperationError_Helper::INTERNAL);
        }

        return $scope;
    }

    /**
     * Checks that the module is available to the contact for an action.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param string                 $moduleName Module name
     * @param string                 $action     Core_RecordScope_Model::ACTION_* constant
     * @return void
     * @throws Exception ACCESS_DENIED
     */
    protected function checkModuleAccess(Api_PortalPolicy_Model $policy, string $moduleName, string $action): void
    {
        if (!$policy->isModuleAccessible($moduleName, $action)) {
            throw new Exception('Action not allowed in module ' . $moduleName, Core_OperationError_Helper::ACCESS_DENIED);
        }
    }

    /**
     * Returns the schema of a module name parameter.
     *
     * @return array String schema
     */
    protected function getModuleSchema(): array
    {
        return ['type' => 'string', 'maxLength' => 50, 'description' => 'Module name from portal.modules.list, e.g. HelpDesk'];
    }

    /**
     * Returns the schema of a record id parameter.
     *
     * @return array Integer schema
     */
    protected function getRecordIdSchema(): array
    {
        return ['type' => 'integer', 'minimum' => 1, 'description' => 'Record id'];
    }

    /**
     * Returns the schema of a flat record returned by Api_RecordData_Helper::getRecordValues().
     *
     * @return array Object schema
     */
    protected function getRecordSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Flat record {id, field: value}: picklists as stored values, currency as {amount, currency}, '
                . 'references and owners as {id, label, module}, files as {id, name, size}, dates YYYY-MM-DD, date-times ISO 8601',
            'properties' => ['id' => ['type' => 'integer']],
        ];
    }

    /**
     * Returns the record label (the CRM record name) shown as the title of a record in the portal.
     *
     * @param int $recordId Record id
     * @return string Label
     */
    protected function getRecordLabel(int $recordId): string
    {
        return decode_html((string)Vtiger_Functions::getCRMRecordLabel($recordId));
    }
}
