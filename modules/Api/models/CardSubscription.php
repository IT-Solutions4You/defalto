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
 * Card subscription of a recurring sales order through Stripe Billing. The customer starts it in the portal on the
 * Stripe Checkout page (mode subscription): every payment is the total of the order in its recurring frequency.
 * Stripe then charges the card each period; every paid Stripe invoice
 * becomes a CRM invoice of the order with a received incoming payment (once per Stripe invoice,
 * Api_SubscriptionInvoice_Model), confirmed by the return page or the signed webhook. The state of the subscription
 * is kept in df_api_subscriptions and on the order (SalesOrder_Record_Model::saveSubscriptionState()); the recurring
 * invoice schedule skips orders marked Pay by Card Subscription or with a subscription.
 */
class Api_CardSubscription_Model
{
    /** Recurring frequencies of sales orders and their Stripe interval and interval count. */
    public const FREQUENCIES = [
        'Daily' => ['day', 1],
        'Weekly' => ['week', 1],
        'Monthly' => ['month', 1],
        'Quarterly' => ['month', 3],
        'Half-Yearly' => ['month', 6],
        'Yearly' => ['year', 1],
    ];
    /** Subscription states of Stripe and the state stored for them; active and trialing become ending when cancelled at the period end. */
    public const STRIPE_STATES = [
        'incomplete' => Api_PaymentSubscription_Model::STATUS_INCOMPLETE,
        'trialing' => Api_PaymentSubscription_Model::STATUS_ACTIVE,
        'active' => Api_PaymentSubscription_Model::STATUS_ACTIVE,
        'past_due' => Api_PaymentSubscription_Model::STATUS_PAST_DUE,
        'unpaid' => Api_PaymentSubscription_Model::STATUS_PAST_DUE,
        'paused' => Api_PaymentSubscription_Model::STATUS_PAST_DUE,
        'canceled' => Api_PaymentSubscription_Model::STATUS_CANCELED,
        'incomplete_expired' => Api_PaymentSubscription_Model::STATUS_CANCELED,
    ];
    /** Values of the Subscription Status field of the order for the stored states. */
    public const ORDER_STATES = [
        Api_PaymentSubscription_Model::STATUS_INCOMPLETE => 'Awaiting Payment',
        Api_PaymentSubscription_Model::STATUS_ACTIVE => 'Active',
        Api_PaymentSubscription_Model::STATUS_ENDING => 'Ending',
        Api_PaymentSubscription_Model::STATUS_PAST_DUE => 'Past Due',
        Api_PaymentSubscription_Model::STATUS_CANCELED => 'Canceled',
    ];
    /** Feedback of the customer in the Stripe customer portal and the Cancellation Reason stored for it. */
    public const CANCELLATION_FEEDBACK = [
        'too_expensive' => 'Too Expensive',
        'missing_features' => 'Missing Features',
        'switched_service' => 'Switched Service',
        'unused' => 'Unused',
        'too_complex' => 'Too Complex',
        'low_quality' => 'Low Quality',
        'customer_service' => 'Customer Service',
        'other' => 'Other',
    ];
    /** Cancellations started by Stripe itself and the Cancellation Reason stored for them when the customer gave none. */
    public const CANCELLATION_REASONS = [
        'payment_failed' => 'Payment Failed',
        'payment_disputed' => 'Payment Disputed',
    ];
    /** Reasons why a subscription is not offered. */
    public const REASON_DISABLED = 'disabled';
    public const REASON_STARTED = 'started';
    public const REASON_CLOSED = 'closed';
    public const REASON_CURRENCY = 'currency';

    protected Settings_CustomerPortal_Module_Model $settings;

    public function __construct()
    {
        $this->settings = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
    }

    /**
     * Returns the subscription model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Tells whether a sales order is paid by a card subscription instead of a one-time card payment: subscriptions are
     * on and the order is marked Pay by Card Subscription and recurs in a supported frequency, or it already has a
     * subscription.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return bool True for a subscription order
     */
    public function isSubscriptionOrder(Vtiger_Record_Model $salesOrder): bool
    {
        if ('' !== (string)$salesOrder->get('subscription_status')) {
            return true;
        }

        return $this->isEnabled() && $this->isCardSubscriptionOrder($salesOrder) && $this->isRecurringOrder($salesOrder);
    }

    /**
     * Tells whether the seller marked the order to be paid by a card subscription (Pay by Card Subscription); the
     * recurring invoice schedule skips such orders.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return bool True for a marked order
     */
    public function isCardSubscriptionOrder(Vtiger_Record_Model $salesOrder): bool
    {
        return in_array((string)$salesOrder->get('card_subscription'), ['1', 'on'], true);
    }

