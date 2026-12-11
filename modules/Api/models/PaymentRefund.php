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
 * Refunds of card payments recorded from the gateway (table df_api_payment_refunds). A refund id is inserted once
 * (unique key), so a refund reported again by the gateway never records a second outgoing payment.
 */
class Api_PaymentRefund_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_api_payment_refunds';
    protected string $tableId = 'id';

    /**
     * Returns the configured table of refunds.
     *
     * @return self Table model
     */
    protected function getPaymentRefundTable(): self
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
     * Claims a refund of the gateway for recording. Only the first call for a refund id succeeds.
     *
     * @param string $refundId  Refund id of the gateway (re_...)
     * @param int    $sessionId Payment session of the refunded payment
     * @param float  $amount    Refunded amount
     * @param string $currency  ISO 4217 code
     * @return int Refund row id, 0 when the refund was already claimed
     */
    public function claimRefund(string $refundId, int $sessionId, float $amount, string $currency): int
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'INSERT IGNORE INTO ' . $this->table . ' (refund_id, session_id, amount, currency, created_at) VALUES (?, ?, ?, ?, ?)',
            [$refundId, $sessionId, $amount, $currency, gmdate('Y-m-d H:i:s')]
        );

        return 1 === (int)$db->getAffectedRowCount($result) ? (int)$db->getLastInsertID() : 0;
    }

    /**
     * Stores the outgoing payment recorded for a refund.
     *
     * @param int $id        Refund row id
     * @param int $paymentId Outgoing payment record
     * @return void
     */
    public function savePayment(int $id, int $paymentId): void
    {
        $this->getPaymentRefundTable()->updateData(['payment_id' => $paymentId], ['id' => $id]);
    }
}
