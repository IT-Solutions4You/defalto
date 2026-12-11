<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Api_Install_Model extends Core_Install_Model
{
    public array $registerCron = [
        ['ApiCleanup', 'modules/Api/cron/Cleanup.php', 86400, 'Api', 0, 'Deletes expired API tokens and password reset codes, old login attempts and old API call log entries'],
    ];

    /** Settings → Customer Portal configures the portal served by this API, so the API owns its menu item. */
    public array $registerSettingsLinks = [
        ['LBL_CUSTOMER_PORTAL', 'index.php?module=CustomerPortal&parent=Settings&view=Index', 'LBL_CONFIGURATION'],
    ];

    /**
     * Registers the cleanup cron, the Settings → Customer Portal menu item and the e-mail templates after install,
     * enable or update.
     *
     * @return void
     */
    public function addCustomLinks(): void
    {
        $this->updateCron();
        $this->updateSettingsLinks();
        $this->registerEmailTemplates();
    }

    /**
     * Adds the system templates of the portal e-mails (Api_PortalMail_Helper::TEMPLATES) to EMAIL Maker with the
     * built-in content, so customers can edit them. A template that exists or existed (also a deleted one) is never
     * changed or recreated, so edits and deletions of administrators stay; without the template the built-in content
     * is sent.
     *
     * @return void
     */
    public function registerEmailTemplates(): void
    {
        if (!vtlib_isModuleActive('EMAILMaker')) {
            return;
        }

        foreach (Api_PortalMail_Helper::TEMPLATES as $templateName => [$description, $subject]) {
            if (EMAILMaker_Record_Model::getTemplateId(['templatename' => $templateName, 'module' => 'Contacts'])) {
                continue;
            }

            EMAILMaker_Record_Model::saveTemplate([
                'templatename' => $templateName,
                'module' => 'Contacts',
                'description' => $description,
                'subject' => $subject,
                'body' => Api_PortalMail_Helper::getBuiltInBody($templateName),
                'owner' => Users::getActiveAdminId(),
                'sharingtype' => 'public',
                'category' => 'system',
                'is_listview' => 0,
            ], 0);
        }
    }

    /**
     * Removes the cleanup cron and the Settings → Customer Portal menu item before an update, a disable or an
     * uninstall.
     *
     * @return void
     */
    public function deleteCustomLinks(): void
    {
        $this->updateCron(false);
        $this->updateSettingsLinks(false);
    }

    /**
     * The module has no record fields.
     *
     * @return array Empty list of blocks
     */
    public function getBlocks(): array
    {
        return [];
    }

    /**
     * Lists the tables owned by the module; deleteModule() drops them.
     *
     * @return array Table names
     */
    public function getTables(): array
    {
        return [
            'df_api_tokens',
            'df_api_login_attempts',
            'df_api_log',
            'df_api_password_resets',
            'df_api_payment_sessions',
            'df_api_payment_refunds',
            'df_api_subscriptions',
            'df_api_subscription_invoices',
        ];
    }

    /**
     * Creates or updates the module tables; safe to run repeatedly.
     *
     * @return void
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_api_tokens', 'id')
            ->createTable()
            ->createColumn('client_type', 'varchar(20) NOT NULL')
            ->createColumn('contact_id', 'int(19) NOT NULL')
            ->createColumn('token_hash', 'char(64) NOT NULL')
            ->createColumn('client_name', 'varchar(100) DEFAULT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createColumn('expires_at', 'datetime NOT NULL')
            ->createColumn('max_expires_at', 'datetime NOT NULL')
            ->createColumn('last_used_at', 'datetime DEFAULT NULL')
            ->createColumn('ip', 'varchar(45) DEFAULT NULL')
            ->createColumn('revoked', 'tinyint(1) NOT NULL DEFAULT 0')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_tokens_hash` (`token_hash`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_tokens_contact` (`contact_id`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_tokens_expires` (`expires_at`)')
            ->createKey('CONSTRAINT `fk_df_api_tokens_contact` FOREIGN KEY IF NOT EXISTS (`contact_id`) REFERENCES `vtiger_contactdetails` (`contactid`) ON DELETE CASCADE');

        $this->getTable('df_api_login_attempts', 'id')
            ->createTable()
            ->createColumn('user_name', 'varchar(100) NOT NULL')
            ->createColumn('ip', 'varchar(45) NOT NULL')
            ->createColumn('attempted_at', 'datetime NOT NULL')
            ->createKey('INDEX IF NOT EXISTS `df_api_login_attempts_user` (`user_name`, `ip`, `attempted_at`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_login_attempts_ip` (`ip`, `attempted_at`)');

        $this->getTable('df_api_log', 'id')
            ->createTable()
            ->createColumn('operation', 'varchar(100) NOT NULL')
            ->createColumn('client_type', 'varchar(20) NOT NULL')
            ->createColumn('contact_id', 'int(19) DEFAULT NULL')
            ->createColumn('ip', 'varchar(45) DEFAULT NULL')
            ->createColumn('success', 'tinyint(1) NOT NULL DEFAULT 0')
            ->createColumn('error_code', 'varchar(50) DEFAULT NULL')
            ->createColumn('duration_ms', 'int(11) DEFAULT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createKey('INDEX IF NOT EXISTS `df_api_log_created` (`created_at`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_log_contact` (`contact_id`)');

        $this->getTable('df_api_password_resets', 'id')
            ->createTable()
            ->createColumn('contact_id', 'int(19) NOT NULL')
            ->createColumn('code_hash', 'char(64) NOT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createColumn('expires_at', 'datetime NOT NULL')
            ->createColumn('ip', 'varchar(45) DEFAULT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_password_resets_hash` (`code_hash`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_password_resets_expires` (`expires_at`)')
            ->createKey('CONSTRAINT `fk_df_api_password_resets_contact` FOREIGN KEY IF NOT EXISTS (`contact_id`) REFERENCES `vtiger_contactdetails` (`contactid`) ON DELETE CASCADE');

        $this->getTable('df_api_payment_sessions', 'id')
            ->createTable()
            ->createColumn('reference', 'char(32) NOT NULL')
            ->createColumn('gateway', 'varchar(20) NOT NULL')
            ->createColumn('gateway_session_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('contact_id', 'int(19) NOT NULL')
            ->createColumn('module', 'varchar(50) NOT NULL')
            ->createColumn('record_id', 'int(19) NOT NULL')
            ->createColumn('amount', 'decimal(25,8) NOT NULL')
            ->createColumn('currency', 'char(3) NOT NULL')
            ->createColumn('language', 'varchar(10) DEFAULT NULL')
            ->createColumn('status', 'varchar(20) NOT NULL')
            ->createColumn('payment_id', 'int(19) DEFAULT NULL')
            ->createColumn('invoice_id', 'int(19) DEFAULT NULL')
            ->createColumn('transaction_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createColumn('updated_at', 'datetime NOT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_payment_sessions_reference` (`reference`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_payment_sessions_gateway` (`gateway`, `gateway_session_id`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_payment_sessions_record` (`record_id`, `status`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_payment_sessions_transaction` (`transaction_id`)');

        $this->getTable('df_api_payment_refunds', 'id')
            ->createTable()
            ->createColumn('refund_id', 'varchar(255) NOT NULL')
            ->createColumn('session_id', 'int(19) NOT NULL')
            ->createColumn('amount', 'decimal(25,8) NOT NULL')
            ->createColumn('currency', 'char(3) NOT NULL')
            ->createColumn('payment_id', 'int(19) DEFAULT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_payment_refunds_refund` (`refund_id`)');

        $this->getTable('df_api_subscriptions', 'id')
            ->createTable()
            ->createColumn('reference', 'char(32) NOT NULL')
            ->createColumn('gateway', 'varchar(20) NOT NULL')
            ->createColumn('gateway_session_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('subscription_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('customer_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('contact_id', 'int(19) NOT NULL')
            ->createColumn('salesorder_id', 'int(19) NOT NULL')
            ->createColumn('status', 'varchar(20) NOT NULL')
            ->createColumn('frequency', 'varchar(50) NOT NULL')
            ->createColumn('regular_amount', 'decimal(25,8) NOT NULL')
            ->createColumn('currency', 'char(3) NOT NULL')
            ->createColumn('language', 'varchar(10) DEFAULT NULL')
            ->createColumn('current_period_end', 'datetime DEFAULT NULL')
            ->createColumn('cancel_at_period_end', 'tinyint(1) NOT NULL DEFAULT 0')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createColumn('updated_at', 'datetime NOT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_subscriptions_reference` (`reference`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_subscriptions_gateway` (`gateway`, `gateway_session_id`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_subscriptions_subscription` (`subscription_id`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_subscriptions_salesorder` (`salesorder_id`, `status`)');

        $this->getTable('df_api_subscription_invoices', 'id')
            ->createTable()
            ->createColumn('subscription_row_id', 'int(19) NOT NULL')
            ->createColumn('stripe_invoice_id', 'varchar(255) NOT NULL')
            ->createColumn('transaction_id', 'varchar(255) DEFAULT NULL')
            ->createColumn('invoice_id', 'int(19) DEFAULT NULL')
            ->createColumn('payment_id', 'int(19) DEFAULT NULL')
            ->createColumn('amount', 'decimal(25,8) NOT NULL')
            ->createColumn('currency', 'char(3) NOT NULL')
            ->createColumn('created_at', 'datetime NOT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `df_api_subscription_invoices_invoice` (`stripe_invoice_id`)')
            ->createKey('INDEX IF NOT EXISTS `df_api_subscription_invoices_transaction` (`transaction_id`)');
    }

    /**
     * No data migration exists yet; safe to run repeatedly.
     *
     * @return void
     */
    public function migrate(): void
    {
    }
}