    /**
     * Tells whether card subscriptions are offered: card payments with a secret key, subscriptions turned on in
     * Settings → Customer Portal and the IncomingPayment module active.
     *
     * @return bool True when subscriptions are on
     */
    public function isEnabled(): bool
    {
        return '' !== $this->settings->getStripeSecretKey()
            && $this->settings->isSubscriptionEnabled()
            && vtlib_isModuleActive('IncomingPayment');
    }

    /**
     * Tells whether a sales order recurs in a frequency Stripe supports.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return bool True for a recurring order
     */
    public function isRecurringOrder(Vtiger_Record_Model $salesOrder): bool
    {
        return in_array((string)$salesOrder->get('enable_recurring'), ['1', 'on'], true)
            && isset(self::FREQUENCIES[(string)$salesOrder->get('recurring_frequency')]);
    }

    /**
     * Tells whether the portal offers a card subscription for a sales order: it is a subscription order, or any
     * recurring order in a supported frequency while subscriptions are on. An order without Pay by Card Subscription
     * keeps its recurring invoices and one-time payments until the customer starts the subscription.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return bool True when the subscription is offered or was started
     */
    public function isSubscriptionOffered(Vtiger_Record_Model $salesOrder): bool
    {
        return $this->isSubscriptionOrder($salesOrder) || ($this->isEnabled() && $this->isRecurringOrder($salesOrder));
    }

    /**
     * Returns the subscription of a sales order for the portal: the offer before the start (amounts, frequency,
     * whether it can be started and why not), then its state.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order visible to the contact
     * @return array|null ['available', 'reason', 'frequency', 'regular_amount' => {amount, currency},
     *                    'status', 'next_payment', 'manage_available', 'ends_on'], null when no subscription is
     *                    offered for the order
     */
    public function getOffer(Vtiger_Record_Model $salesOrder): ?array
    {
        if (!$this->isSubscriptionOffered($salesOrder)) {
            return null;
        }

        $currency = $this->getCurrency($salesOrder);
        $regularAmount = $this->getRegularAmount($salesOrder);
        $row = Api_PaymentSubscription_Model::getInstance()->getStartedSubscription((int)$salesOrder->getId());
        $reason = $this->getUnavailableReason($salesOrder);
        $nextPayment = substr((string)$salesOrder->get('subscription_next_payment'), 0, 10);

        return [
            'available' => '' === $reason,
            'reason' => $reason,
            'frequency' => (string)$salesOrder->get('recurring_frequency'),
            'regular_amount' => ['amount' => $regularAmount, 'currency' => $currency],
            // A new subscription after a cancelled one is offered like the first one.
            'status' => null === $row || '' === $reason ? '' : (string)$row['status'],
            // The next payment is a calendar date of the CRM.
            'next_payment' => '' === $nextPayment || '0000-00-00' === $nextPayment ? null : $nextPayment,
            'manage_available' => null !== $row && '' !== (string)$row['customer_id'] && Api_PaymentSubscription_Model::STATUS_CANCELED !== $row['status'],
            // A subscription cancelled at the period end runs until the end of the paid period (a CRM date).
            'ends_on' => null !== $row && Api_PaymentSubscription_Model::STATUS_ENDING === $row['status'] && !empty($row['current_period_end'])
                ? date('Y-m-d', strtotime($row['current_period_end'] . ' UTC'))
                : null,
        ];
    }

    /**
     * Returns why a subscription cannot be started: subscriptions are off or the order does not recur in a supported
     * frequency, the order has a subscription that has not ended (a cancelled one can be started again), it is
     * cancelled or without an amount, or the currency is not supported.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return string Reason code, empty when the subscription can be started
     */
    public function getUnavailableReason(Vtiger_Record_Model $salesOrder): string
    {
        if (!$this->isEnabled() || !$this->isRecurringOrder($salesOrder)) {
            return self::REASON_DISABLED;
        }

        if ($this->hasActiveSubscription($salesOrder)) {
            return self::REASON_STARTED;
        }

        if (in_array((string)$salesOrder->get('sostatus'), Api_PaymentCard_Model::CLOSED_ORDER_STATUSES, true) || $this->getRegularAmount($salesOrder) <= 0) {
            return self::REASON_CLOSED;
        }

        if (null === Core_StripeClient_Helper::convertToMinorUnits(1.0, $this->getCurrency($salesOrder))) {
            return self::REASON_CURRENCY;
        }

        return '';
    }

