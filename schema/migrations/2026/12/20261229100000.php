<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261229100000')) {
    class Migration_20261229100000 extends AbstractMigrations
    {
        /**
         * Removes the storage of the discount matrix, which the Discounts and DiscountExceptions modules replace:
         * - Accounts: picklist field discount_group with its column, values and picklist table;
         * - InventoryItem: table df_inventoryitem_discount_exceptions and the setting discount_matrix.
         * The item fields auto_discount and auto_discount_source, the document settings and the role limits are kept.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            Core_Install_Model::getInstance('module.postupdate', 'Accounts')->deleteField('discount_group');

            // Completes the removal when the field was already deleted or its delete handler is not registered
            Core_DatabaseData_Model::getTableInstance('vtiger_account')->clearTableColumns()->dropColumn('discount_group');
            Core_DatabaseData_Model::getTableInstance('vtiger_discount_group')->dropTable();
            Core_DatabaseData_Model::getTableInstance('vtiger_picklist')->deleteData(['name' => 'discount_group']);

            Core_DatabaseData_Model::getTableInstance('df_inventoryitem_discount_exceptions')->dropTable();
            Core_DatabaseData_Model::getTableInstance('df_inventoryitem_settings')->deleteData(['name' => 'discount_matrix']);
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
