<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261229210000')) {
    class Migration_20261229210000 extends AbstractMigrations
    {
        /**
         * Automatic item discounts and discount approvals. Only the schema, modules, missing fields and widget links are
         * created; no record rows are written. Safe to run repeatedly.
         * - Accounts: reference fields discountid and discountexceptionid; they must exist before the modules, whose
         *   related lists use them.
         * - Discounts and DiscountExceptions: new modules; an already installed Discounts gets the fields default_discount
         *   and default_max_discount and the event handler that checks them.
         * - InventoryItem: item fields auto_discount and auto_discount_source, "Discounts" summary widget of Accounts.
         * - Approvals: table of the discount limits of the roles (df_approval_role_limits) and the hidden request field
         *   approver_role; skipped when the module is not installed.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            Core_Install_Model::getInstance('module.postupdate', 'Accounts')->installNewFields(['discountid', 'discountexceptionid']);
            Core_Install_Model::getInstance('module.postinstall', 'Discounts')->installModule();
            Core_Install_Model::getInstance('module.postinstall', 'DiscountExceptions')->installModule();

            $discounts = Core_Install_Model::getInstance('module.postupdate', 'Discounts');
            $discounts->installNewFields(['default_discount', 'default_max_discount']);
            $discounts->updateEventHandler();

            $inventoryItem = Core_Install_Model::getInstance('module.postupdate', 'InventoryItem');
            $inventoryItem->installNewFields(['auto_discount', 'auto_discount_source']);
            $inventoryItem->updateSummaryWidgets();

            Core_Install_Model::getInstance('module.postupdate', 'Approvals')->installNewFields(['approver_role']);
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