    /**
     * Starts a card subscription of a recurring sales order and returns the address of the Stripe payment page. The
     * customer returns to the portal page Core PaymentResult, like after a card payment.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order visible to the contact
     * @param int                 $contactId  Portal contact
     * @param string              $language   Language of the request, for example sk_sk
     * @return array ['redirect_url' => string, 'reference' => string]
     * @throws Exception LBL_PORTAL_SUBSCRIPTION_UNAVAILABLE when it cannot be started, LBL_INVITATION_NO_PORTAL_URL
     *                   without $PORTAL_URL, or the Stripe error
     */
    public function start(Vtiger_Record_Model $salesOrder, int $contactId, string $language): array
    {
        if ('' !== $this->getUnavailableReason($salesOrder)) {
            throw new Exception(vtranslate('LBL_PORTAL_SUBSCRIPTION_UNAVAILABLE', 'Api'), Core_OperationError_Helper::VALIDATION_FAILED);
        }

        $portalUrl = rtrim((string)vglobal('PORTAL_URL'), '/');

        if ('' === $portalUrl) {
            throw new Exception(vtranslate('LBL_INVITATION_NO_PORTAL_URL', 'Api'), Core_OperationError_Helper::PORTAL_NOT_CONFIGURED);
        }

        $frequency = (string)$salesOrder->get('recurring_frequency');
        [$interval, $intervalCount] = self::FREQUENCIES[$frequency];
        $currency = $this->getCurrency($salesOrder);
        $regularAmount = $this->getRegularAmount($salesOrder);
        $number = decode_html((string)$salesOrder->get('salesorder_no'));
        $title = vtranslate('LBL_PORTAL_SUBSCRIPTION_NOTE', 'Api', $number);
        $row = Api_PaymentSubscription_Model::getInstance()->createSubscription([
            'contact_id' => $contactId,
            'salesorder_id' => (int)$salesOrder->getId(),
            'frequency' => $frequency,
            'regular_amount' => $regularAmount,
            'currency' => $currency,
            'language' => $language,
        ]);
        $returnUrl = $portalUrl . '/index.php?module=Core&view=PaymentResult&payment=' . $row['reference'];
        $lineItems = [[
            'quantity' => 1,
            'price_data' => [
                'currency' => strtolower($currency),
                'unit_amount' => Core_StripeClient_Helper::convertToMinorUnits($regularAmount, $currency),
                'recurring' => ['interval' => $interval, 'interval_count' => $intervalCount],
                'product_data' => ['name' => $title],
            ],
        ]];
        $params = [
            'mode' => 'subscription',
            'client_reference_id' => $row['reference'],
            'success_url' => $returnUrl,
            'cancel_url' => $returnUrl . '&canceled=1',
            'locale' => Api_PaymentCard_Model::CHECKOUT_LOCALES[substr($language, 0, 2)] ?? 'auto',
            'line_items' => $lineItems,
            'subscription_data' => ['description' => $title, 'metadata' => ['reference' => $row['reference'], 'salesorder_id' => (string)$salesOrder->getId()]],
            'metadata' => ['reference' => $row['reference'], 'module' => 'SalesOrder', 'record_id' => (string)$salesOrder->getId()],
        ];
        $email = (string)Vtiger_Record_Model::getInstanceById($contactId, 'Contacts')->get('email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $params['customer_email'] = $email;
        }

        $checkout = $this->getClient()->createCheckoutSession($params);
        Api_PaymentSubscription_Model::getInstance()->saveGatewaySessionId((int)$row['id'], (string)$checkout['id']);

        return ['redirect_url' => (string)$checkout['url'], 'reference' => $row['reference']];
    }

    /**
     * Returns the state of a subscription of the contact after the return from Stripe in the format of
     * portal.payments.status, confirming it when Stripe reports it as paid.
     *
     * @param string $reference Reference from the return address
     * @param int    $contactId Portal contact
     * @return array|null ['status' => paid|open|processing|expired|failed, 'module' => SalesOrder, 'id', 'amount',
     *                    'invoice', 'subscription' => true], null for an unknown reference or another contact
     * @throws Exception The Stripe error
     */
    public function getStatus(string $reference, int $contactId): ?array
    {
        $subscriptions = Api_PaymentSubscription_Model::getInstance();
        $row = $subscriptions->getSubscriptionByReference($reference);

        if (null === $row || (int)$row['contact_id'] !== $contactId) {
            return null;
        }

        $this->confirmCheckout($row);
        $row = $subscriptions->getSubscriptionByReference($reference);
        $invoiceId = Api_SubscriptionInvoice_Model::getInstance()->getFirstInvoiceId((int)$row['id']);

        return [
            'status' => $this->getPaymentStatus($row, $invoiceId),
            'module' => 'SalesOrder',
            'id' => (int)$row['salesorder_id'],
            'amount' => ['amount' => round((float)$row['regular_amount'], 2), 'currency' => (string)$row['currency']],
            'invoice' => Api_PaymentCard_Model::getInstance()->getInvoiceReference($invoiceId),
            'subscription' => true,
        ];
    }

