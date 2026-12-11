<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261209160000')) {
    class Migration_20261209160000 extends AbstractMigrations
    {
        /**
         * Automatic item discounts: item fields auto_discount and auto_discount_source, wider InventoryItem settings value
         * for the discount matrix and the Accounts picklist discount_group. Only missing fields are created.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            Core_Install_Model::getInstance('module.postupdate', 'InventoryItem')->installNewFields(['auto_discount', 'auto_discount_source']);
            Core_Install_Model::getInstance('module.postupdate', 'Accounts')->installNewFields(['discount_group']);
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
