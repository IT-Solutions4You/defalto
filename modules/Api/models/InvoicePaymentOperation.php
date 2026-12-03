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
 * Returns the payment state of an invoice of the contact from the amounts Defalto keeps on the invoice
 * (grand_total, received, balance) in the invoice currency. The list of payments stays empty until the payment
 * modules are part of Defalto.
 */
class Api_InvoicePaymentOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.invoices.payment';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the payment state of an invoice visible to the signed-in contact: total, paid amount, balance, status (paid, partial, unpaid), due date and whether it is overdue.';
    }

    /**
     * Returns the input schema: invoice id.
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
     * Returns the output schema: amounts and state.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'total' => ['type' => 'object', 'description' => '{amount, currency}'],
                'paid' => ['type' => 'object', 'description' => '{amount, currency}'],
                'balance' => ['type' => 'object', 'description' => '{amount, currency}'],
                'status' => ['type' => 'string', 'enum' => ['paid', 'partial', 'unpaid']],
                'due_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                'overdue' => ['type' => 'boolean'],
                'payments' => ['type' => 'array', 'description' => 'Payments {date, amount: {amount, currency}, method}'],
            ],
        ];
    }

    /**
     * Checks access to the invoice and returns its payment state.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Payment state
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $invoiceId = (int)$params['id'];
        $policy->checkRecordAccess($invoiceId, 'Invoice', Core_RecordScope_Model::ACTION_VIEW);
        $invoiceModel = Vtiger_Record_Model::getInstanceById($invoiceId, 'Invoice');
        $currency = Api_RecordData_Helper::getRecordCurrencyCode($invoiceModel->getModule(), $invoiceModel->get('currency_id'));
        $total = (float)$invoiceModel->get('grand_total');
        $paid = (float)$invoiceModel->get('received');
        $balance = (float)$invoiceModel->get('balance');
        $dueDate = substr((string)$invoiceModel->get('duedate'), 0, 10);
        $dueDate = $dueDate === '' || $dueDate === '0000-00-00' ? null : $dueDate;

        return [
            'total' => ['amount' => $total, 'currency' => $currency],
            'paid' => ['amount' => $paid, 'currency' => $currency],
            'balance' => ['amount' => $balance, 'currency' => $currency],
            'status' => $this->getPaymentStatus($paid, $balance),
            'due_date' => $dueDate,
            // The due date is a calendar date; it is compared with today in the CRM time zone.
            'overdue' => $balance > 0 && $dueDate !== null && $dueDate < date('Y-m-d'),
            'payments' => [],
        ];
    }

    /**
     * Returns the payment status of an invoice.
     *
     * @param float $paid    Paid amount
     * @param float $balance Amount still to pay
     * @return string paid, partial or unpaid
     */
    protected function getPaymentStatus(float $paid, float $balance): string
    {
        if ($balance <= 0) {
            return 'paid';
        }

        return $paid > 0 ? 'partial' : 'unpaid';
    }
}