    /**
     * Confirms a subscription by the Checkout Session id (webhook checkout.session.*).
     *
     * @param string $gatewaySessionId Checkout Session id
     * @return string Stored status, empty for an unknown session
     * @throws Exception The Stripe error
     */
    public function confirmGatewaySession(string $gatewaySessionId): string
    {
        $subscriptions = Api_PaymentSubscription_Model::getInstance();
        $row = $subscriptions->getSubscriptionByGatewaySessionId($gatewaySessionId);

        if (null === $row) {
            return '';
        }

        $this->confirmCheckout($row);

        return (string)($subscriptions->getSubscriptionByGatewaySessionId($gatewaySessionId)['status'] ?? '');
    }

    /**
     * Records a paid Stripe invoice of a subscription (webhook invoice.paid): a CRM invoice of the order and its
     * incoming payment, once per Stripe invoice.
     *
     * @param string $stripeInvoiceId Invoice id of Stripe
     * @return string Result for the webhook answer
     * @throws Exception The Stripe error or when the records cannot be saved
     */
    public function recordInvoice(string $stripeInvoiceId): string
    {
        $client = $this->getClient();
        $stripeInvoice = $client->retrieveInvoice($stripeInvoiceId);
        $subscriptions = Api_PaymentSubscription_Model::getInstance();
        $row = $subscriptions->getSubscriptionByStripeId((string)($stripeInvoice['subscription'] ?? ''));

        if (null === $row) {
            // The first invoice can be paid before checkout.session.completed arrives; the subscription then carries
            // the reference of its payment page and the payment page records its first invoice.
            $pending = $subscriptions->getSubscriptionByReference((string)($stripeInvoice['subscription_details']['metadata']['reference'] ?? ''));

            if (null === $pending) {
                return 'Unknown subscription';
            }

            $this->confirmCheckout($pending);

            return 'Subscription confirmed';
        }

        $this->saveSubscription($row, $client->retrieveSubscription((string)$row['subscription_id']));

        return $this->recordPaidInvoice($row, $stripeInvoice) ? 'Invoice recorded' : 'Invoice already recorded or not paid';
    }

    /**
     * Updates the subscription after a failed payment and notifies the owner of the order (webhooks
     * invoice.payment_failed and invoice.payment_action_required).
     *
     * @param string $stripeInvoiceId Invoice id of Stripe
     * @return string Result for the webhook answer
     * @throws Exception The Stripe error
     */
    public function recordFailedInvoice(string $stripeInvoiceId): string
    {
        $client = $this->getClient();
        $stripeInvoice = $client->retrieveInvoice($stripeInvoiceId);
        $row = Api_PaymentSubscription_Model::getInstance()->getSubscriptionByStripeId((string)($stripeInvoice['subscription'] ?? ''));

        if (null === $row) {
            return 'Unknown subscription';
        }

        $this->saveSubscription($row, $client->retrieveSubscription((string)$row['subscription_id']));

        if ('paid' !== ($stripeInvoice['status'] ?? '')) {
            $amount = Core_StripeClient_Helper::convertFromMinorUnits((int)($stripeInvoice['amount_due'] ?? 0), (string)$row['currency']);
            Api_PaymentCard_Model::getInstance()->sendNotification($this->getSalesOrder($row), 'SUBSCRIPTION_FAILED', $amount, (string)$row['currency'], (int)$row['contact_id']);
        }

        return 'Failure recorded';
    }

    /**
     * Updates the state of a subscription changed or cancelled in Stripe (webhooks customer.subscription.updated and
     * customer.subscription.deleted) and notifies the owner of the order about a cancellation.
     *
     * @param string $subscriptionId Subscription id of Stripe
     * @return string Result for the webhook answer
     * @throws Exception The Stripe error
     */
    public function recordSubscriptionChange(string $subscriptionId): string
    {
        $row = Api_PaymentSubscription_Model::getInstance()->getSubscriptionByStripeId($subscriptionId);

        if (null === $row) {
            return 'Unknown subscription';
        }

        $this->saveSubscription($row, $this->getClient()->retrieveSubscription($subscriptionId));

        return 'Subscription updated';
    }

    /**
     * Cancels the card subscription of a sales order from the CRM at the end of the paid period; the customer is not
     * charged again and keeps the paid period.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return void
     * @throws Exception LBL_SUBSCRIPTION_NOT_ACTIVE when the subscription is not running or already ends, or the
     *                   Stripe error
     */
    public function cancel(Vtiger_Record_Model $salesOrder): void
    {
        $row = Api_PaymentSubscription_Model::getInstance()->getStartedSubscription((int)$salesOrder->getId());

        if (!$this->isCancellable($row)) {
            throw new Exception(vtranslate('LBL_SUBSCRIPTION_NOT_ACTIVE', 'SalesOrder'));
        }

        $this->saveSubscription($row, $this->getClient()->cancelSubscription((string)$row['subscription_id'], true), true);
    }

