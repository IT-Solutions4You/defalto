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
 * Starts a card subscription of a recurring sales order of the contact on the Stripe payment page
 * (Api_CardSubscription_Model).
 */
class Api_SubscriptionStartOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.subscriptions.start';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Starts a card subscription of a recurring sales order visible to the signed-in contact (portal.payments.card reports subscription.available) and returns the address of the Stripe payment page. Stripe then charges the card in the frequency of the order; each payment becomes an invoice of the order with a received payment. The customer returns to index.php?module=Core&view=PaymentResult&payment=<reference> under the portal address of the CRM (with canceled=1 when the page was left); the reference is checked by portal.payments.status.';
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
                'redirect_url' => ['type' => 'string', 'description' => 'Payment page of the gateway'],
                'reference' => ['type' => 'string', 'description' => 'Reference for portal.payments.status'],
            ],
        ];
    }

    /**
     * Checks access to the sales order and starts the subscription.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Payment page and reference
     * @throws Exception ACCESS_DENIED, NOT_FOUND, VALIDATION_FAILED or the gateway error
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, 'SalesOrder', Core_RecordScope_Model::ACTION_VIEW);

        return Api_CardSubscription_Model::getInstance()->start(
            Vtiger_Record_Model::getInstanceById($recordId, 'SalesOrder'),
            $policy->getContactId(),
            $context->getLanguage()
        );
    }
}
