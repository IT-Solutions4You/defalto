<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Vtiger_Install_Model extends Core_Install_Model
{
    public array $registerFieldTypes = [
        [Vtiger_Field_Model::UITYPE_CURRENCY_CODE, Vtiger_Field_Model::CURRENCY_LIST],
        [Vtiger_Field_Model::UITYPE_REGION, 'region'],
        [Vtiger_Field_Model::UITYPE_TAX, 'tax'],
        [Vtiger_Field_Model::UITYPE_COUNTRY, 'country'],
        [Vtiger_Field_Model::UITYPE_MULTI_REFERENCE, Vtiger_Field_Model::MULTI_REFERENCE_TYPE],
        [Vtiger_Field_Model::UITYPE_AMOUNT_CURRENCY, 'currency'],
        [Core_Checklist_Model::UI_TYPE, 'checklist'],
    ];

    public array $registerEventHandler = [
        ['vtiger.entity.aftersave.final', 'modules/Core/handlers/Checklist.php', 'Core_Checklist_Handler', '[]', []],
    ];

    /**
     * @var array
     * [name, handler, frequency, module, sequence, description]
     */
    public array $registerCron = [
        ['Workflow', 'cron/modules/com_vtiger_workflow/com_vtiger_workflow.php', 900, 'com_vtiger_workflow', 1, 'Recommended frequency for Workflow is 15 mins'],
        ['RecurringInvoice', 'cron/modules/SalesOrder/RecurringInvoice.php', 3600, 'SalesOrder', 2, 'Recommended frequency for RecurringInvoice is 1 hour'],
        ['SendReminder', 'cron/SendReminder.php', 900, 'Appointments', 3, 'Recommended frequency for SendReminder is 15 mins'],
        ['MailScanner', 'cron/MailScanner.php', 900, 'Settings', 4, 'Recommended frequency for MailScanner is 15 mins'],
        ['PaymentStatus', 'cron/PaymentStatus.php', 86400, 'Core', 5, 'Updates payment statuses by payment date and due date'],
    ];

    public function addCustomLinks(): void
    {
    }

    public function deleteCustomLinks(): void
    {
    }

    public function getBlocks(): array
    {
        return [];
    }

    public function getTables(): array
    {
        return [];
    }

    /**
     * Installs the system-level setup owned by Vtiger: shared tables, cron jobs, field types and Defalto webservice operations.
     *
     * @return void
     * @throws Exception
     */
    public function installModule()
    {
        if ($this->isRequiredInstallTables()) {
            $this->installTables();
        }

        $this->updateCron();
        $this->updateFieldTypes();
        $this->updateEventHandler();
        (new Core_WebserviceOperation_Model())->registerOperations();
    }

    /**
     * @throws Exception
     */
    public function installTables(): void
    {
        foreach (Core_CreateTables_Config::getAll() as $className) {
            if (class_exists($className) && method_exists($className, 'createTables')) {
                (new $className())->createTables();
            }
        }

        $this->createPicklistTable('vtiger_taxtype', 'taxtypeid', 'taxtype');
    }

    /**
     * @return void
     * @throws Exception
     */
    public function migrate()
    {
        // Registered first so that a failure in a later migration step cannot leave the operations missing.
        (new Core_WebserviceOperation_Model())->registerOperations();
        self::logSuccess('Webservice operations registered');

        $fieldTable = (new Vtiger_Field_Model())->getFieldTable();
        $fieldTable->updateData(['columnname' => 'assigned_user_id', 'fieldname' => 'assigned_user_id'], ['columnname' => 'smownerid']);
        $fieldTable->updateData(['columnname' => 'creator_user_id', 'fieldname' => 'creator_user_id'], ['columnname' => 'smcreatorid']);
        $fieldTable->updateData(['columnname' => 'createdtime', 'fieldname' => 'createdtime'], ['columnname' => 'createdtime']);
        $fieldTable->updateData(['columnname' => 'modifiedtime', 'fieldname' => 'modifiedtime'], ['columnname' => 'modifiedtime']);

        $this->getDB()->pquery('DELETE FROM vtiger_field WHERE fieldid NOT IN (SELECT min(fieldid) FROM vtiger_field GROUP BY tabid,columnname,tablename,fieldname)');

        self::logSuccess('Files delete start');

        foreach (Core_DeleteFiles_Config::getAll() as $deleteFile) {
            self::logSuccess('File delete: ' . $deleteFile);

            if (is_file($deleteFile) && unlink($deleteFile)) {
                self::logSuccess('File deleted');
            } else {
                self::logInfo('File already deleted');
            }
        }

        self::logSuccess('Files delete end');
        self::logSuccess('Create links start');

        foreach (Core_CreateLinks_Config::getAll() as $className) {
            if (class_exists($className) && method_exists($className, 'createLinks')) {
                (new $className())->createLinks();
            }
        }

        self::logSuccess('Create links end');
    }
}