    /**
     * Tells whether the order has a subscription that has not ended (the Subscription Status is set and is not
     * Canceled), so a new one cannot be started.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return bool True while a subscription of the order exists and is not cancelled
     */
    public function hasActiveSubscription(Vtiger_Record_Model $salesOrder): bool
    {
        $status = (string)$salesOrder->get('subscription_status');

        return '' !== $status && self::ORDER_STATES[Api_PaymentSubscription_Model::STATUS_CANCELED] !== $status;
    }

    /**
     * Returns the sentence that explains the lock of an order with a running card subscription (detail banner,
     * Api_Module_Model::getRestrictionNotice()).
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return string Translated sentence, empty when the subscription does not run
     */
    public function getLockNotice(Vtiger_Record_Model $salesOrder): string
    {
        $row = Api_PaymentSubscription_Model::getInstance()->getStartedSubscription((int)$salesOrder->getId());

        if (null === $row || in_array($row['status'], [Api_PaymentSubscription_Model::STATUS_CANCELED, Api_PaymentSubscription_Model::STATUS_EXPIRED], true)) {
            return '';
        }

        if (Api_PaymentSubscription_Model::STATUS_ENDING === $row['status'] && !empty($row['current_period_end'])) {
            // The end of the paid period is shown as a calendar date of the CRM in the format of the user.
            $endDate = DateTimeField::convertToUserFormat(date('Y-m-d', strtotime($row['current_period_end'] . ' UTC')));

            return vtranslate('LBL_CARD_SUBSCRIPTION_LOCK_ENDING', 'Api', $endDate);
        }

        return vtranslate('LBL_CARD_SUBSCRIPTION_LOCK_RUNNING', 'Api', vtranslate('LBL_CANCEL_SUBSCRIPTION_AT_PERIOD_END', 'SalesOrder'));
    }

    /**
     * Tells whether a subscription row runs in Stripe and is not yet cancelled at the end of the period, so it can be
     * cancelled.
     *
     * @param array|null $row Row of df_api_subscriptions
     * @return bool True for a started subscription that is active or waits for a failed payment
     */
    public function isCancellable(?array $row): bool
    {
        return null !== $row
            && '' !== (string)$row['subscription_id']
            && in_array($row['status'], [Api_PaymentSubscription_Model::STATUS_ACTIVE, Api_PaymentSubscription_Model::STATUS_PAST_DUE, Api_PaymentSubscription_Model::STATUS_INCOMPLETE], true);
    }

    /**
     * Returns the address of the Stripe customer portal of the subscription of a sales order, where the customer
     * changes the card or cancels the subscription; it links back to the order in the portal.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order visible to the contact
     * @return string Address of the Stripe customer portal
     * @throws Exception LBL_PORTAL_SUBSCRIPTION_UNAVAILABLE without a subscription, or the Stripe error
     */
    public function getManageUrl(Vtiger_Record_Model $salesOrder): string
    {
        $row = Api_PaymentSubscription_Model::getInstance()->getStartedSubscription((int)$salesOrder->getId());
        $portalUrl = rtrim((string)vglobal('PORTAL_URL'), '/');

        if (null === $row || '' === (string)$row['customer_id'] || '' === $portalUrl) {
            throw new Exception(vtranslate('LBL_PORTAL_SUBSCRIPTION_UNAVAILABLE', 'Api'), Core_OperationError_Helper::VALIDATION_FAILED);
        }

        $returnUrl = $portalUrl . '/index.php?module=SalesOrder&view=Detail&record=' . (int)$salesOrder->getId();

        return (string)$this->getClient()->createBillingPortalSession((string)$row['customer_id'], $returnUrl)['url'];
    }

    /**
     * Returns the recorded payment of a subscription invoice by its PaymentIntent in the format of a payment session,
     * so refunds of subscription payments are recorded like refunds of card payments (Api_PaymentCard_Model).
     *
     * @param string $transactionId PaymentIntent (pi_...)
     * @return array|null ['id' => 0, 'module' => Invoice, 'record_id', 'invoice_id', 'payment_id', 'contact_id']
     */
    public function getPaidSession(string $transactionId): ?array
    {
        $invoiceRow = Api_SubscriptionInvoice_Model::getInstance()->getInvoiceByTransactionId($transactionId);

        if (null === $invoiceRow || (int)$invoiceRow['invoice_id'] < 1) {
            return null;
        }

        $row = Api_PaymentSubscription_Model::getInstance()->getSubscriptionById((int)$invoiceRow['subscription_row_id']);

        return [
            'id' => 0,
            'module' => 'Invoice',
            'record_id' => (int)$invoiceRow['invoice_id'],
            'invoice_id' => (int)$invoiceRow['invoice_id'],
            'payment_id' => (int)$invoiceRow['payment_id'],
            'contact_id' => (int)($row['contact_id'] ?? 0),
        ];
    }

