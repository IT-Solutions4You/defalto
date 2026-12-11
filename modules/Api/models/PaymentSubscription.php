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
 * Card subscriptions of recurring sales orders started in the customer portal (table df_api_subscriptions): one row
 * per Stripe Checkout page with the random reference the portal uses after the return; after the payment it holds the
 * subscription and the customer of Stripe and their state (Api_CardSubscription_Model).
 */
class Api_PaymentSubscription_Model extends Core_DatabaseData_Model
{
    /** The payment page is open; nothing was paid yet. */
    public const STATUS_PENDING = 'pending';
    /** The payment page expired or was left without a subscription. */
    public const STATUS_EXPIRED = 'expired';
    /** Subscription states taken from Stripe (Api_CardSubscription_Model::STRIPE_STATES). */
    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDING = 'ending';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_CANCELED = 'canceled';
    /** A pending row older than this is expired (Stripe Checkout pages expire after 24 hours). */
    public const EXPIRE_HOURS = 48;
    /** Expired rows are deleted after this many days; started subscriptions stay. */
    public const DELETE_DAYS = 90;

    protected string $table = 'df_api_subscriptions';
    protected string $tableId = 'id';

    /**
     * Returns the configured table of subscriptions.
     *
     * @return self Table model
     */
    protected function getSubscriptionTable(): self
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
     * Creates a pending subscription row for a new payment page.
     *
     * @param array $data contact_id, salesorder_id, frequency, regular_amount, currency, language (portal language for
     *                    the e-mails after each payment)
     * @return array Row with id and reference
     */
    public function createSubscription(array $data): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = array_merge($data, [
            'reference' => bin2hex(random_bytes(16)),
            'gateway' => Api_PaymentCard_Model::GATEWAY,
            'status' => self::STATUS_PENDING,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $row['id'] = (int)$this->getSubscriptionTable()->insertData($row);

        return $row;
    }

    /**
     * Stores the Checkout Session id of the payment page.
     *
     * @param int    $id               Row id
     * @param string $gatewaySessionId Checkout Session id
     * @return void
     */
    public function saveGatewaySessionId(int $id, string $gatewaySessionId): void
    {
        $this->getSubscriptionTable()->updateData(['gateway_session_id' => $gatewaySessionId, 'updated_at' => gmdate('Y-m-d H:i:s')], ['id' => $id]);
    }

    /**
     * Returns a row by the reference of the return address.
     *
     * @param string $reference Reference
     * @return array|null Row
     */
    public function getSubscriptionByReference(string $reference): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/', $reference)) {
            return null;
        }

        return $this->getSubscriptionTable()->selectData([], ['reference' => $reference]);
    }

    /**
     * Returns a row by its id.
     *
     * @param int $id Row id
     * @return array|null Row
     */
    public function getSubscriptionById(int $id): ?array
    {
        return $this->getSubscriptionTable()->selectData([], ['id' => $id]);
    }

    /**
     * Returns a row by the Checkout Session id.
     *
     * @param string $gatewaySessionId Checkout Session id
     * @return array|null Row
     */
    public function getSubscriptionByGatewaySessionId(string $gatewaySessionId): ?array
    {
        return $this->getSubscriptionTable()->selectData([], ['gateway' => Api_PaymentCard_Model::GATEWAY, 'gateway_session_id' => $gatewaySessionId]);
    }

    /**
     * Returns a row by the subscription id of Stripe.
     *
     * @param string $subscriptionId Subscription id (sub_...)
     * @return array|null Row
     */
    public function getSubscriptionByStripeId(string $subscriptionId): ?array
    {
        if ('' === $subscriptionId) {
            return null;
        }

        return $this->getSubscriptionTable()->selectData([], ['gateway' => Api_PaymentCard_Model::GATEWAY, 'subscription_id' => $subscriptionId]);
    }

    /**
     * Returns the newest started subscription of a sales order (a row with a Stripe subscription).
     *
     * @param int $salesOrderId Sales order
     * @return array|null Row
     */
    public function getStartedSubscription(int $salesOrderId): ?array
    {
        $result = $this->getDB()->pquery(
            'SELECT * FROM ' . $this->table . ' WHERE salesorder_id = ? AND subscription_id IS NOT NULL ORDER BY id DESC LIMIT 1',
            [$salesOrderId]
        );

        return $this->getDB()->num_rows($result) ? $this->getDB()->fetchByAssoc($result, -1, false) : null;
    }

    /**
     * Stores the subscription of Stripe after the payment page was completed.
     *
     * @param int    $id             Row id
     * @param string $subscriptionId Subscription id
     * @param string $customerId     Customer id
     * @return void
     */
    public function saveStripeIds(int $id, string $subscriptionId, string $customerId): void
    {
        $this->getSubscriptionTable()->updateData(
            ['subscription_id' => $subscriptionId, 'customer_id' => $customerId, 'updated_at' => gmdate('Y-m-d H:i:s')],
            ['id' => $id]
        );
    }

    /**
     * Stores the state of the subscription. The status is changed by one conditional update first, so of several
     * concurrent webhooks with the same change (Stripe sends two events when the customer cancels in its customer
     * portal) only one reports the change and notifies.
     *
     * @param int         $id                Row id
     * @param string      $status            STATUS_* of a started subscription
     * @param string|null $currentPeriodEnd  End of the paid period (UTC, Y-m-d H:i:s)
     * @param bool        $cancelAtPeriodEnd The subscription stops at the end of the paid period
     * @return bool True when this call changed the status
     */
    public function saveState(int $id, string $status, ?string $currentPeriodEnd, bool $cancelAtPeriodEnd): bool
    {
        $db = $this->getDB();
        $result = $db->pquery('UPDATE ' . $this->table . ' SET status = ? WHERE ' . $this->tableId . ' = ? AND status <> ?', [$status, $id, $status]);
        $isChanged = 1 === (int)$db->getAffectedRowCount($result);
        $this->getSubscriptionTable()->updateData(
            ['status' => $status, 'current_period_end' => $currentPeriodEnd, 'cancel_at_period_end' => (int)$cancelAtPeriodEnd, 'updated_at' => gmdate('Y-m-d H:i:s')],
            ['id' => $id]
        );

        return $isChanged;
    }

    /**
     * Marks a pending row as expired (the payment page expired or was left).
     *
     * @param int $id Row id
     * @return void
     */
    public function saveExpired(int $id): void
    {
        $this->getSubscriptionTable()->updateData(['status' => self::STATUS_EXPIRED, 'updated_at' => gmdate('Y-m-d H:i:s')], ['id' => $id, 'status' => self::STATUS_PENDING]);
    }

    /**
     * Expires pending rows older than EXPIRE_HOURS and deletes expired rows older than DELETE_DAYS.
     *
     * @return void
     */
    public function deleteOldSubscriptions(): void
    {
        $db = $this->getDB();
        $db->pquery(
            'UPDATE ' . $this->table . ' SET status = ?, updated_at = ? WHERE status = ? AND created_at < ?',
            [self::STATUS_EXPIRED, gmdate('Y-m-d H:i:s'), self::STATUS_PENDING, gmdate('Y-m-d H:i:s', time() - self::EXPIRE_HOURS * 3600)]
        );
        $db->pquery(
            'DELETE FROM ' . $this->table . ' WHERE status = ? AND subscription_id IS NULL AND updated_at < ?',
            [self::STATUS_EXPIRED, gmdate('Y-m-d H:i:s', time() - self::DELETE_DAYS * 86400)]
        );
    }
}
