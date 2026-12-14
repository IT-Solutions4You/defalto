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
         * Approvals 1.1: table of the discount limits of the roles (df_approval_role_limits) and the hidden request field
         * approver_role. Only the schema and the missing field are created; no rows are written.
         *
         * @param string $fileName
         *
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            Core_Install_Model::getInstance('module.postupdate', 'Approvals')->installNewFields(['approver_role']);
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