    /**
     * Reads the Checkout Session of a pending row from Stripe: an expired page expires the row, a completed one stores
     * the subscription and records its first invoice when it is paid.
     *
     * @param array $row Row of df_api_subscriptions
     * @return void
     * @throws Exception The Stripe error
     */
    protected function confirmCheckout(array $row): void
    {
        if (Api_PaymentSubscription_Model::STATUS_PENDING !== $row['status'] || empty($row['gateway_session_id'])) {
            return;
        }

        $client = $this->getClient();
        $checkout = $client->retrieveCheckoutSession((string)$row['gateway_session_id']);

        if ('expired' === ($checkout['status'] ?? '')) {
            Api_PaymentSubscription_Model::getInstance()->saveExpired((int)$row['id']);

            return;
        }

        $subscriptionId = (string)($checkout['subscription'] ?? '');

        if ('complete' !== ($checkout['status'] ?? '') || '' === $subscriptionId) {
            return;
        }

        Api_PaymentSubscription_Model::getInstance()->saveStripeIds((int)$row['id'], $subscriptionId, (string)($checkout['customer'] ?? ''));
        // A recurring order the customer subscribed to in the portal is paid by the subscription from now on.
        SalesOrder_Record_Model::saveCardSubscription((int)$row['salesorder_id']);
        $row['subscription_id'] = $subscriptionId;
        $subscription = $client->retrieveSubscription($subscriptionId, ['latest_invoice']);
        $this->saveSubscription($row, $subscription);

        if (is_array($subscription['latest_invoice'] ?? null)) {
            $this->recordPaidInvoice($row, $subscription['latest_invoice']);
        }
    }

    /**
     * Stores the state of a Stripe subscription in its row and on the order with the reason of a cancellation, locks
     * the order while it runs, and notifies the owner of the order when the customer cancelled it at the period end
     * now (not after a cancellation from the CRM) and when it has ended now.
     *
     * @param array $row               Row of df_api_subscriptions
     * @param array $subscription      Subscription of Stripe
     * @param bool  $isCrmCancellation True when a CRM user cancelled the subscription now
     * @return void
     */
    protected function saveSubscription(array $row, array $subscription, bool $isCrmCancellation = false): void
    {
        $status = self::STRIPE_STATES[(string)($subscription['status'] ?? '')] ?? Api_PaymentSubscription_Model::STATUS_INCOMPLETE;
        $cancelAtPeriodEnd = !empty($subscription['cancel_at_period_end']);

        if (Api_PaymentSubscription_Model::STATUS_ACTIVE === $status && $cancelAtPeriodEnd) {
            $status = Api_PaymentSubscription_Model::STATUS_ENDING;
        }

        $periodEnd = (int)($subscription['current_period_end'] ?? 0);
        $isStatusChanged = Api_PaymentSubscription_Model::getInstance()->saveState((int)$row['id'], $status, $periodEnd > 0 ? gmdate('Y-m-d H:i:s', $periodEnd) : null, $cancelAtPeriodEnd);
        // The next payment is shown as a calendar date in the time zone of the CRM.
        $nextPayment = $periodEnd > 0 && in_array($status, [Api_PaymentSubscription_Model::STATUS_ACTIVE, Api_PaymentSubscription_Model::STATUS_PAST_DUE], true)
            ? date('Y-m-d', $periodEnd)
            : null;
        $salesOrder = $this->getSalesOrder($row);
        // Only the call that changed the stored status notifies, also when Stripe sends concurrent events.
        $isNewCancellation = Api_PaymentSubscription_Model::STATUS_CANCELED === $status && $isStatusChanged;
        $isNewEnding = Api_PaymentSubscription_Model::STATUS_ENDING === $status && $isStatusChanged && !$isCrmCancellation;
        // A renewed subscription has no cancellation, so its reason and comment are cleared.
        $isCancelled = in_array($status, [Api_PaymentSubscription_Model::STATUS_ENDING, Api_PaymentSubscription_Model::STATUS_CANCELED], true);
        $reason = $isCancelled ? $this->getCancellationReason($subscription) : '';
        $comment = $isCancelled ? trim((string)($subscription['cancellation_details']['comment'] ?? '')) : '';
        SalesOrder_Record_Model::saveSubscriptionState((int)$row['salesorder_id'], self::ORDER_STATES[$status], $nextPayment);
        SalesOrder_Record_Model::saveSubscriptionCancellation((int)$row['salesorder_id'], $reason, $comment);
        // The order stays locked until the subscription has ended, so Stripe and the invoices keep the same amount.
        SalesOrder_Record_Model::saveCardSubscriptionLock((int)$row['salesorder_id'], Api_PaymentSubscription_Model::STATUS_CANCELED !== $status);

        if ($isNewEnding || $isNewCancellation) {
            // The end of the paid period is a calendar date in the time zone of the CRM, like the next payment.
            $endDate = $isNewEnding && $periodEnd > 0 ? date('Y-m-d', $periodEnd) : '';
            Api_PaymentCard_Model::getInstance()->sendNotification(
                $salesOrder,
                $isNewEnding ? 'SUBSCRIPTION_ENDING' : 'SUBSCRIPTION_CANCELED',
                (float)$row['regular_amount'],
                (string)$row['currency'],
                (int)$row['contact_id'],
                $this->getCancellationNotes($salesOrder, $reason, $comment, $endDate)
            );
        }
    }

