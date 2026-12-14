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
 * Card payment of an invoice or a sales order from the customer portal through Stripe Checkout. The portal starts a
 * payment (start()), the customer pays on the Stripe page and returns; the payment is confirmed by reading the session
 * from Stripe after the return (getStatus()) or by the signed webhook (Api_PaymentWebhook_Model). A confirmed payment
 * becomes a received incoming payment, recorded once (Api_PaymentSession_Model::claimSession()). A paid sales order
 * first gets its invoice (Invoice_Record_Model::createFromSalesOrder()); the payment is recorded on the sales order
 * when incoming payments track sales orders (Core_PaymentSourceDocument_Model then counts it on the invoice), otherwise
 * on the invoice. Refunds made in Stripe become outgoing payments (refunds) of the same document (recordRefunds()).
 */
class Api_PaymentCard_Model
{
    public const GATEWAY = 'stripe';
    /** Modules that can be paid by card, with the field of their number and the label of the payment. */
    public const MODULES = [
        'Invoice' => ['number' => 'invoice_no', 'title' => 'LBL_PORTAL_PAYMENT_NOTE'],
        'SalesOrder' => ['number' => 'salesorder_no', 'title' => 'LBL_PORTAL_ORDER_PAYMENT_NOTE'],
    ];
    /** Sales order statuses that are never paid from the portal. */
    public const CLOSED_ORDER_STATUSES = ['Cancelled', 'Canceled'];
    /** Source of an invoice created from a paid sales order. */
    public const INVOICE_SOURCE = 'CUSTOMER PORTAL';
    /** Reasons why a card payment is not offered. */
    public const REASON_DISABLED = 'disabled';
    public const REASON_PAID = 'paid';
    public const REASON_CURRENCY = 'currency';
    public const REASON_INVOICED = 'invoiced';
    /** A recurring sales order is paid by a card subscription instead (Api_CardSubscription_Model). */
    public const REASON_SUBSCRIPTION = 'subscription';
    /** Payment method of the recorded payments. */
    public const PAYMENT_METHOD = 'Credit card';
    /** Payment method of the CRM payment for the Stripe payment method type; other types are Other. */
    public const PAYMENT_METHODS = [
        'card' => 'Credit card',
        'link' => 'Credit card',
        'paypal' => 'Paypal',
        'ideal' => 'Bank Transfer',
        'bancontact' => 'Bank Transfer',
        'eps' => 'Bank Transfer',
        'p24' => 'Bank Transfer',
        'blik' => 'Bank Transfer',
        'sepa_debit' => 'Bank Transfer',
        'sofort' => 'Bank Transfer',
        'giropay' => 'Bank Transfer',
        'customer_balance' => 'Bank Transfer',
    ];
    /** Payment method for a Stripe payment method type missing in PAYMENT_METHODS. */
    public const OTHER_PAYMENT_METHOD = 'Other';
    /** Stripe Checkout languages the portal languages map to. */
    public const CHECKOUT_LOCALES = ['sk' => 'sk', 'cz' => 'cs', 'de' => 'de', 'en' => 'en'];
    /** States of a Stripe dispute that still waits for evidence or a decision (inquiries included). */
    public const DISPUTE_OPEN_STATES = ['needs_response', 'under_review', 'warning_needs_response', 'warning_under_review'];

    protected Settings_CustomerPortal_Module_Model $settings;

    public function __construct()
    {
        $this->settings = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
    }

    /**
     * Returns the card payment model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Tells whether the document can be paid by card from the portal.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order visible to the contact
     * @return bool True when the card payment is offered
     */
    public function isAvailable(Vtiger_Record_Model $document): bool
    {
        return '' === $this->getUnavailableReason($document);
    }

    /**
     * Returns why a card payment is not offered: card payments are off (no key, or the payment modules are not
     * active), the document is paid or closed, a sales order already has an invoice (the invoice is paid instead) or is
     * paid by a card subscription, or the currency is not supported.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order visible to the contact
     * @return string Reason code, empty when the payment is offered
     */
    public function getUnavailableReason(Vtiger_Record_Model $document): string
    {
        $moduleName = $document->getModuleName();

        if ('' === $this->settings->getStripeSecretKey() || !vtlib_isModuleActive('IncomingPayment') || !isset(self::MODULES[$moduleName])) {
            return self::REASON_DISABLED;
        }

        if ('SalesOrder' === $moduleName && Api_CardSubscription_Model::getInstance()->isSubscriptionOrder($document)) {
            return self::REASON_SUBSCRIPTION;
        }

        if ('SalesOrder' === $moduleName && Invoice_Record_Model::fetchSalesOrderInvoiceId((int)$document->getId()) > 0) {
            return self::REASON_INVOICED;
        }

        if ($this->isClosed($document)) {
            return self::REASON_PAID;
        }

        if (null === Core_StripeClient_Helper::convertToMinorUnits(1.0, $this->getCurrency($document))) {
            return self::REASON_CURRENCY;
        }

        return '';
    }

