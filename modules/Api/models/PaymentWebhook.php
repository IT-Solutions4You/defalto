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
 * Webhook of the payment gateway (modules/Api/webhook.php?gateway=stripe). It accepts only events signed with the
 * webhook signing secret of Settings → Customer Portal and only handles payments started from the portal: the
 * payment state and the refunds are always read again from Stripe (Api_PaymentCard_Model::confirmGatewaySession(),
 * recordRefunds(), recordDispute()); a failed delayed payment closes its session. Card subscriptions (Api_CardSubscription_Model) are
 * confirmed by the same checkout events and kept up to date by the invoice and subscription events.
 */
class Api_PaymentWebhook_Model
{
    /** Events that may complete a payment or close its page. */
    public const CONFIRM_EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'];
    /** Event of a delayed payment method that was not paid. */
    public const FAILED_EVENT = 'checkout.session.async_payment_failed';
    /** Event of a full or partial refund of a payment. */
    public const REFUND_EVENT = 'charge.refunded';
    /** Events of an opened and a decided dispute (chargeback) of a payment. */
    public const DISPUTE_EVENTS = ['charge.dispute.created', 'charge.dispute.closed'];
    /** Event of a paid invoice of a subscription (also each renewal). */
    public const INVOICE_PAID_EVENT = 'invoice.paid';
    /** Events of an unpaid invoice of a subscription. */
    public const INVOICE_FAILED_EVENTS = ['invoice.payment_failed', 'invoice.payment_action_required'];
    /** Events of a changed or ended subscription. */
    public const SUBSCRIPTION_EVENTS = ['customer.subscription.updated', 'customer.subscription.deleted'];

    /**
     * Handles one webhook request.
     *
     * @param string $gateway   Gateway from the address
     * @param string $payload   Raw request body
     * @param string $signature Value of the Stripe-Signature header
     * @return array [HTTP status, message]
     * @throws Exception The Stripe error while reading the session (Stripe then retries the event)
     */
    public function process(string $gateway, string $payload, string $signature): array
    {
        if (Api_PaymentCard_Model::GATEWAY !== $gateway) {
            return [404, 'Unknown gateway'];
        }

        $settings = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');

        if (!Core_StripeClient_Helper::isValidWebhookSignature($payload, $signature, $settings->getStripeWebhookSecret())) {
            return [400, 'Invalid signature'];
        }

        $event = json_decode($payload, true);
        $type = (string)($event['type'] ?? '');
        $object = (array)($event['data']['object'] ?? []);
        $objectId = (string)($object['id'] ?? '');

        if (self::REFUND_EVENT === $type) {
            return $this->processRefund((string)($object['payment_intent'] ?? ''));
        }

        if (in_array($type, self::DISPUTE_EVENTS, true)) {
            return $this->processDispute($objectId);
        }

        if (self::INVOICE_PAID_EVENT === $type || in_array($type, self::INVOICE_FAILED_EVENTS, true)) {
            return $this->processSubscriptionInvoice($type, $objectId);
        }

        if (in_array($type, self::SUBSCRIPTION_EVENTS, true) && str_starts_with($objectId, 'sub_')) {
            $this->activatePortalUser();

            return [200, Api_CardSubscription_Model::getInstance()->recordSubscriptionChange($objectId)];
        }

        $isSessionEvent = in_array($type, self::CONFIRM_EVENTS, true) || self::FAILED_EVENT === $type;

        if (!$isSessionEvent || !str_starts_with($objectId, 'cs_')) {
            return [200, 'Ignored'];
        }

        $this->activatePortalUser();
        $card = Api_PaymentCard_Model::getInstance();
        $status = self::FAILED_EVENT === $type ? $card->failGatewaySession($objectId) : $card->confirmGatewaySession($objectId);

        if ('' === $status) {
            $status = Api_CardSubscription_Model::getInstance()->confirmGatewaySession($objectId);
        }

        return [200, '' === $status ? 'Unknown session' : 'Session ' . $status];
    }

    /**
     * Records the refunds of a payment started from the portal.
     *
     * @param string $paymentIntentId PaymentIntent of the refunded charge
     * @return array [HTTP status, message]
     * @throws Exception The Stripe error while reading the refunds (Stripe then retries the event)
     */
    protected function processRefund(string $paymentIntentId): array
    {
        if (!str_starts_with($paymentIntentId, 'pi_')) {
            return [200, 'Ignored'];
        }

        $this->activatePortalUser();
        $recorded = Api_PaymentCard_Model::getInstance()->recordRefunds($paymentIntentId);

        return [200, 'Refunds recorded: ' . $recorded];
    }

    /**
     * Records an opened or decided dispute of a payment started from the portal.
     *
     * @param string $disputeId Dispute id of Stripe
     * @return array [HTTP status, message]
     * @throws Exception The Stripe error while reading the dispute (Stripe then retries the event)
     */
    protected function processDispute(string $disputeId): array
    {
        if (!preg_match('/^(dp|du)_/', $disputeId)) {
            return [200, 'Ignored'];
        }

        $this->activatePortalUser();

        return [200, Api_PaymentCard_Model::getInstance()->recordDispute($disputeId)];
    }

    /**
     * Records a paid invoice of a subscription, or a failed payment of one.
     *
     * @param string $type      Event type
     * @param string $invoiceId Invoice id of Stripe
     * @return array [HTTP status, message]
     * @throws Exception The Stripe error while reading the invoice (Stripe then retries the event)
     */
    protected function processSubscriptionInvoice(string $type, string $invoiceId): array
    {
        if (!str_starts_with($invoiceId, 'in_')) {
            return [200, 'Ignored'];
        }

        $this->activatePortalUser();
        $subscriptions = Api_CardSubscription_Model::getInstance();

        return [200, self::INVOICE_PAID_EVENT === $type ? $subscriptions->recordInvoice($invoiceId) : $subscriptions->recordFailedInvoice($invoiceId)];
    }

    /**
     * Runs the confirmation as the portal API user, like the portal requests.
     *
     * @return void
     * @throws Exception PORTAL_NOT_CONFIGURED when no portal user is selected
     */
    protected function activatePortalUser(): void
    {
        global $current_user;

        $userId = Settings_CustomerPortal_PortalUser_Model::getValidUserId();

        if ($userId < 1) {
            throw new Exception('The portal API user is not set', Core_OperationError_Helper::PORTAL_NOT_CONFIGURED);
        }

        $current_user = CRMEntity::getInstance('Users');
        $current_user->retrieveCurrentUserInfoFromFile($userId);
        vglobal('current_user', $current_user);
    }
}
