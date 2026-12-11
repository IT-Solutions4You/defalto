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
 * Starts a card payment of an invoice or a sales order of the contact on the Stripe payment page.
 */
class Api_PaymentStartOperation_Model extends Api_PortalOperation_Model
{

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.payments.start';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Starts a card payment of the balance of an invoice, or of the total of a sales order, visible to the signed-in contact and returns the address of the payment page of the gateway (Stripe Checkout). A paid sales order gets an invoice with the payment. After the payment the customer returns to the portal page index.php?module=Core&view=PaymentResult&payment=<reference> under the portal address of the CRM (with canceled=1 when the payment page was left); the reference is checked by portal.payments.status.';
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
            'required' => ['module', 'id'],
            'properties' => [
                'module' => ['type' => 'string', 'enum' => array_keys(Api_PaymentCard_Model::MODULES)],
                'id' => $this->getRecordIdSchema(),
            ],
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
                'reference' => ['type' => 'string', 'description' => 'Payment reference for portal.payments.status'],
            ],
        ];
    }

    /**
     * Checks access to the document and starts the payment.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Payment page and reference
     * @throws Exception ACCESS_DENIED, NOT_FOUND, VALIDATION_FAILED or the gateway error
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = (string)$params['module'];
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);

        return Api_PaymentCard_Model::getInstance()->start(
            Vtiger_Record_Model::getInstanceById($recordId, $moduleName),
            $policy->getContactId(),
            $context->getLanguage()
        );
    }
}