    /**
     * Tells whether nothing is left to pay: a paid or closed invoice, a cancelled sales order, or no amount to pay.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order
     * @return bool True for a closed document
     */
    public function isClosed(Vtiger_Record_Model $document): bool
    {
        if ('Invoice' === $document->getModuleName()) {
            return Api_PaymentTransfer_Model::getInstance($document)->isClosed();
        }

        return in_array((string)$document->get('sostatus'), self::CLOSED_ORDER_STATUSES, true) || $this->getAmountToPay($document) <= 0;
    }

    /**
     * Returns the amount to pay: the balance when the document has one (invoices, and sales orders with the payment
     * integration), otherwise the total.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order
     * @return float Amount in the document currency
     */
    public function getAmountToPay(Vtiger_Record_Model $document): float
    {
        $hasBalance = $document->getModule()->getField('balance') && '' !== (string)$document->get('balance');

        return round((float)$document->get($hasBalance ? 'balance' : 'grand_total'), 2);
    }

    /**
     * Starts a card payment of the amount to pay and returns the address of the Stripe payment page.
     *
     * The customer returns to the portal page Core PaymentResult ($PORTAL_URL), with the parameter canceled=1 when the
     * payment page was left.
     *
     * @param Vtiger_Record_Model $document  Invoice or sales order visible to the contact
     * @param int                 $contactId Portal contact
     * @param string              $language  Language of the request, for example sk_sk
     * @return array ['redirect_url' => string, 'reference' => string]
     * @throws Exception LBL_PORTAL_CARD_UNAVAILABLE when the payment is not offered, LBL_INVITATION_NO_PORTAL_URL
     *                   without $PORTAL_URL, or the Stripe error
     */
    public function start(Vtiger_Record_Model $document, int $contactId, string $language): array
    {
        if (!$this->isAvailable($document)) {
            throw new Exception(vtranslate('LBL_PORTAL_CARD_UNAVAILABLE', 'Api'), Core_OperationError_Helper::VALIDATION_FAILED);
        }

        $portalUrl = rtrim((string)vglobal('PORTAL_URL'), '/');

        if ('' === $portalUrl) {
            throw new Exception(vtranslate('LBL_INVITATION_NO_PORTAL_URL', 'Api'), Core_OperationError_Helper::PORTAL_NOT_CONFIGURED);
        }

        $moduleName = $document->getModuleName();
        $returnUrl = $portalUrl . '/index.php?module=Core&view=PaymentResult';
        $currency = $this->getCurrency($document);
        $amount = $this->getAmountToPay($document);
        $number = $this->getDocumentNumber($document);
        $title = vtranslate(self::MODULES[$moduleName]['title'], 'Api', $number);
        $session = Api_PaymentSession_Model::getInstance()->createSession(self::GATEWAY, $contactId, $moduleName, (int)$document->getId(), $amount, $currency, $language);
        $params = [
            'mode' => 'payment',
            'client_reference_id' => $session['reference'],
            'success_url' => $this->addReference($returnUrl, $session['reference']),
            'cancel_url' => $this->addReference($returnUrl . '&canceled=1', $session['reference']),
            'locale' => self::CHECKOUT_LOCALES[substr($language, 0, 2)] ?? 'auto',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($currency),
                    'unit_amount' => Core_StripeClient_Helper::convertToMinorUnits($amount, $currency),
                    'product_data' => ['name' => $title],
                ],
            ]],
            'payment_intent_data' => ['description' => $title, 'metadata' => ['document' => $number]],
            'metadata' => ['reference' => $session['reference'], 'module' => $moduleName, 'record_id' => (string)$document->getId()],
        ];
        $email = (string)Vtiger_Record_Model::getInstanceById($contactId, 'Contacts')->get('email');

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $params['customer_email'] = $email;
        }

        $checkout = $this->getClient()->createCheckoutSession($params);
        Api_PaymentSession_Model::getInstance()->saveGatewaySessionId((int)$session['id'], (string)$checkout['id']);

        return ['redirect_url' => (string)$checkout['url'], 'reference' => $session['reference']];
    }

    /**
     * Returns the state of a payment of the contact after the return from Stripe, confirming it when Stripe reports
     * it as paid.
     *
     * @param string $reference Reference from the return address
     * @param int    $contactId Portal contact
     * @return array|null ['status' => paid|open|processing|expired|failed, 'module', 'id', 'amount' => {amount, currency},
     *                    'invoice' => {id, label, number} or null], null for an unknown reference or a payment of another
     *                    contact
     * @throws Exception The Stripe error
     */
    public function getStatus(string $reference, int $contactId): ?array
    {
        $sessions = Api_PaymentSession_Model::getInstance();
        $session = $sessions->getSessionByReference($reference);

        if (null === $session || (int)$session['contact_id'] !== $contactId) {
            return null;
        }

        $status = $this->confirmSession($session);
        $invoiceId = (int)($sessions->getSessionByReference($reference)['invoice_id'] ?? 0);

        return [
            'status' => $status,
            'module' => (string)$session['module'],
            'id' => (int)$session['record_id'],
            'amount' => ['amount' => (float)$session['amount'], 'currency' => (string)$session['currency']],
            'invoice' => $this->getInvoiceReference($invoiceId),
        ];
    }

    /**
     * Returns an invoice for the portal: id, record label and invoice number.
     *
     * @param int $invoiceId Invoice
     * @return array|null ['id' => int, 'label' => string, 'number' => string], null for no or a deleted invoice
     */
    public function getInvoiceReference(int $invoiceId): ?array
    {
        if ($invoiceId < 1 || !isRecordExists($invoiceId)) {
            return null;
        }

        return [
            'id' => $invoiceId,
            'label' => decode_html((string)Vtiger_Functions::getCRMRecordLabel($invoiceId)),
            'number' => decode_html((string)Vtiger_Record_Model::getInstanceById($invoiceId, 'Invoice')->get('invoice_no')),
        ];
    }

    /**
     * Confirms a payment session from Stripe by its session id (webhook).
     *
     * @param string $gatewaySessionId Checkout Session id
     * @return string Resulting status, empty for an unknown session
     * @throws Exception The Stripe error
     */
    public function confirmGatewaySession(string $gatewaySessionId): string
    {
        $session = Api_PaymentSession_Model::getInstance()->getSessionByGatewayId(self::GATEWAY, $gatewaySessionId);

        return null === $session ? '' : $this->confirmSession($session);
    }

    /**
     * Marks a payment session as failed (webhook: a delayed payment method was not paid).
     *
     * @param string $gatewaySessionId Checkout Session id
     * @return string Resulting status, empty for an unknown session
     */
    public function failGatewaySession(string $gatewaySessionId): string
    {
        $sessions = Api_PaymentSession_Model::getInstance();
        $session = $sessions->getSessionByGatewayId(self::GATEWAY, $gatewaySessionId);

        if (null === $session) {
            return '';
        }

        $sessions->saveFailed((int)$session['id']);

        return (string)($sessions->getSessionByGatewayId(self::GATEWAY, $gatewaySessionId)['status'] ?? '');
    }

    /**
     * Records the refunds Stripe made for a payment as outgoing payments (refunds) of its invoice, each refund once,
     * and notifies the owner of the invoice.
     *
     * @param string $paymentIntentId PaymentIntent of the refunded payment
     * @return int Number of newly recorded refunds, 0 for a payment not started from the portal
     * @throws Exception The Stripe error
     */
    public function recordRefunds(string $paymentIntentId): int
    {
        $session = $this->getPaidSession($paymentIntentId);

        if (null === $session) {
            return 0;
        }

        $invoiceId = (int)$session['invoice_id'];
        $refunds = Api_PaymentRefund_Model::getInstance();
        $recorded = 0;

        foreach ($this->getClient()->listRefunds($paymentIntentId) as $refund) {
            if ('succeeded' !== ($refund['status'] ?? '')) {
                continue;
            }

            $currency = strtoupper((string)$refund['currency']);
            $amount = Core_StripeClient_Helper::convertFromMinorUnits((int)$refund['amount'], $currency);
            $refundRowId = $refunds->claimRefund((string)$refund['id'], (int)$session['id'], $amount, $currency);

            if ($refundRowId < 1) {
                continue;
            }

            $paymentId = $this->createRefundPayment($session, (string)$refund['id'], $amount, $currency);
            $refunds->savePayment($refundRowId, $paymentId);
            $this->sendNotification(Vtiger_Record_Model::getInstanceById($invoiceId, 'Invoice'), 'REFUND', $amount, $currency, (int)$session['contact_id']);
            $recorded++;
        }

        return $recorded;
    }

    /**
     * Reads the Checkout Session from Stripe and records the payment when it is paid with the expected amount and
     * currency. The amount and the state always come from Stripe, never from the browser.
     *
     * @param array $session Session row
     * @return string Status of the session after the check
     * @throws Exception The Stripe error
     */
    protected function confirmSession(array $session): string
    {
        if (Api_PaymentSession_Model::STATUS_OPEN !== $session['status'] || empty($session['gateway_session_id'])) {
            return (string)$session['status'];
        }

        $checkout = $this->getClient()->retrieveCheckoutSession((string)$session['gateway_session_id']);

        if ('expired' === ($checkout['status'] ?? '')) {
            Api_PaymentSession_Model::getInstance()->saveExpired((int)$session['id']);

            return Api_PaymentSession_Model::STATUS_EXPIRED;
        }

        if (!$this->isPaidCheckout($checkout, $session)) {
            return Api_PaymentSession_Model::STATUS_OPEN;
        }

        $sessions = Api_PaymentSession_Model::getInstance();
        $transactionId = (string)($checkout['payment_intent'] ?? $checkout['id']);
        // Read before the claim: a Stripe error then leaves the session open and the webhook retry records it.
        $paymentMethod = $this->getPaymentMethod($transactionId);

        if (!$sessions->claimSession((int)$session['id'])) {
            return (string)($sessions->getSessionByReference((string)$session['reference'])['status'] ?? Api_PaymentSession_Model::STATUS_PROCESSING);
        }

        $invoice = $this->getInvoiceToPay($session);
        $document = $this->isPaidOnSalesOrder($session)
            ? Vtiger_Record_Model::getInstanceById((int)$session['record_id'], 'SalesOrder')
            : $invoice;
        $paymentId = $this->createPayment('IncomingPayment', $document, $invoice, 'LBL_PORTAL_CARD_PAYMENT_NAME', (float)$session['amount'], (string)$session['currency'], $transactionId, (int)$session['contact_id'], $paymentMethod);
        $sessions->savePaid((int)$session['id'], $paymentId, (int)$invoice->getId(), $transactionId);
        $this->sendNotification($invoice, 'PAYMENT', (float)$session['amount'], (string)$session['currency'], (int)$session['contact_id']);
        $this->sendReceipt($invoice, (float)$session['amount'], (string)$session['currency'], (int)$session['contact_id'], (string)($session['language'] ?? ''));

        return Api_PaymentSession_Model::STATUS_PAID;
    }

    /**
     * Returns the invoice the payment is recorded on: the paid invoice, or a new invoice of the paid sales order (its
     * existing invoice when one was created in the meantime).
     *
     * @param array $session Session row
     * @return Vtiger_Record_Model Invoice
     * @throws Exception When the invoice cannot be created
     */
    protected function getInvoiceToPay(array $session): Vtiger_Record_Model
    {
        if ('SalesOrder' !== $session['module']) {
            return Vtiger_Record_Model::getInstanceById((int)$session['record_id'], (string)$session['module']);
        }

        $invoiceId = Invoice_Record_Model::fetchSalesOrderInvoiceId((int)$session['record_id']);

        return $invoiceId > 0
            ? Vtiger_Record_Model::getInstanceById($invoiceId, 'Invoice')
            : Invoice_Record_Model::createFromSalesOrder((int)$session['record_id'], self::INVOICE_SOURCE);
    }

    /**
     * Tells whether the payment of a session is recorded on its sales order: incoming payments track the payments of
     * sales orders, so the invoice of the order counts them (Core_PaymentSourceDocument_Model) and both documents
     * show the payment.
     *
     * @param array $session Session row
     * @return bool True for a sales order paid by the IncomingPayment module
     * @throws Exception
     */
    protected function isPaidOnSalesOrder(array $session): bool
    {
        return 'SalesOrder' === $session['module'] && 'IncomingPayment' === Core_PaymentDocumentBalance_Model::getPayingModule('SalesOrder');
    }

    /**
     * Tells whether a Checkout Session is complete and paid with the amount and currency of the session row.
     *
     * @param array $checkout Checkout Session from Stripe
     * @param array $session  Session row
     * @return bool True for a paid session that matches
     */
    protected function isPaidCheckout(array $checkout, array $session): bool
    {
        $expectedAmount = Core_StripeClient_Helper::convertToMinorUnits((float)$session['amount'], (string)$session['currency']);

        return 'complete' === ($checkout['status'] ?? '')
            && 'paid' === ($checkout['payment_status'] ?? '')
            && strtoupper((string)($checkout['currency'] ?? '')) === strtoupper((string)$session['currency'])
            && (int)($checkout['amount_total'] ?? -1) === $expectedAmount;
    }

    /**
     * Records a dispute (chargeback) of a payment started from the portal, read again from Stripe: an opened dispute
     * notifies the owner of the invoice with the reason and the deadline for evidence, a won one notifies again, and a
     * lost one is recorded once as an outgoing payment of the disputed amount, like a refund, and notified.
     *
     * @param string $disputeId Dispute id of Stripe (dp_...)
     * @return string Result for the webhook answer
     * @throws Exception The Stripe error or when the payment cannot be saved
     */
    public function recordDispute(string $disputeId): string
    {
        $dispute = $this->getClient()->retrieveDispute($disputeId);
        $session = $this->getPaidSession((string)($dispute['payment_intent'] ?? ''));

        if (null === $session) {
            return 'Unknown payment';
        }

        $invoice = Vtiger_Record_Model::getInstanceById((int)$session['invoice_id'], 'Invoice');
        $currency = strtoupper((string)($dispute['currency'] ?? ''));
        $amount = Core_StripeClient_Helper::convertFromMinorUnits((int)($dispute['amount'] ?? 0), $currency);
        $status = (string)($dispute['status'] ?? '');

        if ('lost' === $status) {
            $refunds = Api_PaymentRefund_Model::getInstance();
            // A lost dispute takes the money back like a refund, so it is claimed in the refunds by its dispute id.
            $refundRowId = $refunds->claimRefund($disputeId, (int)$session['id'], $amount, $currency);

            if ($refundRowId < 1) {
                return 'Dispute already recorded';
            }

            $refunds->savePayment($refundRowId, $this->createRefundPayment($session, $disputeId, $amount, $currency, 'LBL_PORTAL_CARD_DISPUTE_NAME'));
            $this->sendNotification($invoice, 'DISPUTE_LOST', $amount, $currency, (int)$session['contact_id']);

            return 'Dispute lost';
        }

        if ('won' === $status) {
            $this->sendNotification($invoice, 'DISPUTE_WON', $amount, $currency, (int)$session['contact_id']);

            return 'Dispute won';
        }

        if (in_array($status, self::DISPUTE_OPEN_STATES, true)) {
            $this->sendNotification($invoice, 'DISPUTE_OPENED', $amount, $currency, (int)$session['contact_id'], $this->getDisputeNotes($invoice, $dispute));

            return 'Dispute opened';
        }

        return 'Ignored';
    }

    /**
     * Returns the paid session of a payment started from the portal (a card payment or a subscription invoice) with
     * the invoice that received it.
     *
     * @param string $paymentIntentId PaymentIntent of the payment (pi_...)
     * @return array|null Session row with invoice_id, null for a payment not started from the portal
     */
    protected function getPaidSession(string $paymentIntentId): ?array
    {
        if ('' === $paymentIntentId) {
            return null;
        }

        $sessions = Api_PaymentSession_Model::getInstance();
        $session = $sessions->getSessionByTransactionId(self::GATEWAY, $paymentIntentId)
            ?? Api_CardSubscription_Model::getInstance()->getPaidSession($paymentIntentId);
        $invoiceId = null === $session ? 0 : $sessions->getPaidInvoiceId($session);

        if ($invoiceId < 1 || !isRecordExists($invoiceId)) {
            return null;
        }

        $session['invoice_id'] = $invoiceId;

        return $session;
    }

    /**
     * Returns the lines added to the notification of an opened dispute in the language of the owner of the invoice:
     * the reason the bank gave and the deadline for evidence in the Stripe Dashboard.
     *
     * @param Vtiger_Record_Model $invoice Invoice
     * @param array               $dispute Dispute of Stripe
     * @return string[] Plain-text lines
     */
    protected function getDisputeNotes(Vtiger_Record_Model $invoice, array $dispute): array
    {
        $notes = [];
        $reason = (string)($dispute['reason'] ?? '');
        $dueBy = (int)($dispute['evidence_details']['due_by'] ?? 0);

        if ('' !== $reason) {
            $notes[] = sprintf($this->translateForOwner($invoice, 'LBL_PORTAL_CARD_DISPUTE_REASON'), $reason);
        }

        if ($dueBy > 0) {
            $notes[] = sprintf($this->translateForOwner($invoice, 'LBL_PORTAL_CARD_DISPUTE_DUE'), $this->getOwnerDateTime($invoice, $dueBy));
        }

        return $notes;
    }

    /**
     * Formats a moment of the gateway (Unix timestamp) as the date and time in the time zone and date format of the
     * owner of a document, like the Stripe Dashboard shows it to the owner; a group owner uses the current user.
     *
     * @param Vtiger_Record_Model $document  Invoice or sales order
     * @param int                 $timestamp Unix timestamp
     * @return string Date and time, for example 19.12.2026 00:59
     */
    protected function getOwnerDateTime(Vtiger_Record_Model $document, int $timestamp): string
    {
        $owner = $this->getOwnerUser($document);
        // The timestamp is converted once: from the database time zone of the application to the owner's time zone.
        $dateTime = DateTimeField::convertToUserTimeZone(date('Y-m-d H:i:s', $timestamp), $owner);

        return DateTimeField::convertToUserFormat($dateTime->format('Y-m-d'), $owner) . ' ' . $dateTime->format('H:i');
    }

    /**
     * Returns the user who owns a document.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order
     * @return Users|null Owner, null when a group owns the document
     */
    protected function getOwnerUser(Vtiger_Record_Model $document): ?Users
    {
        $ownerId = (int)$document->get('assigned_user_id');

        if ($ownerId < 1 || 'Users' !== vtws_getOwnerType($ownerId)) {
            return null;
        }

        $owner = CRMEntity::getInstance('Users');
        $owner->retrieveCurrentUserInfoFromFile($ownerId);

        return $owner;
    }

    /**
     * Records a refund of Stripe as an outgoing payment (refund) of the document of the refunded payment (the sales
     * order or the invoice), named after the invoice.
     *
     * @param array  $session   Session row of the refunded payment
     * @param string $refundId  Refund id (re_...) or lost dispute id (dp_...) of Stripe
     * @param float  $amount    Refunded amount
     * @param string $currency  ISO 4217 code
     * @param string $nameLabel Label of the payment name (Api)
     * @return int Outgoing payment record id
     * @throws Exception When the payment cannot be saved
     */
    protected function createRefundPayment(array $session, string $refundId, float $amount, string $currency, string $nameLabel = 'LBL_PORTAL_CARD_REFUND_NAME'): int
    {
        $invoice = Vtiger_Record_Model::getInstanceById((int)$session['invoice_id'], 'Invoice');
        $paymentId = (int)$session['payment_id'];
        $payment = $paymentId > 0 && isRecordExists($paymentId) ? Vtiger_Record_Model::getInstanceById($paymentId, 'IncomingPayment') : null;
        $documentId = null === $payment ? 0 : (int)$payment->get('reference_id');
        $document = $documentId > 0 && isRecordExists($documentId) ? Vtiger_Record_Model::getInstanceById($documentId) : $invoice;
        // A refund goes back the way the customer paid.
        $paymentMethod = null === $payment ? '' : decode_html((string)$payment->get('payment_method'));

        return $this->createPayment('OutgoingPayment', $document, $invoice, $nameLabel, $amount, $currency, $refundId, (int)$session['contact_id'], '' !== $paymentMethod ? $paymentMethod : self::PAYMENT_METHOD);
    }

    /**
     * Returns the payment method of the CRM payment for a Stripe payment: card (also Apple Pay, Google Pay, Link)
     * Credit card, bank payments (iDEAL, Bancontact, EPS, Przelewy24, BLIK, SEPA Direct Debit…) Bank Transfer,
     * PayPal Paypal and other types Other. Without a PaymentIntent (a free invoice) it is Credit card.
     *
     * @param string $transactionId PaymentIntent id (pi_...) or another Stripe id
     * @return string Value of the payment method picklist
     * @throws Exception The Stripe error while reading the PaymentIntent
     */
    public function getPaymentMethod(string $transactionId): string
    {
        if (!str_starts_with($transactionId, 'pi_')) {
            return self::PAYMENT_METHOD;
        }

        $type = (string)($this->getClient()->retrievePaymentIntent($transactionId, ['payment_method'])['payment_method']['type'] ?? '');

        if ('' === $type) {
            return self::PAYMENT_METHOD;
        }

        return self::PAYMENT_METHODS[$type] ?? self::OTHER_PAYMENT_METHOD;
    }

    /**
     * Saves a payment of a payment module for a document (the invoice or its sales order) with the paying contact and
     * the organization of the invoice, named after the invoice, dated today and owned by the owner of the invoice. Its
     * status is Received because the payment date is today.
     *
     * @param string              $moduleName    IncomingPayment or OutgoingPayment
     * @param Vtiger_Record_Model $document      Document the payment applies to (reference)
     * @param Vtiger_Record_Model $invoice       Invoice of the payment
     * @param string              $nameLabel     Label of the payment name (Api)
     * @param float               $amount        Amount
     * @param string              $currency      ISO 4217 code
     * @param string              $transactionId Transaction id of Stripe
     * @param int                 $contactId     Paying contact
     * @param string              $paymentMethod Value of the payment method picklist (getPaymentMethod())
     * @return int Payment record id
     * @throws Exception When the payment cannot be saved
     */
    public function createPayment(string $moduleName, Vtiger_Record_Model $document, Vtiger_Record_Model $invoice, string $nameLabel, float $amount, string $currency, string $transactionId, int $contactId, string $paymentMethod = self::PAYMENT_METHOD): int
    {
        $today = DateTimeField::convertToUserFormat(date('Y-m-d'));
        $payment = Vtiger_Record_Model::getCleanInstance($moduleName);
        $payment->set('payment_name', sprintf($this->translateForOwner($invoice, $nameLabel), decode_html((string)$invoice->get('invoice_no'))));
        // The save stores currency values as given (CurrencyField::getDBInsertedValue() only casts to float), so the
        // amount is passed in the database format, never in the number format of the user.
        $payment->set('payment_amount', number_format($amount, 2, '.', ''));
        $payment->set(Core_PaymentConfig_Helper::FIELD_AMOUNT_CURRENCY, $this->getCurrencyId($currency));
        $payment->set('payment_date', $today);
        $payment->set('due_date', $today);
        $payment->set('payment_method', $paymentMethod);
        $payment->set('transaction_id', $transactionId);
        $payment->set('reference_id', (string)$document->getId());
        // The paying contact and the organization of the invoice, as on a payment entered in the CRM.
        $payment->set('contact_id', $contactId);
        $payment->set('related_to', (int)$invoice->get('account_id'));
        $payment->set('assigned_user_id', (int)$invoice->get('assigned_user_id'));
        $payment->save();

        return (int)$payment->getId();
    }

    /**
     * Sends the owner of a document an e-mail about a card payment, a refund, a dispute or a change of a card
     * subscription, when Settings → Customer Portal turns the notification on and the owner is a user with an e-mail
     * address.
     *
     * @param Vtiger_Record_Model $document  Invoice (payments, refunds, disputes) or sales order (subscription changes)
     * @param string              $type      PAYMENT, REFUND, DISPUTE_OPENED, DISPUTE_WON, DISPUTE_LOST, SUBSCRIPTION_FAILED,
     *                                       SUBSCRIPTION_ENDING or SUBSCRIPTION_CANCELED
     * @param float               $amount    Amount
     * @param string              $currency  ISO 4217 code
     * @param int                 $contactId Paying contact
     * @param string[]            $notes     Plain-text lines added below the message, for example the reason of a cancellation
     * @return void
     */
    public function sendNotification(Vtiger_Record_Model $document, string $type, float $amount, string $currency, int $contactId, array $notes = []): void
    {
        $owner = $this->settings->getPaymentCardSettings()['notify'] ? $this->getOwnerUser($document) : null;
        $email = null === $owner ? '' : (string)$owner->email1;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $number = $this->getDocumentNumber($document);
        // The amount is in the payment currency, so it is only formatted with the number format of the owner.
        $formattedAmount = CurrencyField::convertToUserFormat($amount, $owner, true, false, true) . ' ' . $currency;
        $contact = decode_html((string)Vtiger_Functions::getCRMRecordLabel($contactId));
        $url = rtrim((string)vglobal('site_URL'), '/') . '/index.php?module=' . $document->getModuleName() . '&view=Detail&record=' . $document->getId();
        $subject = sprintf($this->translateForOwner($document, 'LBL_PORTAL_CARD_' . $type . '_SUBJECT'), $number, $formattedAmount);
        $body = '<p>' . htmlspecialchars(sprintf($this->translateForOwner($document, 'LBL_PORTAL_CARD_' . $type . '_BODY'), $contact, $formattedAmount, $number), ENT_QUOTES) . '</p>';

        foreach ($notes as $note) {
            $body .= '<p>' . nl2br(htmlspecialchars($note, ENT_QUOTES)) . '</p>';
        }

        $body .= '<p><a href="' . htmlspecialchars($url, ENT_QUOTES) . '">' . htmlspecialchars($this->translateForOwner($document, 'Invoice' === $document->getModuleName() ? 'LBL_PORTAL_CARD_NOTIFY_LINK' : 'LBL_PORTAL_CARD_NOTIFY_ORDER_LINK'), ENT_QUOTES) . '</a></p>';

        Api_PortalMail_Helper::sendNotification($email, $subject, $body);
    }

    /**
     * Sends the customer the confirmation of a card payment with the paid invoice as the PDF of its customer portal
     * template, when Settings → Customer Portal allows it. Called once per payment, after the payment was recorded.
     * An invoice already e-mailed from the CRM with a PDF is not attached again (isInvoicePdfSent()).
     *
     * @param Vtiger_Record_Model $invoice   Paid invoice
     * @param float               $amount    Paid amount
     * @param string              $currency  ISO 4217 code
     * @param int                 $contactId Paying contact
     * @param string              $language  Portal language saved when the payment started; the CRM default when empty
     * @return void
     */
    public function sendReceipt(Vtiger_Record_Model $invoice, float $amount, string $currency, int $contactId, string $language): void
    {
        $email = $this->settings->getPaymentCardSettings()['receipt'] ? $this->getReceiptEmail($contactId) : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $language = '' !== $language ? $language : (string)vglobal('default_language');
        $attachment = $this->hasInvoicePdf($invoice, $contactId) && !$this->isInvoicePdfSent($invoice)
            ? (new PDFMaker_PDFMaker_Model())->getPdfDocument((int)$invoice->getId(), 'Invoice', $language)
            : null;

        if (null !== $attachment) {
            $attachment['name'] .= '.pdf';
        }

        Api_PortalMail_Helper::sendPaymentReceipt($contactId, $email, $language, $this->getDocumentNumber($invoice), $this->formatPaidAmount($amount, $currency), $attachment);
    }

    /**
     * Formats a paid amount for the customer with the minor units of its currency (49,00 EUR, 1 200 JPY) and the
     * separators of the current (portal) user, without any conversion.
     *
     * @param float  $amount   Amount in the payment currency
     * @param string $currency ISO 4217 code
     * @return string Amount with the currency code
     */
    public function formatPaidAmount(float $amount, string $currency): string
    {
        $currency = strtoupper($currency);
        $decimals = match (true) {
            in_array($currency, Core_StripeClient_Helper::ZERO_DECIMAL_CURRENCIES, true) => 0,
            in_array($currency, Core_StripeClient_Helper::THREE_DECIMAL_CURRENCIES, true) => 3,
            default => 2,
        };
        $user = Users_Record_Model::getCurrentUserModel();
        $decimalSeparator = decode_html((string)$user->get('currency_decimal_separator'));
        $groupingSeparator = decode_html((string)$user->get('currency_grouping_separator'));

        return number_format($amount, $decimals, '' !== $decimalSeparator ? $decimalSeparator : '.', $groupingSeparator) . ' ' . $currency;
    }

    /**
     * Returns the address for the e-mails of a contact after a payment: the stored portal user name of an active
     * portal login, otherwise the e-mail of the contact (a renewal can be paid after the portal access ended).
     *
     * @param int $contactId Contact
     * @return string E-mail, empty when none
     */
    public function getReceiptEmail(int $contactId): string
    {
        $login = Contacts_PortalInfo_Model::getInstance()->retrieveActiveLogin($contactId);

        if (null !== $login) {
            return (string)$login['user_name'];
        }

        return isRecordExists($contactId) ? (string)Vtiger_Record_Model::getInstanceById($contactId, 'Contacts')->get('email') : '';
    }

    /**
     * Tells whether the invoice was already e-mailed from the CRM with a PDF attachment (an Emails record related to
     * it, sent successfully with PDF Maker templates), so the payment confirmation does not attach it again.
     *
     * @param Vtiger_Record_Model $invoice Invoice
     * @return bool True when the customer already received the invoice PDF by e-mail
     */
    public function isInvoicePdfSent(Vtiger_Record_Model $invoice): bool
    {
        return vtlib_isModuleActive('ITS4YouEmails')
            && Vtiger_Module_Model::getInstance('ITS4YouEmails')->hasSentPdfEmail((int)$invoice->getId());
    }

    /**
     * Tells whether the invoice can be attached as the PDF of its customer portal template, like the portal download.
     *
     * @param Vtiger_Record_Model $invoice   Invoice
     * @param int                 $contactId Paying contact
     * @return bool
     */
    public function hasInvoicePdf(Vtiger_Record_Model $invoice, int $contactId): bool
    {
        return Api_PortalPolicy_Model::getInstance($contactId)->isPdfModule('Invoice')
            && null === Vtiger_Module_Model::getInstance('PDFMaker')->getPdfExportDenyReason((int)$invoice->getId());
    }

    /**
     * Translates an Api label into the language of the owner of the invoice (the CRM default language when the owner
     * has none), so payments and notifications for CRM users never depend on the customer's portal language.
     *
     * @param Vtiger_Record_Model $invoice    Invoice or sales order
     * @param string              $label      Label
     * @param string              $moduleName Module of the label
     * @return string Translation
     */
    public function translateForOwner(Vtiger_Record_Model $invoice, string $label, string $moduleName = 'Api'): string
    {
        $ownerId = (int)$invoice->get('assigned_user_id');
        $ownerLanguage = $ownerId > 0 && 'Users' === vtws_getOwnerType($ownerId)
            ? (string)Users_Record_Model::getInstanceById($ownerId, 'Users')->get('language')
            : '';
        $language = '' !== $ownerLanguage ? $ownerLanguage : (string)vglobal('default_language');

        return Vtiger_Language_Handler::getLanguageTranslatedString($language, $label, $moduleName)
            ?? Vtiger_Language_Handler::getLanguageTranslatedString('en_us', $label, $moduleName)
            ?? $label;
    }

    /**
     * Returns the number of a document, for example INV42 or SO14.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order
     * @return string Number
     */
    public function getDocumentNumber(Vtiger_Record_Model $document): string
    {
        return decode_html((string)$document->get(self::MODULES[$document->getModuleName()]['number']));
    }

    /**
     * Adds the payment reference to a portal address.
     *
     * @param string $url       Address
     * @param string $reference Payment reference
     * @return string Address with payment=reference
     */
    protected function addReference(string $url, string $reference): string
    {
        return $url . (str_contains($url, '?') ? '&' : '?') . 'payment=' . $reference;
    }

    /**
     * Returns the currency code of the document.
     *
     * @param Vtiger_Record_Model $document Invoice or sales order
     * @return string ISO 4217 code
     */
    protected function getCurrency(Vtiger_Record_Model $document): string
    {
        return Api_RecordData_Helper::getRecordCurrencyCode($document->getModule(), $document->get('currency_id'));
    }

    /**
     * Returns the id of an active currency.
     *
     * @param string $code ISO 4217 code
     * @return int Currency id, 0 when the currency is not active
     */
    protected function getCurrencyId(string $code): int
    {
        foreach (getAllCurrencies() ?: [] as $currency) {
            if ($currency['currencycode'] === $code) {
                return (int)$currency['curid'];
            }
        }

        return 0;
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
