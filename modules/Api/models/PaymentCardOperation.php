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
 * Tells whether an invoice or a sales order of the contact can be paid by card (Api_PaymentCard_Model), with the
 * amount and, for a sales order, its invoice.
 */
class Api_PaymentCardOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.payments.card';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Tells whether an invoice or a sales order visible to the signed-in contact can be paid by card through portal.payments.start: available, the reason when it cannot (disabled, paid, invoiced, subscription, currency), the amount to pay, the invoice of a sales order and the card subscription of a recurring sales order.';
    }

    /**
     * Returns the input schema: module and record id.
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
                'available' => ['type' => 'boolean'],
                'reason' => ['type' => 'string', 'description' => 'Empty when available, otherwise disabled, paid, invoiced, subscription or currency'],
                'amount' => ['type' => 'object', 'description' => 'Amount to pay {amount, currency}'],
                'invoice' => ['type' => 'object', 'nullable' => true, 'description' => 'Invoice of a sales order {id, label, number}, visible to the contact'],
                'subscription' => ['type' => 'object', 'nullable' => true, 'description' => 'Card subscription of a recurring sales order {available, reason, frequency, regular_amount, status, next_payment, manage_available, ends_on} (portal.subscriptions.start and .manage), null for other documents'],
            ],
        ];
    }

    /**
     * Checks access to the document and returns its card payment state.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Card payment state
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = (string)$params['module'];
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $document = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
        $card = Api_PaymentCard_Model::getInstance();
        $reason = $card->getUnavailableReason($document);
        $invoiceId = 'SalesOrder' === $moduleName ? Invoice_Record_Model::fetchSalesOrderInvoiceId($recordId) : 0;

        return [
            'available' => '' === $reason,
            'reason' => $reason,
            'amount' => [
                'amount' => $card->getAmountToPay($document),
                'currency' => Api_RecordData_Helper::getRecordCurrencyCode($document->getModule(), $document->get('currency_id')),
            ],
            'invoice' => $policy->isRecordAccessible($invoiceId, 'Invoice') ? $card->getInvoiceReference($invoiceId) : null,
            'subscription' => 'SalesOrder' === $moduleName ? Api_CardSubscription_Model::getInstance()->getOffer($document) : null,
        ];
    }
}
