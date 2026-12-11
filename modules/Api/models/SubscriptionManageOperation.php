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
 * Returns the address of the Stripe customer portal for the card subscription of a sales order of the contact, where
 * the customer changes the card or cancels the subscription (Api_CardSubscription_Model::getManageUrl()).
 */
class Api_SubscriptionManageOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.subscriptions.manage';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns a short-lived address of the Stripe customer portal for the card subscription of a sales order visible to the signed-in contact (portal.payments.card reports subscription.manage_available). The customer portal links back to the order in the portal.';
    }

    /**
     * Returns the input schema.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['id'],
            'properties' => ['id' => $this->getRecordIdSchema()],
        ];
    }

    /**
     * Returns the output schema.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'redirect_url' => ['type' => 'string', 'description' => 'Stripe customer portal'],
            ],
        ];
    }

    /**
     * Checks access to the sales order and creates the customer portal session.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Customer portal address
     * @throws Exception ACCESS_DENIED, NOT_FOUND, VALIDATION_FAILED or the gateway error
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, 'SalesOrder', Core_RecordScope_Model::ACTION_VIEW);

        return ['redirect_url' => Api_CardSubscription_Model::getInstance()->getManageUrl(Vtiger_Record_Model::getInstanceById($recordId, 'SalesOrder'))];
    }
}
