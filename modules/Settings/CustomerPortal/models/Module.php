<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Settings_CustomerPortal_Module_Model extends Settings_Vtiger_Module_Model
{
    /** Shortcuts of the portal home page used until they are saved (the vtiger defaults). */
    public const DEFAULT_SHORTCUTS = ['HelpDesk' => ['LBL_CREATE_TICKET' => 1, 'LBL_OPEN_TICKETS' => 1], 'Documents' => ['LBL_ADD_DOCUMENT' => 1]];
    /** Record widgets of the portal home page used until they are saved (the vtiger defaults). */
    public const DEFAULT_WIDGETS = ['HelpDesk' => 1, 'Faq' => 1, 'Documents' => 1];

    var $name = 'CustomerPortal';
    var $max_sequence = '';
    protected $portalModules = [];

    /** Default largest size of one file uploaded from the portal, in MB */
    public const UPLOAD_MAX_SIZE_DEFAULT = 10;

    /** Default largest number of files in one upload from the portal */
    public const UPLOAD_MAX_FILES_DEFAULT = 5;

    /** Largest number of files in one upload from the portal the settings accept */
    public const UPLOAD_MAX_FILES_LIMIT = 20;

    /** Default file extensions customers may upload from the portal */
    public const UPLOAD_EXTENSIONS_DEFAULT = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'heic', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods', 'zip'];

    /**
     * Returns the limits of files customers upload from the portal (for example comment attachments).
     * They are independent of the CRM upload limits but never exceed them: the size is capped by $upload_maxsize
     * and extensions blocked by $upload_badext are never allowed.
     *
     * @return array ['max_size_mb' => int, 'max_files' => int, 'extensions' => string[]]
     */
    public function getUploadLimits(): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT upload_max_size, upload_max_files, upload_extensions FROM vtiger_customerportal_settings', []);
        $row = $db->fetchByAssoc($result) ?: [];
        $extensions = isset($row['upload_extensions']) ? decode_html((string)$row['upload_extensions']) : null;

        return [
            'max_size_mb' => $this->convertUploadMaxSize((int)($row['upload_max_size'] ?? 0)),
            'max_files' => $this->convertUploadMaxFiles((int)($row['upload_max_files'] ?? 0)),
            'extensions' => $extensions === null ? $this->convertUploadExtensions(self::UPLOAD_EXTENSIONS_DEFAULT) : $this->convertUploadExtensions(explode(',', $extensions)),
        ];
    }

    /**
     * Returns the largest file size the CRM accepts ($upload_maxsize), in MB.
     *
     * @return int Size in MB
     */
    public function getCrmUploadMaxSize(): int
    {
        return max(1, (int)vglobal('upload_maxsize'));
    }

    /**
     * Saves the limits of files uploaded from the portal after normalizing them.
     *
     * @param int    $maxSize    Largest file size in MB
     * @param int    $maxFiles   Largest number of files in one upload
     * @param string $extensions Allowed extensions separated by commas or spaces
     * @return void
     */
    public function saveUploadLimits(int $maxSize, int $maxFiles, string $extensions): void
    {
        $this->createSettingsRow();
        PearDatabase::getInstance()->pquery(
            'UPDATE vtiger_customerportal_settings SET upload_max_size = ?, upload_max_files = ?, upload_extensions = ?',
            [
                $this->convertUploadMaxSize($maxSize),
                $this->convertUploadMaxFiles($maxFiles),
                implode(',', $this->convertUploadExtensions(preg_split('/[\s,;]+/', $extensions))),
            ]
        );
    }

    /**
     * Creates the single row of the portal settings when it is missing. A new Defalto installation creates the
     * table without the row (only the migration from vtiger inserted it), so every UPDATE of the settings would
     * save nothing until the row exists.
     *
     * @return void
     */
    protected function createSettingsRow(): void
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT 1 FROM vtiger_customerportal_settings LIMIT 1', []);

        if (!$db->num_rows($result)) {
            $db->pquery('INSERT INTO vtiger_customerportal_settings (id) VALUES (1)', []);
        }
    }

    /**
     * Returns a valid largest file size: the default when not set, at most the CRM limit.
     *
     * @param int $maxSize Size in MB, 0 when not set
     * @return int Size in MB
     */
    protected function convertUploadMaxSize(int $maxSize): int
    {
        if ($maxSize < 1) {
            $maxSize = self::UPLOAD_MAX_SIZE_DEFAULT;
        }

        return min($maxSize, $this->getCrmUploadMaxSize());
    }

    /**
     * Returns a valid largest number of files: the default when not set, at most UPLOAD_MAX_FILES_LIMIT.
     *
     * @param int $maxFiles Number of files, 0 when not set
     * @return int Number of files
     */
    protected function convertUploadMaxFiles(int $maxFiles): int
    {
        if ($maxFiles < 1) {
            $maxFiles = self::UPLOAD_MAX_FILES_DEFAULT;
        }

        return min($maxFiles, self::UPLOAD_MAX_FILES_LIMIT);
    }

    /**
     * Returns unique lower-case extensions without dots, leaving out invalid ones and those blocked by $upload_badext.
     *
     * @param array $extensions Extensions as entered
     * @return string[] Allowed extensions
     */
    protected function convertUploadExtensions(array $extensions): array
    {
        $blockedExtensions = array_map('strtolower', (array)vglobal('upload_badext'));
        $allowedExtensions = [];

        foreach ($extensions as $extension) {
            $extension = strtolower(ltrim(trim((string)$extension), '.'));

            if (preg_match('/^[a-z0-9]{1,10}$/', $extension) && !in_array($extension, $blockedExtensions, true)) {
                $allowedExtensions[$extension] = $extension;
            }
        }

        return array_values($allowedExtensions);
    }

    /**
     * Returns the portal e-mail addresses shared by several contacts with portal access, with the contacts to clean
     * up. Contacts_PortalInfo_Model owns the detection; this only prepares names and links for the settings page.
     *
     * @return array List of ['email', 'contacts' => [['label', 'url'], ...]]
     */
    public function getLoginCollisions(): array
    {
        $collisions = Contacts_PortalInfo_Model::getInstance()->retrieveLoginCollisions();
        $contactIds = array_merge([], ...array_values($collisions));
        $labels = empty($contactIds) ? [] : (array)Vtiger_Functions::getCRMRecordLabels('Contacts', $contactIds);
        $list = [];

        foreach ($collisions as $email => $ids) {
            $contacts = [];

            foreach ($ids as $contactId) {
                $contacts[] = [
                    'label' => decode_html((string)($labels[$contactId] ?? $contactId)),
                    'url' => 'index.php?module=Contacts&view=Detail&record=' . $contactId,
                ];
            }

            $list[] = ['email' => (string)$email, 'contacts' => $contacts];
        }

        return $list;
    }

    /**
     * Function to get Current portal user
     * @return <Interger> userId
     */
    public function getCurrentPortalUser()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery("SELECT prefvalue FROM vtiger_customerportal_prefs WHERE prefkey = 'userid' AND tabid = 0", []);
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'prefvalue');
        }

        return false;
    }

    /**
     * Stores the technical CRM user the customer portal API runs as (vtiger_customerportal_prefs, tabid 0, userid).
     * The caller validates the user (Settings_CustomerPortal_PortalUser_Model).
     *
     * @param int $userId User id
     * @return void
     */
    public function savePortalUserId(int $userId): void
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery("SELECT 1 FROM vtiger_customerportal_prefs WHERE tabid = 0 AND prefkey = 'userid'", []);

        if ($db->num_rows($result)) {
            $db->pquery("UPDATE vtiger_customerportal_prefs SET prefvalue = ? WHERE tabid = 0 AND prefkey = 'userid'", [$userId]);
        } else {
            $db->pquery("INSERT INTO vtiger_customerportal_prefs (tabid, prefkey, prefvalue) VALUES (0, 'userid', ?)", [$userId]);
        }
    }

    /**
     * Portal views that combine the records of other modules, like their CRM list: view module => source modules.
     * The portal API lists and shows the records of the source modules under the view module, read only.
     */
    public const VIEW_MODULES = ['Payments' => ['IncomingPayment', 'OutgoingPayment']];
    /** Status fields of portal modules whose records can be hidden in the portal by their status. */
    public const STATUS_FIELDS = ['Invoice' => 'invoicestatus', 'Quotes' => 'quotestage', 'SalesOrder' => 'sostatus'];
    /** Modules never offered to be added to the portal: activities, profile modules, internal and sales modules. */
    public const EXCLUDED_PORTAL_MODULES = ['Calendar', 'Events', 'Appointments', 'Emails', 'ITS4YouEmails', 'ModComments', 'Contacts', 'Accounts', 'Leads', 'Potentials', 'PurchaseOrder', 'Campaigns', 'Vendors', 'SMSNotifier', 'PBXManager'];

    /**
     * Returns the modules that can be added to the portal: active entity modules related to Contacts or Accounts and
     * the active view modules (VIEW_MODULES), without those already in the portal, the excluded modules and the
     * source modules of a view module (they are shown through the view).
     *
     * @return array Module name => translated label, sorted by label
     */
    public function getAvailablePortalModules(): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT DISTINCT vtiger_tab.name FROM vtiger_relatedlists
            INNER JOIN vtiger_tab ON vtiger_tab.tabid = vtiger_relatedlists.related_tabid
            WHERE vtiger_relatedlists.tabid IN (?, ?) AND vtiger_tab.isentitytype = 1 AND vtiger_tab.presence IN (0, 2)
            AND vtiger_tab.tabid NOT IN (SELECT tabid FROM vtiger_customerportal_tabs)',
            [getTabid('Contacts'), getTabid('Accounts')]
        );
        $excluded = array_merge(self::EXCLUDED_PORTAL_MODULES, ...array_values(self::VIEW_MODULES));
        $moduleNames = [];

        while ($row = $db->fetchByAssoc($result, -1, false)) {
            if (!in_array($row['name'], $excluded, true) && vtlib_isModuleActive($row['name'])) {
                $moduleNames[] = $row['name'];
            }
        }

        foreach (array_keys(self::VIEW_MODULES) as $moduleName) {
            if (vtlib_isModuleActive($moduleName) && !$this->isPortalModule($moduleName)) {
                $moduleNames[] = $moduleName;
            }
        }

        $modules = [];

        foreach ($moduleNames as $moduleName) {
            $modules[$moduleName] = decode_html(vtranslate($moduleName, $moduleName));
        }

        asort($modules);

        return $modules;
    }

    /**
     * Tells whether a module is registered in the portal settings (visible or not).
     *
     * @param string $moduleName Module name
     * @return bool True when the module has a row in vtiger_customerportal_tabs
     */
    public function isPortalModule(string $moduleName): bool
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT 1 FROM vtiger_customerportal_tabs WHERE tabid = ?', [getTabid($moduleName)]);

        return $db->num_rows($result) > 0;
    }

    /**
     * Registers a module in the portal settings, hidden and without fields, after the last portal module: customers
     * see it once the administrator turns it on and chooses its fields. A registered module is left unchanged, so
     * repeated installs keep the administrator's settings. Records are shown only to their contact by default and
     * nothing can be created or edited.
     *
     * @param string $moduleName Module name
     * @return bool True when the module was added, false when it was already registered or is not active
     */
    public function addPortalModule(string $moduleName): bool
    {
        $tabId = (int)getTabid($moduleName);

        if ($tabId < 1 || !vtlib_isModuleActive($moduleName) || $this->isPortalModule($moduleName)) {
            return false;
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT MAX(sequence) AS sequence FROM vtiger_customerportal_tabs', []);
        $sequence = (int)$db->query_result($result, 0, 'sequence') + 1;
        $db->pquery('INSERT INTO vtiger_customerportal_tabs (tabid, visible, sequence, createrecord, editrecord) VALUES (?, 0, ?, 0, 0)', [$tabId, $sequence]);
        $db->pquery('DELETE FROM vtiger_customerportal_fields WHERE tabid = ?', [$tabId]);
        $db->pquery('INSERT INTO vtiger_customerportal_fields (tabid, fieldinfo, records_visible) VALUES (?, ?, 0)', [$tabId, '{}']);
        $db->pquery('INSERT IGNORE INTO vtiger_customerportal_prefs (tabid, prefkey, prefvalue) VALUES (?, ?, 1)', [$tabId, 'showrelatedinfo']);
        $this->portalModules = [];

        return true;
    }

    /** Default QR code of each billing country; other countries use PAYMENT_QR_OTHER_DEFAULT. */
    public const PAYMENT_QR_COUNTRIES_DEFAULT = [
        'SK' => Core_PaymentQr_Helper::FORMAT_PAY_BY_SQUARE,
        'CZ' => Core_PaymentQr_Helper::FORMAT_SPAYD,
        'AT' => Core_PaymentQr_Helper::FORMAT_EPC,
        'BE' => Core_PaymentQr_Helper::FORMAT_EPC,
        'CY' => Core_PaymentQr_Helper::FORMAT_EPC,
        'DE' => Core_PaymentQr_Helper::FORMAT_EPC,
        'EE' => Core_PaymentQr_Helper::FORMAT_EPC,
        'ES' => Core_PaymentQr_Helper::FORMAT_EPC,
        'FI' => Core_PaymentQr_Helper::FORMAT_EPC,
        'FR' => Core_PaymentQr_Helper::FORMAT_EPC,
        'GR' => Core_PaymentQr_Helper::FORMAT_EPC,
        'HR' => Core_PaymentQr_Helper::FORMAT_EPC,
        'IE' => Core_PaymentQr_Helper::FORMAT_EPC,
        'IT' => Core_PaymentQr_Helper::FORMAT_EPC,
        'LT' => Core_PaymentQr_Helper::FORMAT_EPC,
        'LU' => Core_PaymentQr_Helper::FORMAT_EPC,
        'LV' => Core_PaymentQr_Helper::FORMAT_EPC,
        'MT' => Core_PaymentQr_Helper::FORMAT_EPC,
        'NL' => Core_PaymentQr_Helper::FORMAT_EPC,
        'PT' => Core_PaymentQr_Helper::FORMAT_EPC,
        'SI' => Core_PaymentQr_Helper::FORMAT_EPC,
    ];
    /** Default QR code of billing countries without a rule. */
    public const PAYMENT_QR_OTHER_DEFAULT = Core_PaymentQr_Helper::FORMAT_NONE;

    /**
     * Returns the settings of payments by bank transfer in the portal, with defaults until they are saved:
     * transfers on, the account of Company Details for the base currency, all QR codes and the default countries.
     *
     * @return array ['enabled' => bool, 'accounts' => [['currency', 'iban', 'swift', 'bank']], 'formats' => string[],
     *               'countries' => [country code => format], 'other' => format]
     */
    public function getPaymentTransferSettings(): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT payment_transfer FROM vtiger_customerportal_settings LIMIT 1', []);
        $value = $db->num_rows($result) ? (string)$db->query_result($result, 0, 'payment_transfer') : '';
        $settings = '' !== $value ? json_decode(decode_html($value), true) : null;

        if (!is_array($settings)) {
            return [
                'enabled' => true,
                'accounts' => $this->getDefaultPaymentAccounts(),
                'formats' => array_keys(Core_PaymentQr_Helper::FORMATS),
                'countries' => self::PAYMENT_QR_COUNTRIES_DEFAULT,
                'other' => self::PAYMENT_QR_OTHER_DEFAULT,
            ];
        }

        return $this->convertPaymentTransferSettings($settings);
    }

    /**
     * Saves the settings of payments by bank transfer after normalizing them (see convertPaymentTransferSettings()).
     *
     * @param array $settings Submitted settings
     * @return void
     * @throws Exception LBL_PORTAL_PAYMENT_INVALID_IBAN for an account without a valid IBAN
     */
    public function savePaymentTransferSettings(array $settings): void
    {
        $settings = $this->convertPaymentTransferSettings($settings);

        foreach ($settings['accounts'] as $account) {
            if (!$this->isValidIban($account['iban'])) {
                throw new Exception(vtranslate('LBL_PORTAL_PAYMENT_INVALID_IBAN', 'Settings:CustomerPortal', $account['currency']));
            }
        }

        $this->createSettingsRow();
        PearDatabase::getInstance()->pquery('UPDATE vtiger_customerportal_settings SET payment_transfer = ?', [json_encode($settings)]);
    }

    /**
     * Returns the bank account for payments in a currency, or null when transfers are off or no account is set.
     *
     * @param string $currency ISO 4217 currency code
     * @return array|null ['currency', 'iban', 'swift', 'bank']
     */
    public function getPaymentTransferAccount(string $currency): ?array
    {
        $settings = $this->getPaymentTransferSettings();

        if (!$settings['enabled']) {
            return null;
        }

        foreach ($settings['accounts'] as $account) {
            if ($account['currency'] === $currency && $this->isValidIban($account['iban'])) {
                return $account;
            }
        }

        return null;
    }

    /**
     * Returns the QR code for a payment: the rule of the billing country (or the rule of other countries), when that
     * QR code is switched on and supports the currency; otherwise FORMAT_NONE.
     *
     * @param string $country  ISO 3166-1 alpha-2 billing country, empty when unknown
     * @param string $currency ISO 4217 currency code
     * @return string Format code or Core_PaymentQr_Helper::FORMAT_NONE
     */
    public function getPaymentQrFormat(string $country, string $currency): string
    {
        $settings = $this->getPaymentTransferSettings();
        $format = $settings['countries'][strtoupper($country)] ?? $settings['other'];

        if (!in_array($format, $settings['formats'], true) || !Core_PaymentQr_Helper::isCurrencySupported($format, $currency)) {
            return Core_PaymentQr_Helper::FORMAT_NONE;
        }

        return $format;
    }

    /**
     * Returns the settings of card payments for the settings screen, without the secrets: whether card payments are
     * on, the gateway, hints of the stored keys and whether the key is a test key.
     *
     * @return array ['enabled' => bool, 'gateway' => 'stripe', 'secret_key_hint' => string, 'webhook_secret_hint' => string,
     *               'test_mode' => bool, 'notify' => bool (e-mail to the owner of the invoice about card payments and
     *               refunds, on unless turned off), 'receipt' => bool (e-mail with the paid invoice to the customer
     *               after every card payment, on unless turned off), 'subscription' => bool (card subscriptions of
     *               recurring sales orders)]
     */
    public function getPaymentCardSettings(): array
    {
        $settings = $this->fetchPaymentCardSettings();
        $secretKey = Core_Secret_Helper::decrypt((string)($settings['secret_key'] ?? ''));

        return [
            'enabled' => !empty($settings['enabled']),
            'gateway' => 'stripe',
            'secret_key_hint' => Core_Secret_Helper::getHint($secretKey),
            'webhook_secret_hint' => Core_Secret_Helper::getHint(Core_Secret_Helper::decrypt((string)($settings['webhook_secret'] ?? '')), 6),
            'test_mode' => Core_StripeClient_Helper::isTestKey($secretKey),
            'notify' => !isset($settings['notify']) || !empty($settings['notify']),
            'receipt' => !isset($settings['receipt']) || !empty($settings['receipt']),
            'subscription' => !empty($settings['subscription']),
        ];
    }

    /**
     * Tells whether card subscriptions of recurring sales orders are turned on (Api_CardSubscription_Model).
     *
     * @return bool True when subscriptions are on
     */
    public function isSubscriptionEnabled(): bool
    {
        return !empty($this->fetchPaymentCardSettings()['subscription']);
    }

    /**
     * Returns the Stripe secret API key, empty when card payments are off or no key is stored.
     *
     * @return string Secret key
     */
    public function getStripeSecretKey(): string
    {
        $settings = $this->fetchPaymentCardSettings();

        return empty($settings['enabled']) ? '' : Core_Secret_Helper::decrypt((string)($settings['secret_key'] ?? ''));
    }

    /**
     * Returns the Stripe webhook signing secret, empty when none is stored.
     *
     * @return string Signing secret
     */
    public function getStripeWebhookSecret(): string
    {
        return Core_Secret_Helper::decrypt((string)($this->fetchPaymentCardSettings()['webhook_secret'] ?? ''));
    }

    /**
     * Saves the settings of card payments. An empty key keeps the stored one; the keys are stored encrypted.
     *
     * @param array $settings ['enabled' => bool, 'secret_key' => string, 'webhook_secret' => string, 'notify' => bool,
     *                        'receipt' => bool, 'subscription' => bool]
     * @return void
     * @throws Exception LBL_PORTAL_CARD_INVALID_KEY or LBL_PORTAL_CARD_INVALID_WEBHOOK_SECRET for a wrong value,
     *                   LBL_PORTAL_CARD_KEY_REQUIRED when card payments are turned on without a key
     */
    public function savePaymentCardSettings(array $settings): void
    {
        $stored = $this->fetchPaymentCardSettings();
        $secretKey = trim((string)($settings['secret_key'] ?? ''));
        $webhookSecret = trim((string)($settings['webhook_secret'] ?? ''));

        if ('' !== $secretKey && !Core_StripeClient_Helper::isSecretKey($secretKey)) {
            throw new Exception(vtranslate('LBL_PORTAL_CARD_INVALID_KEY', 'Settings:CustomerPortal'));
        }

        if ('' !== $webhookSecret && !Core_StripeClient_Helper::isWebhookSecret($webhookSecret)) {
            throw new Exception(vtranslate('LBL_PORTAL_CARD_INVALID_WEBHOOK_SECRET', 'Settings:CustomerPortal'));
        }

        $data = [
            'enabled' => !empty($settings['enabled']),
            'gateway' => 'stripe',
            'secret_key' => '' !== $secretKey ? Core_Secret_Helper::encrypt($secretKey) : (string)($stored['secret_key'] ?? ''),
            'webhook_secret' => '' !== $webhookSecret ? Core_Secret_Helper::encrypt($webhookSecret) : (string)($stored['webhook_secret'] ?? ''),
            'notify' => !array_key_exists('notify', $settings) || !empty($settings['notify']),
            'receipt' => !array_key_exists('receipt', $settings) || !empty($settings['receipt']),
            'subscription' => !empty($settings['subscription']),
        ];

        if ($data['enabled'] && '' === Core_Secret_Helper::decrypt($data['secret_key'])) {
            throw new Exception(vtranslate('LBL_PORTAL_CARD_KEY_REQUIRED', 'Settings:CustomerPortal'));
        }

        $this->createSettingsRow();
        PearDatabase::getInstance()->pquery('UPDATE vtiger_customerportal_settings SET payment_card = ?', [json_encode($data)]);
    }

    /**
     * Returns the stored settings of card payments with the encrypted keys.
     *
     * @return array Stored settings, empty when never saved
     */
    protected function fetchPaymentCardSettings(): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT payment_card FROM vtiger_customerportal_settings LIMIT 1', []);
        $value = $db->num_rows($result) ? (string)$db->query_result($result, 0, 'payment_card') : '';
        $settings = '' !== $value ? json_decode(decode_html($value), true) : null;

        return is_array($settings) ? $settings : [];
    }

    /**
     * Normalizes the settings of payments by bank transfer: accounts of active currencies (one per currency, IBAN and
     * SWIFT in upper case without spaces), known QR codes and countries.
     *
     * @param array $settings Settings
     * @return array Normalized settings
     */
    protected function convertPaymentTransferSettings(array $settings): array
    {
        $currencies = array_column(getAllCurrencies() ?: [], 'currencycode');
        $formats = array_keys(Core_PaymentQr_Helper::FORMATS);
        $ruleFormats = array_merge($formats, [Core_PaymentQr_Helper::FORMAT_NONE]);
        $countryCodes = array_keys(Core_Country_Model::getInstance()->getCountries());
        $accounts = [];

        foreach ((array)($settings['accounts'] ?? []) as $account) {
            $currency = strtoupper(trim((string)($account['currency'] ?? '')));
            $iban = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($account['iban'] ?? '')));

            if ('' === $iban || isset($accounts[$currency]) || !in_array($currency, $currencies, true)) {
                continue;
            }

            $accounts[$currency] = [
                'currency' => $currency,
                'iban' => $iban,
                'swift' => preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($account['swift'] ?? ''))),
                'bank' => trim((string)($account['bank'] ?? '')),
            ];
        }

        $countries = [];

        foreach ((array)($settings['countries'] ?? []) as $country => $format) {
            $country = strtoupper((string)$country);

            if (in_array($country, $countryCodes, true) && in_array($format, $ruleFormats, true)) {
                $countries[$country] = $format;
            }
        }

        ksort($countries);
        $other = (string)($settings['other'] ?? '');

        return [
            'enabled' => !empty($settings['enabled']),
            'accounts' => array_values($accounts),
            'formats' => array_values(array_intersect($formats, (array)($settings['formats'] ?? []))),
            'countries' => $countries,
            'other' => in_array($other, $ruleFormats, true) ? $other : self::PAYMENT_QR_OTHER_DEFAULT,
        ];
    }

    /**
     * Returns the account of Company Details for the base currency, the default before the settings are saved.
     *
     * @return array Accounts, empty when Company Details have no IBAN
     */
    protected function getDefaultPaymentAccounts(): array
    {
        $company = Settings_Vtiger_CompanyDetails_Model::getInstance();
        $iban = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$company->get('iban')));
        $baseCurrency = Vtiger_Util_Helper::getBaseCurrency();

        if ('' === $iban || empty($baseCurrency['currency_code'])) {
            return [];
        }

        return [[
            'currency' => (string)$baseCurrency['currency_code'],
            'iban' => $iban,
            'swift' => preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$company->get('swift'))),
            'bank' => trim((string)$company->get('bank_name')),
        ]];
    }

    /**
     * Tells whether an IBAN has a valid format and check digits (ISO 13616, modulo 97).
     *
     * @param string $iban IBAN in upper case without spaces
     * @return bool True for a valid IBAN
     */
    public function isValidIban(string $iban): bool
    {
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }

        $digits = '';

        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $character) {
            $digits .= ctype_alpha($character) ? (string)(ord($character) - 55) : $character;
        }

        $remainder = 0;

        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int)($remainder . $chunk) % 97;
        }

        return 1 === $remainder;
    }

    /** Tables of the portal settings: modules, fields, records, related lists, preferences and the home page. */
    protected const SETTINGS_TABLES = [
        'vtiger_customerportal_tabs',
        'vtiger_customerportal_fields',
        'vtiger_customerportal_relatedmoduleinfo',
        'vtiger_customerportal_prefs',
        'vtiger_customerportal_settings',
    ];

    /**
     * Returns a fingerprint of all portal settings. It changes with every saved change in Settings → Customer Portal,
     * so a portal can drop the module list and descriptions it keeps for a while.
     *
     * @return string 16 hexadecimal characters
     */
    public function getSettingsVersion(): string
    {
        $db = PearDatabase::getInstance();
        $tables = [];

        foreach (self::SETTINGS_TABLES as $table) {
            $result = $db->pquery('SELECT * FROM ' . $table, []);
            $rows = [];

            while ($row = $db->fetchByAssoc($result, -1, false)) {
                $rows[] = json_encode($row);
            }

            sort($rows);
            $tables[$table] = $rows;
        }

        return substr(hash('sha256', json_encode($tables)), 0, 16);
    }

    /**
     * Removes the technical CRM user of the customer portal API; the API then refuses portal calls.
     *
     * @return void
     */
    public function deletePortalUserId(): void
    {
        PearDatabase::getInstance()->pquery("DELETE FROM vtiger_customerportal_prefs WHERE tabid = 0 AND prefkey = 'userid'", []);
    }

    /**
     * Function to get current default assignee from portal
     * @return <Integer> userId
     */
    public function getCurrentDefaultAssignee()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery("SELECT default_assignee FROM vtiger_customerportal_settings", []);
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'default_assignee');
        }

        return false;
    }

    /**
     * Function to get list of portal modules
     * @return <Array> list of portal modules <Vtiger_Module_Model>
     */
    public function getModulesList()
    {
        if (empty($this->portalModules)) {
            $db = PearDatabase::getInstance();
            $portalModules = [];

            $query = 'SELECT vtiger_customerportal_tabs.*, vtiger_tab.name FROM vtiger_customerportal_tabs
					INNER JOIN vtiger_tab ON vtiger_customerportal_tabs.tabid = vtiger_tab.tabid AND vtiger_tab.presence = 0 ORDER BY vtiger_customerportal_tabs.sequence';
            $result = $db->pquery($query);

            while ($row = $db->fetchByAssoc($result)) {
                $tabId = $row['tabid'];

                if ($row['sequence'] > $this->max_sequence) {
                    $this->max_sequence = $row['sequence'];
                }

                $moduleModel = Vtiger_Module_Model::getInstance($tabId);

                foreach ($row as $key => $value) {
                    $moduleModel->set($key, $value);
                }

                $portalModules[$tabId] = $moduleModel;
            }

            $this->portalModules = $portalModules;
        }

        return $this->portalModules;
    }

    /**
     * Function to get list of Contact Related Modules LIst
     * @return <Array> list of Contact Related Modules <Vtiger_Module_Model>
     */
    public function getContactRelatedModulesList()
    {
        $contacModuleModel = Vtiger_Module_Model::getInstance('Contacts');
        $relationModules = Vtiger_Relation_Model::getAllRelations($contacModuleModel);
        $restrictedModules = ['ModComments', 'Potentials', 'PurchaseOrder', 'SalesOrder', 'Campaigns', 'Vendors'];
        $contactRelatedModules = [];
        foreach ($relationModules as $relationModuleModel) {
            $relatedModuleName = $relationModuleModel->get('relatedModuleName');
            if (!in_array($relatedModuleName, $restrictedModules)) {
                $relatedmoduleModel = Vtiger_Module_Model::getInstance($relatedModuleName);
                $contactRelatedModules[$relatedmoduleModel->getId()] = $relatedmoduleModel;
            }
        }

        return $contactRelatedModules;
    }

    /**
     * Function to save the details of Portal modules
     */
    public function save()
    {
        $db = PearDatabase::getInstance();
        $defaultAssignee = $this->get('defaultAssignee');
        $enableModules = $this->get('enableModules');
        $portalModulesInfo = $this->get('moduleSequence');
        $renewalPeriod = $this->get('support_notification');
        $announcement = $this->get('announcement');
        $shortcuts = $this->get('shortcuts');
        $moduleFieldsInfo = $this->get('moduleFieldsInfo');
        $relatedModuleList = $this->get('relatedModuleList');
        $charts = $this->get('charts');
        $widgets = $this->get('widgets');
        $recordsVisible = $this->get('recordsVisible');
        $recordPermissions = $this->get('recordPermissions');
        $hiddenStatuses = $this->get('hiddenStatuses');

        // Saved first: an invalid account stops the save before any other setting changes.
        if ($this->has('paymentTransfer')) {
            $this->savePaymentTransferSettings((array)$this->get('paymentTransfer'));
        }

        if ($this->has('paymentCard')) {
            $this->savePaymentCardSettings((array)$this->get('paymentCard'));
        }

        foreach ($enableModules as $moduleId => $visibility) {
            $disable = [getTabid('Accounts'), getTabid('Contacts')];
            if (in_array($moduleId, $disable)) {
                throw new Exception("Trying to access restricted module");
                exit;
            }
            $tabid = getTabid($moduleId);
            $db->pquery('INSERT INTO vtiger_customerportal_tabs(tabid,visible) VALUES(?,?) ON DUPLICATE KEY UPDATE visible = ?', [$tabid, $visibility, $visibility]);
        }

        $updateSequenceQuery = " UPDATE vtiger_customerportal_tabs SET sequence = ? WHERE tabid = ?";
        foreach ($portalModulesInfo as $tabId => $moduleDetails) {
            $db->pquery($updateSequenceQuery, [$moduleDetails['sequence'], $tabId]);
        }

        //Update the dashboard widgets, charts, announcement and support_notification details.
        $activeWidgets['widgets'] = $widgets;
        $dashboardWidgets = json_encode($activeWidgets);
        if ($dashboardWidgets) {
            $this->createSettingsRow();
            $db->pquery(
                'UPDATE vtiger_customerportal_settings SET default_assignee=?, support_notification=?, announcement=?, widgets=?',
                [$defaultAssignee, $renewalPeriod, $announcement, $dashboardWidgets]
            );
        }

        if ($this->has('uploadMaxSize')) {
            $this->saveUploadLimits((int)$this->get('uploadMaxSize'), (int)$this->get('uploadMaxFiles'), (string)$this->get('uploadExtensions'));
        }
        //Update module field info
        if (!empty($moduleFieldsInfo)) {
            foreach ($moduleFieldsInfo as $module => $fields) {
                $tabid = getTabid($module);
                $currentActiveFields = json_decode($fields, true);
                foreach ($currentActiveFields as $field => $status) {
                    if (!isFieldActive($module, $field)) {
                        $currentActiveFields[$field] = 0;
                    }
                }
                self::updateFields($tabid, json_encode($currentActiveFields));
            }
        }

        //Update related module info

        if (!empty($relatedModuleList)) {
            foreach ($relatedModuleList as $module => $info) {
                $tabid = getTabid($module);
                $db->pquery(
                    'INSERT INTO vtiger_customerportal_relatedmoduleinfo(tabid, relatedmodules) VALUES(?,?) ON DUPLICATE KEY UPDATE relatedmodules = ?',
                    [$tabid, $info, $info]
                );
            }
        }

        //Update record visiblity status

        if (!empty($recordsVisible)) {
            foreach ($recordsVisible as $module => $info) {
                $tabid = getTabid($module);
                if ($info == 'all') {
                    $db->pquery('UPDATE vtiger_customerportal_fields SET records_visible = ? WHERE tabid = ?', [1, $tabid]);
                } elseif ($info == 'onlymine') {
                    $db->pquery('UPDATE vtiger_customerportal_fields SET records_visible = ? WHERE tabid = ?', [0, $tabid]);
                }
            }
        }

        // Only modules whose settings were opened are sent; an empty list shows every record again.
        if (is_array($hiddenStatuses)) {
            foreach ($hiddenStatuses as $module => $statuses) {
                $this->saveHiddenStatuses((string)$module, is_array($statuses) ? $statuses : []);
            }
        }

        // clearing mem-cache for CustomerPortal
        Vtiger_Cache::delete('CustomerPortal', 'activeModules');
        Vtiger_Cache::delete('CustomerPortal', 'activeFields');

        //Update record permissions.
        if (!empty($recordPermissions)) {
            $updatedPermissions = [];
            foreach ($recordPermissions as $module => $permissionsArray) {
                $updatedPermissions['module'] = $module;
                foreach ($permissionsArray as $permissionKey => $permissionValues) {
                    if (is_array($permissionValues)) {
                        foreach ($permissionValues as $permissions => $value) {
                            $updatedPermissions[$permissions] = $value;
                        }
                    }
                }
            }
            $tabId = getTabid($updatedPermissions['module']);
            $db->pquery(
                'UPDATE vtiger_customerportal_tabs SET createrecord=?,editrecord=? WHERE tabid=?',
                [$updatedPermissions['create'], $updatedPermissions['edit'], getTabid($updatedPermissions['module'])]
            );
        }
    }

    /**
     * Returns the related modules that can be shown as tabs on a record of a portal module: modules related to it in
     * the CRM that are portal modules themselves (never the excluded ones such as Contacts and Accounts). Each option is checked as stored in Related Information; without a
     * stored choice all are checked, because the portal then shows every related portal module
     * (Api_PortalPolicy_Model::getRelatedModuleNames()).
     *
     * @param string $sourceModule Portal module
     * @return array List of ['name' => module name, 'label' => translated name, 'value' => 1 checked or 0]
     */
    public function getRelatedModuleOptions(string $sourceModule): array
    {
        $stored = $this->getRelatedModules($sourceModule)[$sourceModule] ?? null;
        $storedValues = [];

        foreach (is_array($stored) ? $stored : [] as $item) {
            $storedValues[(string)($item['name'] ?? '')] = (int)($item['value'] ?? 0) === 1 ? 1 : 0;
        }

        $portalModuleNames = [];

        foreach ($this->getModulesList() as $moduleModel) {
            $portalModuleNames[$moduleModel->getName()] = true;
        }

        $options = [];

        foreach (Vtiger_Relation_Model::getAllRelations(Vtiger_Module_Model::getInstance($sourceModule)) as $relationModel) {
            $moduleName = $relationModel->getRelationModuleName();

            if (isset($options[$moduleName]) || $moduleName === $sourceModule || !isset($portalModuleNames[$moduleName])
                || in_array($moduleName, self::EXCLUDED_PORTAL_MODULES, true) || !vtlib_isModuleActive($moduleName)) {
                continue;
            }

            $options[$moduleName] = [
                'name' => $moduleName,
                'label' => vtranslate($moduleName, $moduleName),
                'value' => is_array($stored) ? ($storedValues[$moduleName] ?? 0) : 1,
            ];
        }

        return array_values($options);
    }

    public function getRelatedModules($sourceModule)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT relatedmodules FROM vtiger_customerportal_relatedmoduleinfo WHERE tabid = ? ', [getTabid($sourceModule)]);
        $relatedModules = [];
        if ($db->num_rows($result) > 0) {
            $row = $db->fetch_array($result);
            $relatedModules[$sourceModule] = json_decode(decode_html($row['relatedmodules']), true);
        }

        return $relatedModules;
    }

    public function getDashboardInfo()
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT * FROM vtiger_customerportal_settings', []);
        $noOfoRows = $db->num_rows($result);
        $dashboardInfo = [];
        if ($noOfoRows == 1) {
            while ($row = $db->fetch_array($result)) {
                $dashboardInfo['url'] = $row['url'];
                $dashboardInfo['default_assignee'] = $row['default_assignee'];
                $dashboardInfo['support_notification'] = $row['support_notification'];
                $dashboardInfo['announcement'] = $row['announcement'];
            }

            // Never saved shortcuts and widgets show the defaults, so they can be configured and saved.
            $dashboardInfo['shortcuts'] = json_encode($this->getDashboardShortcuts());
            $dashboardInfo['widgets'] = json_encode(['widgets' => $this->getDashboardWidgets()]);
            $this->set('dashboardInfo', $dashboardInfo);
        }

        return $this;
    }

    /**
     * Returns the shortcuts of the portal home page: module => [shortcut key => 1 when shown]. A new installation
     * has none saved (only the vtiger migration inserted them), so the vtiger defaults are used until they are saved.
     *
     * @return array For example ['HelpDesk' => ['LBL_CREATE_TICKET' => 1, 'LBL_OPEN_TICKETS' => 1]]
     */
    public function getDashboardShortcuts(): array
    {
        $shortcuts = json_decode(decode_html((string)$this->fetchDashboardSetting('shortcuts')), true);

        return is_array($shortcuts) && !empty($shortcuts) ? $shortcuts : self::DEFAULT_SHORTCUTS;
    }

    /**
     * Returns the record widgets of the portal home page: module => 1 when the widget is shown. Like the shortcuts,
     * never saved widgets (an empty list) use the vtiger defaults.
     *
     * @return array For example ['HelpDesk' => 1, 'Faq' => 1, 'Documents' => 0]
     */
    public function getDashboardWidgets(): array
    {
        $widgets = json_decode(decode_html((string)$this->fetchDashboardSetting('widgets')), true);
        $widgets = is_array($widgets) ? ($widgets['widgets'] ?? []) : [];

        return is_array($widgets) && !empty($widgets) ? $widgets : self::DEFAULT_WIDGETS;
    }

    /**
     * Returns one stored value of the portal home page settings.
     *
     * @param string $column shortcuts or widgets
     * @return string|null Stored JSON, null when not set
     */
    protected function fetchDashboardSetting(string $column): ?string
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT ' . ($column === 'shortcuts' ? 'shortcuts' : 'widgets') . ' AS value FROM vtiger_customerportal_settings LIMIT 1', []);
        $row = $db->fetchByAssoc($result, -1, false);

        return $row ? $row['value'] : null;
    }

    public function getSelectedFields($tabId)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT fieldinfo FROM vtiger_customerportal_fields WHERE tabid = ?', [$tabId]);
        if ($db->num_rows($result) > 0) {
            $fieldInfo = $db->query_result($result, 0, 'fieldinfo');
        }

        return $fieldInfo;
    }

    public static function updateFields($tabId, $fieldJson)
    {
        $db = PearDatabase::getInstance();
        $db->pquery('INSERT INTO vtiger_customerportal_fields(tabid, fieldinfo) VALUES(?,?) ON DUPLICATE KEY UPDATE fieldinfo = ?', [$tabId, $fieldJson, $fieldJson]);
    }

    public function getRecordVisiblity($tabId)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT records_visible FROM vtiger_customerportal_fields WHERE tabid= ?', [$tabId]);
        if ($db->num_rows($result)) {
            $visibilityResult = $db->query_result($result, 0, 'records_visible');
            $visibilityInfo = [];
            if ($visibilityResult == 0) {
                $visibilityInfo['onlymine'] = 1;
                $visibilityInfo['all'] = 0;
                $visibilityInfo['onlypublished'] = 0;
            } elseif ($visibilityResult == 1) {
                $visibilityInfo['all'] = 1;
                $visibilityInfo['onlymine'] = 0;
                $visibilityInfo['onlypublished'] = 0;
            } elseif ($visibilityResult == 2) {
                $visibilityInfo['all'] = 0;
                $visibilityInfo['onlymine'] = 0;
                $visibilityInfo['onlypublished'] = 1;
            }
        }

        return $visibilityInfo;
    }

    /**
     * Returns the status field of a portal module whose records can be hidden in the portal by their status, when it
     * is active.
     *
     * @param string $moduleName Module name
     * @return Vtiger_Field_Model|null Status field, null for a module without one
     */
    public function getStatusField(string $moduleName): ?Vtiger_Field_Model
    {
        $fieldName = self::STATUS_FIELDS[$moduleName] ?? '';

        if ('' === $fieldName || !vtlib_isModuleActive($moduleName)) {
            return null;
        }

        $fieldModel = Vtiger_Module_Model::getInstance($moduleName)->getField($fieldName);

        return $fieldModel && $fieldModel->isActiveField() ? $fieldModel : null;
    }

    /**
     * Returns the values of the status field of a portal module offered to hide its records in the portal.
     *
     * @param string $moduleName Module name
     * @return array Stored value => translated label, empty for a module without a status field
     */
    public function getHiddenStatusOptions(string $moduleName): array
    {
        $fieldModel = $this->getStatusField($moduleName);

        return $fieldModel ? (array)$fieldModel->getPicklistValues() : [];
    }

    /**
     * Returns the statuses whose records are not shown in the portal (vtiger_customerportal_fields.hidden_statuses).
     *
     * @param string $moduleName Module name
     * @return string[] Stored values of the status field, empty when every record is shown
     */
    public function getHiddenStatuses(string $moduleName): array
    {
        if (null === $this->getStatusField($moduleName)) {
            return [];
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT hidden_statuses FROM vtiger_customerportal_fields WHERE tabid = ?', [getTabid($moduleName)]);
        $row = $db->fetchByAssoc($result, -1, false);
        $statuses = $row ? json_decode((string)$row['hidden_statuses'], true) : null;

        return is_array($statuses) ? array_values(array_filter($statuses, 'is_string')) : [];
    }

    /**
     * Stores the statuses whose records are not shown in the portal; values that are not values of the status field
     * are left out.
     *
     * @param string $moduleName Module name
     * @param array  $statuses   Values of the status field
     * @return void
     */
    public function saveHiddenStatuses(string $moduleName, array $statuses): void
    {
        $options = $this->getHiddenStatusOptions($moduleName);

        if (!$options) {
            return;
        }

        // The request is purified (HTML-encoded), so values are compared decoded and the stored value is kept.
        $requested = array_map(fn($status) => decode_html((string)$status), $statuses);
        $storedValues = array_filter(array_map('strval', array_keys($options)), fn(string $option) => in_array(decode_html($option), $requested, true));
        $value = json_encode(array_values($storedValues));
        PearDatabase::getInstance()->pquery(
            'INSERT INTO vtiger_customerportal_fields (tabid, hidden_statuses) VALUES (?, ?) ON DUPLICATE KEY UPDATE hidden_statuses = ?',
            [getTabid($moduleName), $value, $value]
        );
    }

    public function getRecordPermissions($tabid)
    {
        $db = PearDatabase::getInstance();
        $permissionResult = $db->pquery('SELECT createrecord,editrecord FROM vtiger_customerportal_tabs WHERE tabid=?', [$tabid]);
        if ($db->num_rows($permissionResult)) {
            $createPermission = $db->query_result($permissionResult, 0, 'createrecord');
            $editPermission = $db->query_result($permissionResult, 0, 'editrecord');
            $permissionInfo = [];
            $permissionInfo['create'] = $createPermission;
            $permissionInfo['edit'] = $editPermission;
        }

        return $permissionInfo;
    }

    //Function to check if the field is editable on Portal depending on its
    //module field name and wether it is editable in CRM or No.,

    public static function isFieldCustomerPortalEditable($crmStatus, $value, $module)
    {
        $isFieldEditable = 0;

        // View modules (Payments) are read only in the portal.
        if (isset(self::VIEW_MODULES[$module])) {
            return $isFieldEditable;
        }

        if ($crmStatus && $value->name !== 'assigned_user_id' && $value->name !== 'contact_id') {
            $isFieldEditable = 1;
            switch ($module) {
                case 'HelpDesk'    :
                    if (in_array($value->name, ['contact_id', 'parent_id'])) {
                        $isFieldEditable = 0;
                    }
                    break;
                case 'Assets'    :
                    if (in_array($value->name, ['account', 'contact', 'datesold', 'serialnumber'])) {
                        $isFieldEditable = 0;
                    }
                    break;
            }
        }

        return $isFieldEditable;
    }
}