    /**
     * Returns the Cancellation Reason of a cancelled Stripe subscription: the feedback the customer chose in the Stripe
     * customer portal, otherwise the failed or disputed payment for which Stripe cancelled it.
     *
     * @param array $subscription Subscription of Stripe
     * @return string Value of Cancellation Reason, empty when the customer gave no reason
     */
    protected function getCancellationReason(array $subscription): string
    {
        $details = $subscription['cancellation_details'] ?? [];

        return self::CANCELLATION_FEEDBACK[(string)($details['feedback'] ?? '')]
            ?? self::CANCELLATION_REASONS[(string)($details['reason'] ?? '')]
            ?? '';
    }

    /**
     * Returns the lines added to the notification of a cancelled subscription in the language of the owner of the
     * order: the end of the paid period, the reason and the comment of the customer when they are known.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @param string              $reason     Value of Cancellation Reason
     * @param string              $comment    Comment of the customer
     * @param string              $endDate    End of the paid period (Y-m-d), empty when the subscription has ended
     * @return string[] Plain-text lines
     */
    protected function getCancellationNotes(Vtiger_Record_Model $salesOrder, string $reason, string $comment, string $endDate): array
    {
        $card = Api_PaymentCard_Model::getInstance();
        $notes = [];

        if ('' !== $endDate) {
            $notes[] = sprintf($card->translateForOwner($salesOrder, 'LBL_PORTAL_CARD_SUBSCRIPTION_ENDS_ON'), DateTimeField::convertToUserFormat($endDate));
        }

        if ('' !== $reason) {
            $notes[] = sprintf($card->translateForOwner($salesOrder, 'LBL_PORTAL_CARD_CANCELLATION_REASON'), $card->translateForOwner($salesOrder, $reason, 'SalesOrder'));
        }

        if ('' !== $comment) {
            $notes[] = sprintf($card->translateForOwner($salesOrder, 'LBL_PORTAL_CARD_CANCELLATION_COMMENT'), $comment);
        }

        return $notes;
    }

    /**
     * Records a paid Stripe invoice once: the incoming payment of the paid amount on a CRM invoice of the order and the
     * notification of the owner. The first payment of a subscription pays the oldest open invoice of the order with
     * the same amount (for example one created by the recurring schedule before the subscription started); every
     * other payment gets a new invoice.
     *
     * @param array $row           Row of df_api_subscriptions
     * @param array $stripeInvoice Invoice of Stripe
     * @return bool True when the invoice was recorded now
     * @throws Exception When the records cannot be saved
     */
    protected function recordPaidInvoice(array $row, array $stripeInvoice): bool
    {
        $currency = strtoupper((string)($stripeInvoice['currency'] ?? ''));
        $amount = Core_StripeClient_Helper::convertFromMinorUnits((int)($stripeInvoice['amount_paid'] ?? 0), $currency);

        if ('paid' !== ($stripeInvoice['status'] ?? '') || $amount <= 0 || $currency !== strtoupper((string)$row['currency'])) {
            return false;
        }

        $invoices = Api_SubscriptionInvoice_Model::getInstance();
        $card = Api_PaymentCard_Model::getInstance();
        $transactionId = (string)($stripeInvoice['payment_intent'] ?? $stripeInvoice['id']);
        // Read before the claim: a Stripe error then leaves the invoice unclaimed for the webhook retry.
        $paymentMethod = $card->getPaymentMethod($transactionId);
        $isFirstPayment = 0 === $invoices->getFirstInvoiceId((int)$row['id']);
        $invoiceRowId = $invoices->claimInvoice((int)$row['id'], (string)$stripeInvoice['id'], $transactionId, $amount, $currency);

        if ($invoiceRowId < 1) {
            return false;
        }

        $invoice = ($isFirstPayment ? $this->getOpenOrderInvoice((int)$row['salesorder_id'], $amount, $currency) : null)
            ?? Invoice_Record_Model::createFromSalesOrder((int)$row['salesorder_id'], Api_PaymentCard_Model::INVOICE_SOURCE);
        $paymentId = $card->createPayment('IncomingPayment', $invoice, $invoice, 'LBL_PORTAL_CARD_PAYMENT_NAME', $amount, $currency, $transactionId, (int)$row['contact_id'], $paymentMethod);
        $invoices->saveRecords($invoiceRowId, (int)$invoice->getId(), $paymentId);
        $card->sendNotification($invoice, 'PAYMENT', $amount, $currency, (int)$row['contact_id']);
        $card->sendReceipt($invoice, $amount, $currency, (int)$row['contact_id'], (string)($row['language'] ?? ''));

        return true;
    }

