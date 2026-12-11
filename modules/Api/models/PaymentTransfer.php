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
 * Payment of an invoice by bank transfer in the customer portal: whether it is offered and the details to pay
 * (account of Settings → Customer Portal for the invoice currency, balance, variable symbol, QR code by the billing
 * country). Nothing is stored; the payment is matched with the invoice like any other incoming payment.
 */
class Api_PaymentTransfer_Model
{
    /** Invoice statuses that are never paid from the portal. */
    public const CLOSED_STATUSES = ['Paid', 'Cancel', 'Canceled', 'Cancelled', 'Credit Invoice'];
    /** Reasons why a payment by transfer is not offered. */
    public const REASON_DISABLED = 'disabled';
    public const REASON_PAID = 'paid';
    public const REASON_NO_ACCOUNT = 'no_account';

    protected Vtiger_Record_Model $invoice;
    protected Settings_CustomerPortal_Module_Model $settings;

    /**
     * @param Vtiger_Record_Model $invoice Invoice visible to the contact (access is checked by the caller)
     */
    public function __construct(Vtiger_Record_Model $invoice)
    {
        $this->invoice = $invoice;
        $this->settings = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
    }

    /**
     * Returns the payment by transfer of an invoice.
     *
     * @param Vtiger_Record_Model $invoice Invoice visible to the contact
     * @return self
     */
    public static function getInstance(Vtiger_Record_Model $invoice): self
    {
        return new self($invoice);
    }

    /**
     * Tells whether the invoice can be paid by transfer from the portal.
     *
     * @return bool True when payment details are offered
     */
    public function isAvailable(): bool
    {
        return '' === $this->getUnavailableReason();
    }

    /**
     * Returns why a payment by transfer is not offered: transfers are switched off, the invoice is paid or closed,
     * or no bank account is set for its currency.
     *
     * @return string Reason code, empty when the payment is offered
     */
    public function getUnavailableReason(): string
    {
        if (!$this->settings->getPaymentTransferSettings()['enabled']) {
            return self::REASON_DISABLED;
        }

        if ($this->isClosed()) {
            return self::REASON_PAID;
        }

        if (null === $this->settings->getPaymentTransferAccount($this->getCurrency())) {
            return self::REASON_NO_ACCOUNT;
        }

        return '';
    }

    /**
     * Tells whether nothing is left to pay: no positive balance, or a paid, cancelled or credit invoice.
     *
     * @return bool True for a closed invoice
     */
    public function isClosed(): bool
    {
        return (float)$this->invoice->get('balance') <= 0
            || in_array((string)$this->invoice->get('invoicestatus'), self::CLOSED_STATUSES, true);
    }

    /**
     * Returns the details to pay the balance by transfer, with the QR code chosen by the billing country.
     *
     * @return array ['beneficiary' => {name, iban, swift, bank}, 'amount' => {amount, currency}, 'variable_symbol',
     *               'due_date', 'note', 'qr' => {format, name, image} or null]
     */
    public function getInstructions(): array
    {
        $currency = $this->getCurrency();
        $account = (array)$this->settings->getPaymentTransferAccount($currency);
        $invoiceNumber = decode_html((string)$this->invoice->get('invoice_no'));
        $dueDate = substr((string)$this->invoice->get('duedate'), 0, 10);
        $payment = [
            'iban' => (string)($account['iban'] ?? ''),
            'swift' => (string)($account['swift'] ?? ''),
            'amount' => round((float)$this->invoice->get('balance'), 2),
            'currency' => $currency,
            'variable_symbol' => Core_PaymentQr_Helper::getVariableSymbol($invoiceNumber),
            'due_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) && '0000-00-00' !== $dueDate ? $dueDate : '',
            'note' => vtranslate('LBL_PORTAL_PAYMENT_NOTE', 'Api', $invoiceNumber),
            'beneficiary' => decode_html((string)Settings_Vtiger_CompanyDetails_Model::getInstance()->get('organizationname')),
        ];
        $format = $this->settings->getPaymentQrFormat((string)$this->invoice->get('bill_country_id'), $currency);
        $qr = null;

        if (Core_PaymentQr_Helper::FORMAT_NONE !== $format) {
            $qr = [
                'format' => $format,
                'name' => Core_PaymentQr_Helper::FORMATS[$format],
                'image' => Core_PaymentQr_Helper::getImageDataUri(Core_PaymentQr_Helper::getPayload($format, $payment)),
            ];
        }

        return [
            'beneficiary' => [
                'name' => $payment['beneficiary'],
                'iban' => $payment['iban'],
                'swift' => $payment['swift'],
                'bank' => decode_html((string)($account['bank'] ?? '')),
            ],
            'amount' => ['amount' => $payment['amount'], 'currency' => $currency],
            'variable_symbol' => $payment['variable_symbol'],
            'due_date' => '' !== $payment['due_date'] ? $payment['due_date'] : null,
            'note' => $payment['note'],
            'qr' => $qr,
        ];
    }

    /**
     * Returns the received incoming payments of the invoice, newest first. Empty when the payment modules are not
     * installed or not active.
     *
     * @return array [{date, amount: {amount, currency}, method}]
     */
    public function getReceivedPayments(): array
    {
        if (!vtlib_isModuleActive('IncomingPayment')) {
            return [];
        }

        $rows = Core_PaymentConfig_Helper::getInstance('IncomingPayment')->getDocumentSyncModel()->fetchDocumentPayments((int)$this->invoice->getId());
        $paidStatuses = Core_PaymentConfig_Helper::getPaidStatuses();
        $payments = [];

        foreach ($rows as $row) {
            if (!in_array((string)$row['payment_status'], $paidStatuses, true)) {
                continue;
            }

            $currencyInfo = (int)$row['currency_id'] > 0 ? Vtiger_Functions::getCurrencyInfo((int)$row['currency_id']) : null;
            $method = (string)$row['payment_method'];
            $payments[] = [
                'date' => substr((string)$row['payment_date'], 0, 10) ?: null,
                'amount' => ['amount' => (float)$row['partial_amount'], 'currency' => (string)($currencyInfo['currency_code'] ?? $this->getCurrency())],
                'method' => '' !== $method ? decode_html(vtranslate($method, 'IncomingPayment')) : null,
            ];
        }

        return $payments;
    }

    /**
     * Returns the currency code of the invoice.
     *
     * @return string ISO 4217 code
     */
    protected function getCurrency(): string
    {
        return Api_RecordData_Helper::getRecordCurrencyCode($this->invoice->getModule(), $this->invoice->get('currency_id'));
    }
}
