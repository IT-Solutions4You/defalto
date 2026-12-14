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
 * Minimal client of the Stripe API for card payments on the hosted Stripe Checkout page: creating and reading
 * Checkout Sessions and verifying signed webhook events. Card details never reach the CRM.
 * See https://docs.stripe.com/api/checkout/sessions and https://docs.stripe.com/webhooks.
 */
class Core_StripeClient_Helper
{
    public const API_URL = 'https://api.stripe.com/v1/';
    /** Webhook events older than this many seconds are refused (replay protection). */
    public const WEBHOOK_TOLERANCE = 300;
    /** Currencies without minor units in Stripe. */
    public const ZERO_DECIMAL_CURRENCIES = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];
    /** Currencies with three decimals, not supported for portal payments. */
    public const THREE_DECIMAL_CURRENCIES = ['BHD', 'JOD', 'KWD', 'OMR', 'TND'];

    protected string $secretKey;

    /**
     * @param string $secretKey Secret API key (sk_test_..., sk_live_... or a restricted rk_ key)
     */
    public function __construct(string $secretKey)
    {
        $this->secretKey = $secretKey;
    }

    /**
     * Tells whether a value looks like a Stripe secret API key.
     *
     * @param string $key Key
     * @return bool True for sk_ or rk_ test or live keys
     */
    public static function isSecretKey(string $key): bool
    {
        return 1 === preg_match('/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/', $key);
    }

    /**
     * Tells whether a value looks like a webhook signing secret.
     *
     * @param string $secret Secret
     * @return bool True for whsec_ secrets
     */
    public static function isWebhookSecret(string $secret): bool
    {
        return 1 === preg_match('/^whsec_[A-Za-z0-9+\/=]{10,}$/', $secret);
    }

    /**
     * Tells whether a secret key belongs to the test mode.
     *
     * @param string $key Secret API key
     * @return bool True for a test key
     */
    public static function isTestKey(string $key): bool
    {
        return 1 === preg_match('/^(sk|rk)_test_/', $key);
    }

    /**
     * Converts an amount to the smallest currency unit Stripe expects (cents for EUR).
     *
     * @param float  $amount   Amount
     * @param string $currency ISO 4217 code
     * @return int|null Amount in minor units, null for unsupported three-decimal currencies
     */
    public static function convertToMinorUnits(float $amount, string $currency): ?int
    {
        $currency = strtoupper($currency);

        if (in_array($currency, self::THREE_DECIMAL_CURRENCIES, true)) {
            return null;
        }

        return in_array($currency, self::ZERO_DECIMAL_CURRENCIES, true) ? (int)round($amount) : (int)round($amount * 100);
    }

    /**
     * Converts an amount in minor units back to the currency amount.
     *
     * @param int    $amount   Amount in minor units
     * @param string $currency ISO 4217 code
     * @return float Amount
     */
    public static function convertFromMinorUnits(int $amount, string $currency): float
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL_CURRENCIES, true) ? (float)$amount : $amount / 100;
    }

    /**
     * Creates a Checkout Session.
     *
     * @param array $params Session parameters (nested arrays are sent in the form encoding Stripe uses)
     * @return array Session object
     * @throws Exception With the Stripe error message
     */
    public function createCheckoutSession(array $params): array
    {
        return $this->request('POST', 'checkout/sessions', $params);
    }

    /**
     * Reads a Checkout Session.
     *
     * @param string $sessionId Session id (cs_...)
     * @return array Session object
     * @throws Exception With the Stripe error message
     */
    public function retrieveCheckoutSession(string $sessionId): array
    {
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) {
            throw new Exception('Invalid Checkout Session id');
        }

        return $this->request('GET', 'checkout/sessions/' . $sessionId);
    }

    /**
     * Returns the refunds of a payment (PaymentIntent), newest first.
     *
     * @param string $paymentIntentId PaymentIntent id (pi_...)
     * @return array Refund objects
     * @throws Exception With the Stripe error message
     */
    public function listRefunds(string $paymentIntentId): array
    {
        if (!preg_match('/^pi_[A-Za-z0-9_]+$/', $paymentIntentId)) {
            throw new Exception('Invalid PaymentIntent id');
        }

        return (array)($this->request('GET', 'refunds', ['payment_intent' => $paymentIntentId, 'limit' => 100])['data'] ?? []);
    }

    /**
     * Reads a subscription.
     *
     * @param string $subscriptionId Subscription id (sub_...)
     * @param array  $expand         Fields to expand, for example ['latest_invoice']
     * @return array Subscription object
     * @throws Exception With the Stripe error message
     */
    public function retrieveSubscription(string $subscriptionId, array $expand = []): array
    {
        return $this->request('GET', 'subscriptions/' . $this->getValidId($subscriptionId, 'sub'), $expand ? ['expand' => $expand] : []);
    }

    /**
     * Cancels a subscription at the end of the paid period, or immediately.
     *
     * @param string $subscriptionId Subscription id (sub_...)
     * @param bool   $atPeriodEnd    True to stop at the end of the paid period
     * @return array Subscription object
     * @throws Exception With the Stripe error message
     */
    public function cancelSubscription(string $subscriptionId, bool $atPeriodEnd): array
    {
        $subscriptionId = $this->getValidId($subscriptionId, 'sub');

        return $atPeriodEnd
            ? $this->request('POST', 'subscriptions/' . $subscriptionId, ['cancel_at_period_end' => 'true'])
            : $this->request('DELETE', 'subscriptions/' . $subscriptionId);
    }

    /**
     * Reads an invoice of a subscription.
     *
     * @param string $invoiceId Invoice id (in_...)
     * @return array Invoice object
     * @throws Exception With the Stripe error message
     */
    public function retrieveInvoice(string $invoiceId): array
    {
        return $this->request('GET', 'invoices/' . $this->getValidId($invoiceId, 'in'));
    }

    /**
     * Reads a payment (PaymentIntent).
     *
     * @param string $paymentIntentId PaymentIntent id (pi_...)
     * @param array  $expand          Fields to expand, for example ['payment_method']
     * @return array PaymentIntent object
     * @throws Exception With the Stripe error message
     */
    public function retrievePaymentIntent(string $paymentIntentId, array $expand = []): array
    {
        return $this->request('GET', 'payment_intents/' . $this->getValidId($paymentIntentId, 'pi'), $expand ? ['expand' => $expand] : []);
    }

    /**
     * Reads a dispute (chargeback) of a payment.
     *
     * @param string $disputeId Dispute id (dp_... or du_...)
     * @return array Dispute object
     * @throws Exception With the Stripe error message
     */
    public function retrieveDispute(string $disputeId): array
    {
        return $this->request('GET', 'disputes/' . $this->getValidId($disputeId, '(dp|du)'));
    }

    /**
     * Creates a session of the Stripe customer portal, where the customer changes the card or cancels subscriptions.
     *
     * @param string $customerId Customer id (cus_...)
     * @param string $returnUrl  Address the portal links back to
     * @return array Session object with url
     * @throws Exception With the Stripe error message
     */
    public function createBillingPortalSession(string $customerId, string $returnUrl): array
    {
        return $this->request('POST', 'billing_portal/sessions', ['customer' => $this->getValidId($customerId, 'cus'), 'return_url' => $returnUrl]);
    }

    /**
     * Checks the format of a Stripe object id before it is put into a request path.
     *
     * @param string $id     Object id
     * @param string $prefix Expected prefix, for example sub
     * @return string Id
     * @throws Exception For an invalid id
     */
    protected function getValidId(string $id, string $prefix): string
    {
        if (!preg_match('/^' . $prefix . '_[A-Za-z0-9_]+$/', $id)) {
            throw new Exception('Invalid Stripe id');
        }

        return $id;
    }

    /**
     * Verifies the Stripe-Signature header of a webhook request (HMAC-SHA256 of "timestamp.payload" with the signing
     * secret, any v1 signature may match) and the age of the event.
     *
     * @param string   $payload   Raw request body
     * @param string   $header    Value of the Stripe-Signature header
     * @param string   $secret    Webhook signing secret (whsec_...)
     * @param int|null $now       Current time, for tests
     * @return bool True for a valid and recent signature
     */
    public static function isValidWebhookSignature(string $payload, string $header, string $secret, ?int $now = null): bool
    {
        $timestamp = 0;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ('t' === $key) {
                $timestamp = (int)$value;
            } elseif ('v1' === $key) {
                $signatures[] = $value;
            }
        }

        if ($timestamp <= 0 || !$signatures || '' === $secret || abs(($now ?? time()) - $timestamp) > self::WEBHOOK_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sends a request to the Stripe API.
     *
     * @param string $method HTTP method
     * @param string $path   Path below /v1/
     * @param array  $params Parameters
     * @return array Decoded response
     * @throws Exception With the Stripe error message, or for a failed connection
     */
    protected function request(string $method, string $path, array $params = []): array
    {
        $url = self::API_URL . $path;
        $body = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'GET' === $method && '' !== $body ? $url . '?' . $body : $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_USERPWD => $this->secretKey . ':',
            CURLOPT_HTTPHEADER => ['Stripe-Version: 2024-06-20'],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        if ('POST' === $method) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if (false === $response) {
            throw new Exception('Stripe is not available: ' . $error);
        }

        $data = json_decode((string)$response, true);

        if (!is_array($data)) {
            throw new Exception('Stripe returned an invalid response (HTTP ' . $status . ')');
        }

        if ($status >= 400 || isset($data['error'])) {
            throw new Exception('Stripe: ' . (string)($data['error']['message'] ?? 'HTTP ' . $status));
        }

        return $data;
    }
}
