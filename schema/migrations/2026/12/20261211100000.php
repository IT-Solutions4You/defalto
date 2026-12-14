<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261211100000')) {
    class Migration_20261211100000 extends AbstractMigrations
    {
        /**
         * Automatic item discounts, phase 2: table of the discount exceptions (df_inventoryitem_discount_exceptions).
         * Only the schema is created; no rows are written.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            Core_Install_Model::getInstance('module.postupdate', 'InventoryItem')->installDiscountExceptionsTable();
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
