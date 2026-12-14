<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261214100000')) {
    class Migration_20261214100000 extends AbstractMigrations
    {
        /**
         * Automatic item discounts and discount approvals. Only the schema, missing fields and widget links are created;
         * no record rows are written.
         * - InventoryItem: item fields auto_discount and auto_discount_source, wider settings value for the discount matrix.
         * - Accounts: picklist field discount_group.
         * - InventoryItem: table of the discount exceptions (df_inventoryitem_discount_exceptions).
         * - Accounts: "Discounts" summary widget (InventoryItem_Install_Model::$registerSummaryWidgets);
         *   existing widget links keep their sequence and state.
         * - Approvals: table of the discount limits of the roles (df_approval_role_limits) and the hidden request field
         *   approver_role.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            $inventoryItem = Core_Install_Model::getInstance('module.postupdate', 'InventoryItem');
            $inventoryItem->installNewFields(['auto_discount', 'auto_discount_source']);
            Core_Install_Model::getInstance('module.postupdate', 'Accounts')->installNewFields(['discount_group']);
            $inventoryItem->installDiscountExceptionsTable();
            $inventoryItem->updateSummaryWidgets();
            Core_Install_Model::getInstance('module.postupdate', 'Approvals')->installNewFields(['approver_role']);
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