    /**
     * Returns the oldest open invoice of a sales order whose balance is the paid amount in the paid currency.
     *
     * @param int    $salesOrderId Sales order
     * @param float  $amount       Paid amount
     * @param string $currency     ISO 4217 code of the payment
     * @return Vtiger_Record_Model|null Invoice, null when the order has no such invoice
     */
    protected function getOpenOrderInvoice(int $salesOrderId, float $amount, string $currency): ?Vtiger_Record_Model
    {
        foreach (Invoice_Record_Model::fetchSalesOrderInvoiceIds($salesOrderId) as $invoiceId) {
            $invoice = Vtiger_Record_Model::getInstanceById($invoiceId, 'Invoice');

            if ($this->isOpenInvoiceOf($invoice, $amount, $currency)) {
                return $invoice;
            }
        }

        return null;
    }

    /**
     * Tells whether an invoice is not paid or closed and its balance is exactly the amount in the currency.
     *
     * @param Vtiger_Record_Model $invoice  Invoice
     * @param float               $amount   Paid amount
     * @param string              $currency ISO 4217 code of the payment
     * @return bool True for an open invoice of the amount
     */
    protected function isOpenInvoiceOf(Vtiger_Record_Model $invoice, float $amount, string $currency): bool
    {
        return !Api_PaymentTransfer_Model::getInstance($invoice)->isClosed()
            && abs(round((float)$invoice->get('balance'), 2) - round($amount, 2)) < 0.005
            && strtoupper(Api_RecordData_Helper::getRecordCurrencyCode($invoice->getModule(), $invoice->get('currency_id'))) === strtoupper($currency);
    }

    /**
     * Returns the state of a subscription row for the portal result page.
     *
     * @param array $row       Row of df_api_subscriptions
     * @param int   $invoiceId First recorded CRM invoice
     * @return string paid, processing, open, expired or failed
     */
    protected function getPaymentStatus(array $row, int $invoiceId): string
    {
        if ($invoiceId > 0) {
            return Api_PaymentSession_Model::STATUS_PAID;
        }

        return match ($row['status']) {
            Api_PaymentSubscription_Model::STATUS_PENDING => Api_PaymentSession_Model::STATUS_OPEN,
            Api_PaymentSubscription_Model::STATUS_EXPIRED => Api_PaymentSession_Model::STATUS_EXPIRED,
            Api_PaymentSubscription_Model::STATUS_CANCELED, Api_PaymentSubscription_Model::STATUS_PAST_DUE => Api_PaymentSession_Model::STATUS_FAILED,
            default => Api_PaymentSession_Model::STATUS_PROCESSING,
        };
    }

    /**
     * Returns the regular amount of a subscription: the total of the order.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return float Amount in the currency of the order
     */
    protected function getRegularAmount(Vtiger_Record_Model $salesOrder): float
    {
        return round((float)$salesOrder->get('grand_total'), 2);
    }

    /**
     * Returns the sales order of a subscription row.
     *
     * @param array $row Row of df_api_subscriptions
     * @return Vtiger_Record_Model Sales order
     */
    protected function getSalesOrder(array $row): Vtiger_Record_Model
    {
        return Vtiger_Record_Model::getInstanceById((int)$row['salesorder_id'], 'SalesOrder');
    }

    /**
     * Returns the currency code of a sales order.
     *
     * @param Vtiger_Record_Model $salesOrder Sales order
     * @return string ISO 4217 code
     */
    protected function getCurrency(Vtiger_Record_Model $salesOrder): string
    {
        return Api_RecordData_Helper::getRecordCurrencyCode($salesOrder->getModule(), $salesOrder->get('currency_id'));
    }

    /**
     * Returns the Stripe client with the stored secret key.
     *
     * @return Core_StripeClient_Helper
     */
    protected function getClient(): Core_StripeClient_Helper
    {
        return new Core_StripeClient_Helper($this->settings->getStripeSecretKey());
    }
}
