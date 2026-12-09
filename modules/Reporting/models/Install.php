<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Reporting_Install_Model extends Core_Install_Model
{
    public array $registerCron = [
        ['ReportingDistribution', 'modules/Reporting/cron/Distribution.php', 900, 'Reporting'],
    ];
    public array $popupFields = ['report_name', 'primary_module', 'folder', 'description', 'max_entries',];
    public bool $registerDefaultSummaryWidgets = false;
    public array $registerSummaryWidgets = [
        ['Reporting', 'Reporting', 'module=Reporting&view=Widget&record=$RECORD$&mode=showReport', '', 0],
    ];
    public array $relatedListFields = [['report_name', 'primary_module', 'folder', 'description', 'max_entries',]];
    protected string $moduleName = 'Reporting';
    protected string $parentName = 'Tools';

    public function addCustomLinks(): void
    {
        $this->updateCron();
        $this->removeDistributionWorkflow();
        $this->registerDashboardWidget();
    }

    public function registerDashboardWidget(): void
    {
        $home = Vtiger_Module::getInstance('Home');

        if ($home) {
            // addLink preserves the existing link ID and users' dashboard configurations on updates.
            $home->addLink('DASHBOARDWIDGET', 'Reporting', Reporting_Dashboard_Model::WIDGET_URL);
        }
    }

    public function removeDistributionWorkflow(): void
    {
        $table = $this->getTable('com_vtiger_workflow_tasktypes', 'id');
        $search = ['tasktypename' => 'Reporting_DistributionTask_Model'];

        if (!$table->selectData(['id'], $search)) {
            return;
        }

        // Keep stored workflow definitions loadable without changing or deleting their task content.
        $this->retrieveDB();
        $tasks = $this->db->pquery('SELECT task_id FROM com_vtiger_workflowtasks WHERE task LIKE ? LIMIT 1', ['%"Reporting_DistributionTask_Model"%']);

        if ($this->db->num_rows($tasks)) {
            $table->updateData(['modules' => '{"include":["__retired_reporting_distribution__"],"exclude":[]}'], $search);
        } else {
            $table->deleteData($search);
        }
    }

    public function deleteCustomLinks(): void
    {
        $home = Vtiger_Module::getInstance('Home');

        if ($home) {
            $home->deleteLink('DASHBOARDWIDGET', 'Reporting');
        }
    }

    public function installModule()
    {
        $isNewModule = !Vtiger_Module::getInstance($this->moduleName);

        parent::installModule();

        if ($isNewModule) {
            $moduleInstance = Vtiger_Module::getInstance($this->moduleName);

            if ($moduleInstance) {
                $moduleInstance->setDefaultSharing('Private');
            }
        }
    }

    public function retrieveBlocks(): void
    {
        self::$fieldsConfig['Reporting'] = $this->getBlocks();
    }

    /**
     * @throws Exception
     */
    public function createField(string $fieldName, array $fieldParams): Vtiger_Field_Model|bool
    {
        $fieldInstance = parent::createField($fieldName, $fieldParams);

        if (in_array($fieldName, ['chart_type', 'chart_position', 'chart_config'], true) && $fieldInstance && !empty($fieldParams['block'])) {
            $blockInstance = $fieldParams['block'];
            $fieldInstance->block = $blockInstance;
            $fieldInstance->getFieldTable()->updateData(
                ['block' => $blockInstance->id],
                ['fieldid' => $fieldInstance->id],
            );
        }

        if ('sharing_type' === $fieldName && $fieldInstance) {
            $this->setSharingTypeFieldSequence($fieldInstance);
        }

        return $fieldInstance;
    }

    public function getBlocks(): array
    {
        return [
            'LBL_TABS' => [
                'report_type' => [
                    'column' => 'report_type',
                    'label' => 'Report Type',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [
                        'tabular',
                        'summary',
                    ],
                    'filter' => 1,
                    'filter_sequence' => 2,
                    'typeofdata' => 'V~M',
                    'ajaxeditable' => 0,
                    'picklist_overwrite' => true
                ],
                'primary_module' => [
                    'column' => 'primary_module',
                    'label' => 'Primary module',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [],
                    'filter' => 1,
                    'filter_sequence' => 3,
                    'typeofdata' => 'V~M',
                    'headerfield' => 1,
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_DETAILS' => [
                'report_name' => [
                    'uitype' => 2,
                    'column' => 'report_name',
                    'table' => 'df_reporting',
                    'label' => 'Report Name',
                    'typeofdata' => 'V~M',
                    'quickcreate' => 0,
                    'entity_identifier' => 1,
                    'summaryfield' => 1,
                    'filter' => 1,
                    'filter_sequence' => 1,
                ],
                'folder' => [
                    'column' => 'folder',
                    'label' => 'Folder',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [],
                    'filter' => 1,
                    'filter_sequence' => 4,
                    'headerfield' => 1,
                ],
                'description' => [
                    'uitype' => 19,
                    'column' => 'description',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Description',
                    'filter' => 1,
                    'filter_sequence' => 5,
                    'headerfield' => 1,
                ],
                'max_entries' => [
                    'uitype' => 7,
                    'column' => 'max_entries',
                    'label' => 'Max Entries',
                    'table' => 'df_reporting',
                    'headerfield' => 1,
                ],
                'currency_id' => [
                    'label' => 'Currency',
                    'uitype' => 117,
                    'typeofdata' => 'I~M',
                ],
                'group_by_currency' => [
                    'label' => 'Group calculations by currency',
                    'uitype' => 56,
                    'typeofdata' => 'C~O',
                    'defaultvalue' => 0,
                ],
                'conversion_rate' => [
                    'label' => 'Conversion Rate',
                    'uitype' => 1,
                    'presence' => Vtiger_Field_Model::PRESENCE_HIDDEN,
                    'typeofdata' => 'N~O',
                ],
                'distribution_enabled' => [
                    'column' => 'distribution_enabled',
                    'table' => 'df_reporting',
                    'uitype' => 56,
                    'columntype' => 'TINYINT(1) NULL DEFAULT 0',
                    'label' => 'LBL_ENABLED',
                    'typeofdata' => 'C~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_frequency' => [
                    'column' => 'distribution_frequency',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'columntype' => 'VARCHAR(10) NULL',
                    'label' => 'LBL_FREQUENCY',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_weekday' => [
                    'column' => 'distribution_weekday',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'columntype' => 'VARCHAR(1) NULL',
                    'label' => 'LBL_WEEKDAY',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_monthday' => [
                    'column' => 'distribution_monthday',
                    'table' => 'df_reporting',
                    'uitype' => 7,
                    'columntype' => 'INT(2) NULL',
                    'label' => 'LBL_MONTHDAY',
                    'typeofdata' => 'I~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_time' => [
                    'column' => 'distribution_time',
                    'table' => 'df_reporting',
                    'uitype' => 14,
                    'columntype' => 'VARCHAR(8) NULL',
                    'label' => 'LBL_TIME',
                    'typeofdata' => 'T~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_timezone' => [
                    'column' => 'distribution_timezone',
                    'table' => 'df_reporting',
                    'uitype' => 1,
                    'columntype' => 'VARCHAR(64) NULL',
                    'label' => 'LBL_TIMEZONE',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_members' => [
                    'column' => 'distribution_members',
                    'table' => 'df_reporting',
                    'uitype' => 33,
                    'columntype' => 'TEXT NULL',
                    'label' => 'LBL_RECIPIENTS',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_external' => [
                    'column' => 'distribution_external',
                    'table' => 'df_reporting',
                    'uitype' => 21,
                    'columntype' => 'TEXT NULL',
                    'label' => 'LBL_EXTERNAL',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_external_user' => [
                    'column' => 'distribution_external_user',
                    'table' => 'df_reporting',
                    'uitype' => 77,
                    'columntype' => 'INT(19) NULL',
                    'label' => 'LBL_EXTERNAL_USER',
                    'typeofdata' => 'I~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_subject' => [
                    'column' => 'distribution_subject',
                    'table' => 'df_reporting',
                    'uitype' => 1,
                    'columntype' => 'VARCHAR(255) NULL',
                    'label' => 'LBL_SUBJECT',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_text' => [
                    'column' => 'distribution_text',
                    'table' => 'df_reporting',
                    'uitype' => 21,
                    'columntype' => 'TEXT NULL',
                    'label' => 'LBL_EMAIL_CONTENT',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_inline' => [
                    'column' => 'distribution_inline',
                    'table' => 'df_reporting',
                    'uitype' => 56,
                    'columntype' => 'TINYINT(1) NULL DEFAULT 0',
                    'label' => 'LBL_INLINE',
                    'typeofdata' => 'C~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_pdf' => [
                    'column' => 'distribution_pdf',
                    'table' => 'df_reporting',
                    'uitype' => 56,
                    'columntype' => 'TINYINT(1) NULL DEFAULT 0',
                    'label' => 'PDF',
                    'typeofdata' => 'C~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_xlsx' => [
                    'column' => 'distribution_xlsx',
                    'table' => 'df_reporting',
                    'uitype' => 56,
                    'columntype' => 'TINYINT(1) NULL DEFAULT 0',
                    'label' => 'XLSX',
                    'typeofdata' => 'C~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_archive' => [
                    'column' => 'distribution_archive',
                    'table' => 'df_reporting',
                    'uitype' => 56,
                    'columntype' => 'TINYINT(1) NULL DEFAULT 0',
                    'label' => 'LBL_ARCHIVE',
                    'typeofdata' => 'C~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_owner_id' => [
                    'column' => 'distribution_owner_id',
                    'table' => 'df_reporting',
                    'uitype' => 77,
                    'columntype' => 'INT(19) NULL',
                    'label' => 'LBL_SCHEDULE_OWNER',
                    'typeofdata' => 'I~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_next_run' => [
                    'column' => 'distribution_next_run',
                    'table' => 'df_reporting',
                    'uitype' => 70,
                    'columntype' => 'DATETIME NULL',
                    'label' => 'LBL_NEXT_RUN',
                    'typeofdata' => 'DT~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
                'distribution_revision' => [
                    'column' => 'distribution_revision',
                    'table' => 'df_reporting',
                    'uitype' => 1,
                    'columntype' => 'VARCHAR(32) NULL',
                    'label' => 'LBL_DISTRIBUTION',
                    'typeofdata' => 'V~O',
                    'displaytype' => 3,
                    'ajaxeditable' => 0,
                    'masseditable' => 0,
                    'quickcreate' => 0,
                ],
            ],
            'LBL_COLUMNS' => [
                'fields' => [
                    'columntype' => 'TEXT',
                    'column' => 'fields',
                    'label' => 'Fields',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
                'sort_by' => [
                    'columntype' => 'TEXT',
                    'column' => 'sort_by',
                    'label' => 'Sort By',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
                'labels' => [
                    'columntype' => 'TEXT',
                    'column' => 'labels',
                    'label' => 'Labels',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
                'width' => [
                    'columntype' => 'TEXT',
                    'column' => 'width',
                    'label' => 'Width',
                    'table' => 'df_reporting',
                ],
                'align' => [
                    'columntype' => 'TEXT',
                    'column' => 'align',
                    'label' => 'Align',
                    'table' => 'df_reporting',
                ],
            ],
            'LBL_CALCULATIONS' => [
                'calculation' => [
                    'columntype' => 'TEXT',
                    'column' => 'calculation',
                    'label' => 'Calculation',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_GROUPING' => [
                'group_by' => [
                    'columntype' => 'TEXT',
                    'column' => 'group_by',
                    'label' => 'Group By',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_CHARTS' => [
                'chart_type' => [
                    'column' => 'chart_type',
                    'label' => 'Chart Type',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [
                        'bar',
                        'line',
                        'pie',
                        'doughnut',
                    ],
                    'picklist_overwrite' => true,
                    'defaultvalue' => 'bar',
                    'ajaxeditable' => 0,
                ],
                'chart_position' => [
                    'column' => 'chart_position',
                    'label' => 'Chart Position',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [
                        'above',
                        'below',
                    ],
                    'picklist_overwrite' => true,
                    'defaultvalue' => 'above',
                    'ajaxeditable' => 0,
                ],
                'chart_config' => [
                    'columntype' => 'TEXT',
                    'column' => 'chart_config',
                    'label' => 'Chart Axes',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_FILTERS' => [
                'filter' => [
                    'columntype' => 'TEXT',
                    'column' => 'filter',
                    'label' => 'Filter',
                    'table' => 'df_reporting',
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_SHARING' => [
                'assigned_user_id' => [
                    'uitype' => 53,
                    'column' => 'assigned_user_id',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Assigned To',
                    'typeofdata' => 'V~M',
                    'quickcreate' => 0,
                    'summaryfield' => 1,
                    'filter' => 1,
                    'filter_sequence' => 6,
                ],
                'sharing_type' => [
                    'column' => 'sharing_type',
                    'label' => 'Sharing Access',
                    'table' => 'df_reporting',
                    'uitype' => 15,
                    'picklist_values' => [
                        'private',
                        'all',
                        'selected',
                    ],
                    'picklist_overwrite' => true,
                    'defaultvalue' => 'private',
                    'typeofdata' => 'V~M',
                    'ajaxeditable' => 0,
                ],
                'sharing' => [
                    'uitype' => 33,
                    'columntype' => 'TEXT',
                    'column' => 'sharing',
                    'label' => 'Sharing',
                    'table' => 'df_reporting',
                ],
            ],
            'LBL_RENDERED_TABLE' => [
                'rendered_table' => [
                    'columntype' => 'VARCHAR(100)',
                    'column' => 'rendered_table',
                    'label' => 'rendered_table',
                    'table' => 'df_reporting',
                ]
            ],
        ];
    }

    public function getTables(): array
    {
        return [
            'df_reporting',
            'df_reportingcf',
            'df_reporting_distribution_run',
            'df_reporting_delivery',
        ];
    }

    /**
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_reporting', null)
            ->createTable('reportingid', 'INT(19) PRIMARY KEY')
            ->createColumn('group_by', 'TEXT')
            ->createColumn('chart_config', 'TEXT')
            ->createColumn('chart_position', 'VARCHAR(20) NOT NULL DEFAULT \'above\'')
            ->createColumn('currency_id', 'INT(19) DEFAULT NULL')
            ->createColumn('group_by_currency', 'TINYINT(1) NOT NULL DEFAULT 0')
            ->createColumn('conversion_rate', 'DECIMAL(25,8) DEFAULT NULL')
            ->createColumn('sharing_type', 'VARCHAR(20) NOT NULL DEFAULT \'selected\'')
            ->createColumn('distribution_enabled', 'TINYINT(1) NULL DEFAULT 0')
            ->createColumn('distribution_frequency', 'VARCHAR(10) NULL')
            ->createColumn('distribution_weekday', 'VARCHAR(1) NULL')
            ->createColumn('distribution_monthday', 'INT(2) NULL')
            ->createColumn('distribution_time', 'VARCHAR(8) NULL')
            ->createColumn('distribution_timezone', 'VARCHAR(64) NULL')
            ->createColumn('distribution_members', 'TEXT NULL')
            ->createColumn('distribution_external', 'TEXT NULL')
            ->createColumn('distribution_external_user', 'INT(19) NULL')
            ->createColumn('distribution_subject', 'VARCHAR(255) NULL')
            ->createColumn('distribution_text', 'TEXT NULL')
            ->createColumn('distribution_inline', 'TINYINT(1) NULL DEFAULT 0')
            ->createColumn('distribution_pdf', 'TINYINT(1) NULL DEFAULT 0')
            ->createColumn('distribution_xlsx', 'TINYINT(1) NULL DEFAULT 0')
            ->createColumn('distribution_archive', 'TINYINT(1) NULL DEFAULT 0')
            ->createColumn('distribution_owner_id', 'INT(19) NULL')
            ->createColumn('distribution_next_run', 'DATETIME NULL')
            ->createColumn('distribution_revision', 'VARCHAR(32) NULL')
            ->createKey('KEY IF NOT EXISTS distribution_due (distribution_enabled,distribution_next_run)');

        $this->getTable('df_reporting_distribution_run', 'id')
            ->createTable()
            ->createColumn('report_id', 'INT(19) NOT NULL')
            ->createColumn('owner_id', 'INT(19) NOT NULL')
            ->createColumn('request_key', 'VARCHAR(64) NOT NULL')
            ->createColumn('options', 'TEXT NOT NULL')
            ->createColumn('source', 'VARCHAR(20) NOT NULL')
            ->createColumn('created_at', 'DATETIME NOT NULL')
            ->createColumn('status', "VARCHAR(20) NOT NULL DEFAULT 'pending'")
            ->createKey('UNIQUE KEY IF NOT EXISTS request_key (request_key)')
            ->createKey('KEY IF NOT EXISTS pending (status,id)')
            ->createKey('KEY IF NOT EXISTS report_id (report_id)');
        $this->getTable('df_reporting_delivery', 'id')
            ->createTable()
            ->createColumn('run_id', 'INT(19) NOT NULL')
            ->createColumn('user_id', 'INT(19) NOT NULL')
            ->createColumn('address', 'VARCHAR(254) NOT NULL')
            ->createColumn('address_key', 'VARCHAR(64) NOT NULL')
            ->createColumn('status', "VARCHAR(20) NOT NULL DEFAULT 'pending'")
            ->createColumn('message', 'TEXT NULL')
            ->createColumn('updated_at', 'DATETIME NULL')
            ->createColumn('email_id', 'INT(19) NULL')
            ->createColumn('document_ids', 'TEXT NULL')
            ->createKey('UNIQUE KEY IF NOT EXISTS run_address (run_id,address_key)');

        $this->createPicklistTable('vtiger_primary_module', 'primary_moduleid', 'primary_module');
        $this->createPicklistTable('vtiger_folder', 'folderid', 'folder');
        $this->createPicklistTable('vtiger_sharing_type', 'sharing_typeid', 'sharing_type');
        $this->createPicklistTable('vtiger_sharing', 'sharingid', 'sharing');
    }

    protected function setSharingTypeFieldSequence(Vtiger_Field_Model $sharingTypeField): void
    {
        $sharingField = $this->getFieldInstance('sharing');

        if (!$sharingField->getId()) {
            return;
        }

        $sharingSequence = (int)$sharingField->get('sequence');
        $sharingTypeSequence = (int)$sharingTypeField->get('sequence');

        if ($sharingTypeSequence < $sharingSequence) {
            return;
        }

        $sharingTypeField->getFieldTable()->updateData(
            ['sequence' => $sharingSequence],
            ['fieldid' => $sharingTypeField->getId()],
        );
        $sharingField->getFieldTable()->updateData(
            ['sequence' => $sharingSequence + 1],
            ['fieldid' => $sharingField->getId()],
        );
    }
}
