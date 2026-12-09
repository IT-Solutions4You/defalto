<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Project_Install_Model extends Core_Install_Model
{
    public array $requiredLibraries = ['dhtmlx/gantt', 'fullcalendar/fullcalendar'];
    public bool $registerDefaultSummaryWidgets = false;
    public array $registerSummaryWidgets = [
        ['Project', 'LBL_KEY_FIELDS', 'module=Project&view=Widget&record=$RECORD$&mode=showKeyFields&showDetails=1', '', 2],
        ['Project', 'LBL_CHECKLIST', 'module=Project&view=Widget&record=$RECORD$&mode=showChecklist&field=checklists', '', 4],
        ['Project', 'Documents', 'module=Project&view=Widget&record=$RECORD$&mode=showRelatedRecords&relatedModule=Documents&page=1&limit=5', '', 6],
        ['Project', 'Appointments', 'module=Project&view=Widget&record=$RECORD$&mode=showAppointments&relatedModule=Appointments&page=1&limit=5', '', 5],
        ['Project', 'ModComments', 'module=Project&view=Widget&record=$RECORD$&mode=showComments&relatedModule=ModComments&page=1&limit=5', '', 7],
        ['Project', 'HelpDesk', 'module=Project&view=Widget&record=$RECORD$&mode=showRelatedRecords&relatedModule=HelpDesk&page=1&limit=5', '', 9],
    ];

    /**
     * @var array
     * [Module, RelatedModule, RelatedLabel, RelatedActions, RelatedFunction]
     */
    public array $registerRelatedLists = [
        ['Project', 'ProjectTask', 'Project Tasks', ['ADD'], 'get_dependents_list', 'projectid'],
        ['Project', 'ProjectMilestone', 'Project Milestones', ['ADD'], 'get_dependents_list', 'projectid'],
        ['Project', 'ProjectTeam', 'Project Team', ['ADD'], 'get_dependents_list'],
        ['Project', 'HelpDesk', 'HelpDesk', ['ADD', 'SELECT',], 'get_related_list'],
        ['Project', 'Quotes', 'Quotes', ['SELECT',], 'get_related_list'],
        self::DOCUMENTS_RELATED_LIST,
        self::EMAILS_RELATED_LIST,
        self::APPOINTMENTS_RELATED_LIST,
    ];

    /**
     * [module, type, label, url, icon, sequence, handlerInfo]
     * @return array
     */
    public array $registerCustomLinks = [
        ['Project', 'DETAILVIEWBASIC', 'Add Document', 'delete:link'],
        ['Project', 'DETAILVIEWBASIC', 'Add Note', 'delete:link'],
        ['Project', 'DETAILVIEWWIDGET', 'LBL_KEY_METRICS', 'delete:link'],
        ['Project', 'DETAILVIEWBASIC', 'Add Project Task', 'delete:link'],
        ['Project', 'DETAILVIEWBASIC', 'View History', 'delete:link'],
        ['Project', 'DETAILVIEWWIDGET', 'LBL_MILESTONES', 'delete:link'],
        [
            'Project',
            'DETAILVIEWWIDGET',
            'LBL_TASKS',
            'module=Project&view=Widget&record=$RECORD$&mode=showRelatedRecords&relatedModule=ProjectTask&page=1&limit=5&template=TaskSummaryWidget.tpl',
            '',
            1,
        ],
        [
            'Project',
            'DETAILVIEWADVANCED',
            'Add Project Task',
            'javascript:Vtiger_Detail_Js.getInstanceByModuleName("Project").createSummaryRecord(this, "ProjectTask", "index.php?module=ProjectTask&view=QuickCreateAjax&projectid=$RECORD$")',
            '<i class="fa-solid fa-clipboard-check"></i>',
            0,
            [
                'path' => 'modules/Project/models/SummaryTask.php',
                'class' => 'Project_SummaryTask_Model',
                'method' => 'processCreateTaskLink',
            ],
        ],
        [
            'Project',
            'DETAILVIEW',
            'Add Project Task',
            'index.php?module=ProjectTask&view=Edit&projectid=$RECORD$&returnmodule=Project&returnrecord=$RECORD$&returnview=Detail',
            '<i class="vicon-projecttask"></i>',
            10,
            ['path' => 'modules/Project/models/RelationListView.php', 'class' => 'Project_RelationListView_Model', 'method' => 'isCreateLinkPermitted']
        ],
        [
            'Project',
            'DETAILVIEW',
            'Add Project Milestone',
            'index.php?module=ProjectMilestone&view=Edit&projectid=$RECORD$&returnmodule=Project&returnrecord=$RECORD$&returnview=Detail',
            '<i class="vicon-projectmilestone"></i>',
            20,
            ['path' => 'modules/Project/models/RelationListView.php', 'class' => 'Project_RelationListView_Model', 'method' => 'isCreateLinkPermitted']
        ],
        [
            'Project',
            'DETAILVIEW',
            'Add Project Team',
            'index.php?module=ProjectTeam&view=Edit&projectid=$RECORD$&returnmodule=Project&returnrecord=$RECORD$&returnview=Detail&relationOperation=true&sourceModule=Project&sourceRecord=$RECORD$',
            '<i class="fa-solid fa-users"></i>',
            30,
            ['path' => 'modules/Project/models/RelationListView.php', 'class' => 'Project_RelationListView_Model', 'method' => 'isCreateLinkPermitted']
        ],
        [
            'Project',
            'DETAILVIEW',
            'Add Ticket',
            'index.php?module=HelpDesk&view=Edit&returnmodule=Project&returnrecord=$RECORD$&returnview=Detail&relationOperation=true&sourceModule=Project&sourceRecord=$RECORD$',
            '<i class="fa-solid fa-headphones"></i>',
            40,
            ['path' => 'modules/Project/models/RelationListView.php', 'class' => 'Project_RelationListView_Model', 'method' => 'isCreateLinkPermitted']
        ],
        ['Project', 'DETAILVIEWTAB', 'LBL_CHART', 'index.php?module=Project&view=Detail&record=$RECORD$&mode=showChart', '<i class="fa-solid fa-chart-gantt"></i>', 0],
        ['Project', 'DETAILVIEWTAB', 'LBL_ORGANIZATION_SCHEDULE', 'index.php?module=Project&view=Detail&record=$RECORD$&mode=showSchedule', '<i class="fa-solid fa-calendar-days"></i>', 1],
        ['Project', 'LISTVIEWBASIC', 'LBL_GANTT_VIEW', 'index.php?module=Project&view=Gantt', 'fa-solid fa-chart-gantt'],
        ['Project', 'LISTVIEWBASIC', 'LBL_ORGANIZATION_SCHEDULE', 'index.php?module=Project&view=Schedule', 'fa-solid fa-calendar-days'],
        ['Project', 'DETAILVIEW', 'LBL_ORGANIZATION_SCHEDULE', 'index.php?module=Project&view=Schedule&projectid=$RECORD$', '<i class="fa-solid fa-calendar-days"></i>', 50],
        [
            'Project',
            'LISTVIEWQUICK',
            'Tasks List',
            'index.php?module=Project&view=List',
            '',
            0,
            ['path' => 'modules/Project/models/SummaryTask.php', 'class' => 'Project_SummaryTask_Model', 'method' => 'isTaskListLinkPermitted']
        ],
    ];

    public array $blocksHeaderFields = [
        'projectstatus',
        'account_id',
        'startdate',
        'targetenddate',
        'progress',
    ];

    public array $blocksSummaryFields = [
        'project_no',
        'projectname',
        'startdate',
        'targetenddate',
        'actualenddate',
        'projectstatus',
        'projectpriority',
        'account_id',
        'contact_id',
        'progress',
        'targetbudget',
        'projecttype',
        'projecturl',
        'potentialid',
        'description',
    ];

    public array $blocksListFields = [
        'projectname',
        'startdate',
        'targetenddate',
        'actualenddate',
        'account_id',
        'projectstatus',
        'targetbudget',
        'progress',
        'assigned_user_id',
    ];

    public array $blocksQuickCreateFields = [
        'projectname',
        'startdate',
        'targetenddate',
        'actualenddate',
        'projectstatus',
        'projectpriority',
        'account_id',
        'contact_id',
        'progress',
        'targetbudget',
        'projecttype',
        'projecturl',
        'assigned_user_id',
        'description'
    ];

    protected string $moduleNumbering = 'PROJ';

    public array $relatedListFields = [['projectname', 'account_id', 'contact_id', 'startdate', 'projectstatus', 'targetenddate', 'assigned_user_id',], 'startdate', 'DESC'];
    public array $popupFields = ['projectname', 'account_id', 'contact_id', 'startdate', 'projectstatus', 'targetenddate', 'assigned_user_id',];

    /**
     * @return void
     * @throws Exception
     */
    public function addCustomLinks(): void
    {
        $this->updateToStandardModule();
        $this->updateNumbering();
        $this->updateComments();
        $this->updateRelatedList();
        $this->updateHistory();
        $this->updateCustomLinks();
        $this->addRelatedListCharts();
        $this->addModuleToCustomerPortal();
    }

    /**
     * @return void
     * @throws Exception
     */
    public function addRelatedListCharts(): void
    {
        // Add Gnatt chart to the related list of the module
        $tabId = getTabid($this->moduleName);
        $relationId = $this->db->getUniqueID('vtiger_relatedlists');
        $sequenceResult = $this->db->pquery('SELECT max(sequence) as maxsequence FROM vtiger_relatedlists WHERE tabid=?', [$tabId]);
        $sequence = (int)$this->db->query_result($sequenceResult, 0, 'maxsequence') + 1;
        $this->db->pquery(
            'INSERT INTO vtiger_relatedlists(relation_id,tabid,related_tabid,name,sequence,label,presence) VALUES(?,?,?,?,?,?,?)',
            [$relationId, $tabId, 0, 'get_gantt_chart', $sequence, 'Charts', 0]
        );
    }

    /**
     * @return void
     */
    public function deleteCustomLinks(): void
    {
        $this->updateRelatedList(false);
        $this->updateCustomLinks(false);
        $this->updateComments(false);
        $this->updateHistory(false);
    }

    /**
     * @return array
     */
    public function getBlocks(): array
    {
        return [
            'LBL_PROJECT_INFORMATION' => [
                'projectname' => [
                    'uitype' => 2,
                    'column' => 'projectname',
                    'table' => 'vtiger_project',
                    'label' => 'Project Name',
                    'typeofdata' => 'V~M',
                    'quickcreate' => 1,
                    'entity_identifier' => 1,
                    'summaryfield' => 0,
                ],
                'startdate' => [
                    'uitype' => 23,
                    'column' => 'startdate',
                    'table' => 'vtiger_project',
                    'label' => 'Start Date',
                    'typeofdata' => 'D~O',
                    'quickcreate' => 1,
                    'summaryfield' => 0,
                    'headerfield' => 0,
                ],
                'targetenddate' => [
                    'uitype' => 23,
                    'column' => 'targetenddate',
                    'table' => 'vtiger_project',
                    'label' => 'Target End Date',
                    'typeofdata' => 'D~O~OTH~GE~startdate~Start Date',
                    'quickcreate' => 1,
                    'summaryfield' => 0,
                    'headerfield' => 0,
                ],
                'actualenddate' => [
                    'uitype' => 23,
                    'column' => 'actualenddate',
                    'table' => 'vtiger_project',
                    'label' => 'Actual End Date',
                    'typeofdata' => 'D~O~OTH~GE~startdate~Start Date',
                    'summaryfield' => 0,
                ],
                'projectstatus' => [
                    'uitype' => 15,
                    'column' => 'projectstatus',
                    'table' => 'vtiger_project',
                    'label' => 'Status',
                    'picklist_values' => [
                        ['prospecting', '#C8D6FB'],
                        ['initiated', '#5FA6FF'],
                        ['in progress', '#4C6CC9'],
                        ['waiting for feedback', '#FBF1C9'],
                        ['on hold', '#F0D98B'],
                        ['completed', '#5CE573'],
                        ['delivered', '#52C985'],
                        ['archived', '#6B7280'],
                    ],
                    'summaryfield' => 0,
                    'headerfield' => 0,
                ],
                'projectpriority' => [
                    'uitype' => 15,
                    'column' => 'projectpriority',
                    'table' => 'vtiger_project',
                    'label' => 'Priority',
                    'picklist_values' => [
                        ['low', '#EFF3FE'],
                        ['normal', '#E6B93D'],
                        ['high', '#E44D72'],
                    ],
                    'summaryfield' => 0,
                ],
                'account_id' => [
                    'name' => 'account_id',
                    'uitype' => 10,
                    'column' => 'account_id',
                    'table' => 'vtiger_project',
                    'label' => 'Account Name',
                    'readonly' => 1,
                    'presence' => 2,
                    'typeofdata' => 'I~O',
                    'quickcreate' => 1,
                    'displaytype' => 1,
                    'masseditable' => 1,
                    'summaryfield' => 0,
                    'related_modules' => [
                        'Accounts',
                    ],
                    'headerfield' => 0,
                ],
                'contact_id' => [
                    'name' => 'contact_id',
                    'uitype' => 10,
                    'column' => 'contact_id',
                    'table' => 'vtiger_project',
                    'label' => 'Contact Name',
                    'readonly' => 1,
                    'presence' => 2,
                    'typeofdata' => 'I~O',
                    'quickcreate' => 1,
                    'displaytype' => 1,
                    'masseditable' => 1,
                    'summaryfield' => 0,
                    'headerfield' => 0,
                    'related_modules' => [
                        'Contacts',
                    ],
                ],
                'progress' => [
                    'uitype' => 9,
                    'column' => 'progress',
                    'table' => 'vtiger_project',
                    'label' => 'Progress',
                    'typeofdata' => 'N~O',
                ],
                'targetbudget' => [
                    'uitype' => 71,
                    'column' => 'targetbudget',
                    'table' => 'vtiger_project',
                    'label' => 'Target Budget',
                    'typeofdata' => 'N~O',
                ],
                'projecttype' => [
                    'uitype' => 15,
                    'column' => 'projecttype',
                    'table' => 'vtiger_project',
                    'label' => 'Type',
                    'picklist_values' => [
                        'administrative',
                        'operative',
                        'other',
                    ],
                ],
                'projecturl' => [
                    'uitype' => 17,
                    'column' => 'projecturl',
                    'table' => 'vtiger_project',
                    'label' => 'Project Url',
                ],
                'assigned_user_id' => [
                    'uitype' => 53,
                    'column' => 'assigned_user_id',
                    'table' => 'vtiger_crmentity',
                    'label' => 'LBL_PROJECT_MANAGER',
                    'typeofdata' => 'V~M',
                    'quickcreate' => 1,
                    'summaryfield' => 0,
                ],
                'potentialid' => [
                    'uitype' => 10,
                    'column' => 'potentialid',
                    'table' => 'vtiger_project',
                    'label' => 'Potential Name',
                    'typeofdata' => 'I~O',
                    'related_modules' => [
                        'Potentials',
                    ],
                ],
            ],
            'LBL_DESCRIPTION_INFORMATION' => [
                'description' => [
                    'uitype' => 19,
                    'column' => 'description',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Description',
                ],
                'checklists' => [
                    'uitype' => Core_Checklist_Model::UI_TYPE,
                    'column' => 'checklists',
                    'table' => 'vtiger_project',
                    'label' => 'LBL_CHECKLIST',
                    'typeofdata' => 'V~O',
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'ajaxeditable' => 0,
                ],
            ],
            'LBL_SYSTEM_INFORMATION' => [
                'isconvertedfrompotential' => [
                    'uitype' => 56,
                    'column' => 'isconvertedfrompotential',
                    'table' => 'vtiger_project',
                    'label' => 'Is Converted From Opportunity',
                    'typeofdata' => 'C~O',
                    'displaytype'=> 1,
                ],
                'project_no' => [
                    'uitype' => 4,
                    'column' => 'project_no',
                    'table' => 'vtiger_project',
                    'generatedtype' => 2,
                    'label' => 'Project No',
                    'presence' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'summaryfield' => 0,
                    'ajaxeditable' => 0,
                ],
            ],
        ];
    }

    /**
     * @return array
     */
    public function getTables(): array
    {
        return [
            'vtiger_project',
            'vtiger_projectcf',
            'df_project_dependency',
            'df_project_chart_preference',
        ];
    }

    /**
     * @return void
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_project_chart_preference', 'id')->createTable('id')
            ->createColumn('projectid', 'int(19) NOT NULL')
            ->createColumn('userid', 'int(19) NOT NULL')
            ->createColumn('settings', 'text NOT NULL')
            ->createKey('UNIQUE KEY IF NOT EXISTS project_chart_user (projectid, userid)');

        $this->getTable('df_project_dependency', 'id')
            ->createTable('id', 'int(19) NOT NULL AUTO_INCREMENT PRIMARY KEY')
            ->createColumn('projectid', 'int(19) NOT NULL')
            ->createColumn('sourceid', 'int(19) NOT NULL')
            ->createColumn('targetid', 'int(19) NOT NULL')
            ->createKey('UNIQUE KEY IF NOT EXISTS project_dependency (projectid, sourceid, targetid)');

        $this->getTable('vtiger_project', null)
            ->createTable('projectid')
            ->renameColumn('accountid', 'account_id')
            ->renameColumn('contactid', 'contact_id')
            ->createColumn('projectname', 'varchar(255) default NULL')
            ->createColumn('project_no', 'varchar(100) default NULL')
            ->createColumn('startdate', 'date default NULL')
            ->createColumn('targetenddate', 'date default NULL')
            ->createColumn('actualenddate', 'date default NULL')
            ->createColumn('targetbudget', self::$COLUMN_DECIMAL)
            ->createColumn('projecturl', 'varchar(255) default NULL')
            ->createColumn('projectstatus', 'varchar(100) default NULL')
            ->createColumn('projectpriority', 'varchar(100) default NULL')
            ->createColumn('projecttype', 'varchar(100) default NULL')
            ->createColumn('progress', 'int DEFAULT NULL')
            ->createColumn('account_id', self::$COLUMN_INT)
            ->createColumn('contact_id', self::$COLUMN_INT)
            ->createColumn('potentialid', self::$COLUMN_INT)
            ->createColumn('checklists', 'MEDIUMTEXT DEFAULT NULL')
            ->createColumn('isconvertedfrompotential', 'INT(1) NOT NULL DEFAULT \'0\'')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`projectid`)')
        ;

        $this->getTable('vtiger_projectcf', null)
            ->createTable('projectid');
    }

    /**
     * @throws Exception
     */
    public function migrate(): void
    {
        $moduleName = $this->getModuleName();
        $fields = [
            'accountid' => 'account_id',
            'contactid' => 'contact_id',
        ];

        CustomView_Record_Model::updateColumnNames($moduleName, $fields);

        $table = $this->getTable('vtiger_project', 'projectid');

        if (columnExists('linktoaccountscontacts', 'vtiger_project')) {
            $adb = $this->getDB();
            $result = $adb->pquery('SELECT projectid, linktoaccountscontacts FROM vtiger_project WHERE linktoaccountscontacts > 0');

            while ($row = $adb->fetchByAssoc($result)) {
                $recordId = $row['linktoaccountscontacts'];
                $data = ['linktoaccountscontacts' => null];

                if ('Accounts' === getSalesEntityType($recordId)) {
                    $data['account_id'] = $recordId;
                } else {
                    $data['contact_id'] = $recordId;
                }

                $table->updateData($data, ['projectid' => $row['projectid']]);
            }

            $moduleModel = Vtiger_Module_Model::getInstance('Project');
            $fieldModel = Vtiger_Field_Model::getInstance('linktoaccountscontacts', $moduleModel);

            if($fieldModel) {
                $fieldModel->delete();
            }
        }
    }
}
