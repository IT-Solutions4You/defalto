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
     * Registers the cleanup cron and the Settings → Customer Portal menu item after install, enable or update.
     *
     * @return void
     */
    public function addCustomLinks(): void
    {
        $this->updateCron();
        $this->updateSettingsLinks();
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
