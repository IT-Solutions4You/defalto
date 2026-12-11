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
 * Card payments started in the customer portal (table df_api_payment_sessions): one row per payment page of the
 * gateway, with the random reference the portal uses after the return. A row changes from open to processing only
 * once (atomic update), so a payment confirmed by both the return and the webhook is recorded once.
 */
class Api_PaymentSession_Model extends Core_DatabaseData_Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PAID = 'paid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';
    /** An open session older than this is expired (Stripe Checkout pages expire after 24 hours). */
    public const EXPIRE_HOURS = 48;
    /** Unpaid sessions are deleted after this many days; paid ones stay with their payment. */
    public const DELETE_DAYS = 90;

    protected string $table = 'df_api_payment_sessions';
    protected string $tableId = 'id';

    /**
     * Returns the configured table of payment sessions.
     *
     * @return self Table model
     */
    protected function getPaymentSessionTable(): self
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
     * Creates an open payment session.
     *
     * @param string $gateway   Gateway code, for example stripe
     * @param int    $contactId Portal contact paying
     * @param string $module    Module of the paid record
     * @param int    $recordId  Paid record
     * @param float  $amount    Amount
     * @param string $currency  ISO 4217 code
     * @param string $language  Portal language of the contact, used for the e-mail after the payment
     * @return array Session row with id and reference
     */
    public function createSession(string $gateway, int $contactId, string $module, int $recordId, float $amount, string $currency, string $language): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'reference' => bin2hex(random_bytes(16)),
            'gateway' => $gateway,
            'contact_id' => $contactId,
            'module' => $module,
            'record_id' => $recordId,
            'amount' => $amount,
            'currency' => $currency,
            'language' => $language,
            'status' => self::STATUS_OPEN,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $row['id'] = (int)$this->getPaymentSessionTable()->insertData($row);

        return $row;
    }

    /**
     * Stores the session id of the gateway.
     *
     * @param int    $id               Session row id
     * @param string $gatewaySessionId Gateway session id
     * @return void
     */
    public function saveGatewaySessionId(int $id, string $gatewaySessionId): void
    {
        $this->getPaymentSessionTable()->updateData(['gateway_session_id' => $gatewaySessionId, 'updated_at' => gmdate('Y-m-d H:i:s')], ['id' => $id]);
    }

    /**
     * Returns a session by its reference.
     *
     * @param string $reference Reference from the return address
     * @return array|null Session row
     */
    public function getSessionByReference(string $reference): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/', $reference)) {
            return null;
        }

        return $this->getPaymentSessionTable()->selectData([], ['reference' => $reference]);
    }

    /**
     * Returns a session by the session id of the gateway.
     *
     * @param string $gateway          Gateway code
     * @param string $gatewaySessionId Gateway session id
     * @return array|null Session row
     */
    public function getSessionByGatewayId(string $gateway, string $gatewaySessionId): ?array
    {
        return $this->getPaymentSessionTable()->selectData([], ['gateway' => $gateway, 'gateway_session_id' => $gatewaySessionId]);
    }

    /**
     * Moves an open session to processing. Only the first caller succeeds, so the payment is recorded once.
     *
     * @param int $id Session row id
     * @return bool True when this call claimed the session
     */
    public function claimSession(int $id): bool
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'UPDATE ' . $this->table . ' SET status = ?, updated_at = ? WHERE id = ? AND status = ?',
            [self::STATUS_PROCESSING, gmdate('Y-m-d H:i:s'), $id, self::STATUS_OPEN]
        );

        return 1 === (int)$db->getAffectedRowCount($result);
    }

    /**
     * Marks a claimed session as paid with the recorded payment and its invoice.
     *
     * @param int    $id            Session row id
     * @param int    $paymentId     Incoming payment record
     * @param int    $invoiceId     Paid invoice (created from a sales order or the paid invoice itself)
     * @param string $transactionId Transaction id of the gateway
     * @return void
     */
    public function savePaid(int $id, int $paymentId, int $invoiceId, string $transactionId): void
    {
        $this->getPaymentSessionTable()->updateData(
            ['status' => self::STATUS_PAID, 'payment_id' => $paymentId, 'invoice_id' => $invoiceId, 'transaction_id' => $transactionId, 'updated_at' => gmdate('Y-m-d H:i:s')],
            ['id' => $id]
        );
    }

    /**
     * Returns the invoice of a paid session: the stored invoice, or the paid record of an invoice payment recorded
     * before the invoice was stored with the session.
     *
     * @param array $session Session row
     * @return int Invoice id, 0 when the session has no invoice
     */
    public function getPaidInvoiceId(array $session): int
    {
        $invoiceId = (int)($session['invoice_id'] ?? 0);

        if ($invoiceId < 1 && 'Invoice' === ($session['module'] ?? '')) {
            $invoiceId = (int)$session['record_id'];
        }

        return $invoiceId;
    }

    /**
     * Marks an open session as failed (a delayed payment method was not paid).
     *
     * @param int $id Session row id
     * @return void
     */
    public function saveFailed(int $id): void
    {
        $this->getPaymentSessionTable()->updateData(['status' => self::STATUS_FAILED, 'updated_at' => gmdate('Y-m-d H:i:s')], ['id' => $id, 'status' => self::STATUS_OPEN]);
    }

    /**
     * Returns a paid session by the payment id of the gateway (PaymentIntent).
     *
     * @param string $gateway       Gateway code
     * @param string $transactionId Transaction id
     * @return array|null Session row
     */
    public function getSessionByTransactionId(string $gateway, string $transactionId): ?array
    {
        return $this->getPaymentSessionTable()->selectData([], ['gateway' => $gateway, 'transaction_id' => $transactionId]);
    }

    /**
     * Expires open sessions older than EXPIRE_HOURS and deletes unpaid sessions older than DELETE_DAYS.
     *
     * @return void
     */
    public function deleteOldSessions(): void
    {
        $db = $this->getDB();
        $db->pquery(
            'UPDATE ' . $this->table . ' SET status = ?, updated_at = ? WHERE status = ? AND created_at < ?',
            [self::STATUS_EXPIRED, gmdate('Y-m-d H:i:s'), self::STATUS_OPEN, gmdate('Y-m-d H:i:s', time() - self::EXPIRE_HOURS * 3600)]
        );
        $db->pquery(
            'DELETE FROM ' . $this->table . ' WHERE status IN (?, ?) AND updated_at < ?',
            [self::STATUS_EXPIRED, self::STATUS_FAILED, gmdate('Y-m-d H:i:s', time() - self::DELETE_DAYS * 86400)]
        );
    }

    /**
     * Marks an open session as expired (the customer left the payment page).
     *
     * @param int $id Session row id
     * @return void
     */
    public function saveExpired(int $id): void
    {
        $this->getPaymentSessionTable()->updateData(['status' => self::STATUS_EXPIRED, 'updated_at' => gmdate('Y-m-d H:i:s')], ['id' => $id, 'status' => self::STATUS_OPEN]);
    }
}
