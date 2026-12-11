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
 * Paid invoices of Stripe subscriptions recorded in the CRM (table df_api_subscription_invoices). A Stripe invoice is
 * inserted once (unique key), so a payment confirmed by the return page and by repeated webhooks creates one CRM
 * invoice and one incoming payment.
 */
class Api_SubscriptionInvoice_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_api_subscription_invoices';
    protected string $tableId = 'id';

    /**
     * Returns the configured table of subscription invoices.
     *
     * @return self Table model
     */
    protected function getSubscriptionInvoiceTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Returns an instance with the database connection.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * Claims a paid Stripe invoice for recording. Only the first call for an invoice id succeeds.
     *
     * @param int    $subscriptionRowId Row of df_api_subscriptions
     * @param string $stripeInvoiceId   Invoice id of Stripe (in_...)
     * @param string $transactionId     PaymentIntent of the payment
     * @param float  $amount            Paid amount
     * @param string $currency          ISO 4217 code
     * @return int Row id, 0 when the invoice was already claimed
     */
    public function claimInvoice(int $subscriptionRowId, string $stripeInvoiceId, string $transactionId, float $amount, string $currency): int
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'INSERT IGNORE INTO ' . $this->table . ' (subscription_row_id, stripe_invoice_id, transaction_id, amount, currency, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$subscriptionRowId, $stripeInvoiceId, $transactionId, $amount, $currency, gmdate('Y-m-d H:i:s')]
        );

        return 1 === (int)$db->getAffectedRowCount($result) ? (int)$db->getLastInsertID() : 0;
    }

    /**
     * Stores the CRM invoice and the incoming payment recorded for a Stripe invoice.
     *
     * @param int $id        Row id
     * @param int $invoiceId CRM invoice
     * @param int $paymentId Incoming payment
     * @return void
     */
    public function saveRecords(int $id, int $invoiceId, int $paymentId): void
    {
        $this->getSubscriptionInvoiceTable()->updateData(['invoice_id' => $invoiceId, 'payment_id' => $paymentId], ['id' => $id]);
    }

    /**
     * Returns a recorded invoice by the PaymentIntent of its payment.
     *
     * @param string $transactionId PaymentIntent (pi_...)
     * @return array|null Row
     */
    public function getInvoiceByTransactionId(string $transactionId): ?array
    {
        return $this->getSubscriptionInvoiceTable()->selectData([], ['transaction_id' => $transactionId]);
    }

    /**
     * Returns the CRM invoice recorded first for a subscription.
     *
     * @param int $subscriptionRowId Row of df_api_subscriptions
     * @return int Invoice id, 0 when none was recorded yet
     */
    public function getFirstInvoiceId(int $subscriptionRowId): int
    {
        $db = $this->getDB();
        $result = $db->pquery('SELECT invoice_id FROM ' . $this->table . ' WHERE subscription_row_id = ? AND invoice_id IS NOT NULL ORDER BY id LIMIT 1', [$subscriptionRowId]);

        return $db->num_rows($result) ? (int)$db->query_result($result, 0, 'invoice_id') : 0;
    }
}
