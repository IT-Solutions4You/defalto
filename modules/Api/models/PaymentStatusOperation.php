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
 * Returns the state of a card payment of the contact after the return from the payment page and records the
 * payment when the gateway reports it as paid.
 */
class Api_PaymentStatusOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.payments.status';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the state of a card payment started by portal.payments.start: paid (recorded as a received payment of the invoice; a paid sales order gets an invoice), open (not paid yet or left), processing, expired or failed, with the paid record, the amount and the invoice of the payment. It also reports the first payment of a card subscription started by portal.subscriptions.start (subscription true). The state is read from the gateway, never taken from the browser.';
    }

    /**
     * Returns the input schema: payment reference.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['payment'],
            'properties' => [
                'payment' => ['type' => 'string', 'maxLength' => 32, 'description' => 'Reference from the return address'],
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
                'status' => ['type' => 'string', 'enum' => ['paid', 'open', 'processing', 'expired', 'failed']],
                'module' => ['type' => 'string'],
                'id' => ['type' => 'integer'],
                'amount' => ['type' => 'object', 'description' => '{amount, currency}'],
                'invoice' => ['type' => 'object', 'nullable' => true, 'description' => 'Invoice with the payment {id, label, number}, null before the payment'],
                'subscription' => ['type' => 'boolean', 'description' => 'True for the first payment of a card subscription (portal.subscriptions.start)'],
            ],
        ];
    }

    /**
     * Returns the payment state of the contact's payment.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Payment state
     * @throws Exception NOT_FOUND for a payment of another contact, or the gateway error
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $reference = (string)$params['payment'];
        $status = Api_PaymentCard_Model::getInstance()->getStatus($reference, $policy->getContactId())
            ?? Api_CardSubscription_Model::getInstance()->getStatus($reference, $policy->getContactId());

        if (null === $status) {
            throw new Exception('Payment not found', Core_OperationError_Helper::NOT_FOUND);
        }

        // The invoice is offered only when the contact may open it in the portal.
        if (null !== $status['invoice'] && !$policy->isRecordAccessible((int)$status['invoice']['id'], 'Invoice')) {
            $status['invoice'] = null;
        }

        return $status;
    }
}
