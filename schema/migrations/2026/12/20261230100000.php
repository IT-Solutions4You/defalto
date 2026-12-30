<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

if (!class_exists('Migration_20261230100000')) {
    class Migration_20261230100000 extends AbstractMigrations
    {
        /**
         * The Due Date of the payment modules is optional: a payment without a payment date and a due date has the
         * status Created, and a bulk payment (Pay selected) is saved without a due date. The field was mandatory, so
         * such payments could not be saved again. Installed payment modules get the optional field here, without
         * waiting for their own update; a payment module installed later takes it from Core_PaymentInstall_Model.
         *
         * @param string $fileName Migration file name
         * @return void
         * @throws Exception
         */
        public function migrate(string $fileName): void
        {
            $db = PearDatabase::getInstance();

            foreach (Core_PaymentConfig_Helper::PAYMENT_MODULES as $moduleName) {
                $moduleInstance = Vtiger_Module::getInstance($moduleName);
                $field = $moduleInstance ? Vtiger_Field::getInstance('due_date', $moduleInstance) : false;

                if (!$field) {
                    continue;
                }

                $db->pquery('UPDATE vtiger_field SET typeofdata = ? WHERE fieldid = ?', ['D~O', $field->id]);
                Core_Install_Model::logSuccess($moduleName . ': Due Date is optional');
            }
        }
    }
} else {
    $baseFileName = str_replace('.php', '', basename(__FILE__));
    $this->makeAborting($this->wrongClassName . $baseFileName);
}
