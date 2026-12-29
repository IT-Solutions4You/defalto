<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Installs the Approvals module: request records, approval rules, the process handler, detail buttons and the settings page.
 */
class Approvals_Install_Model extends Core_Install_Model
{
    /** Modules whose records can be approved */
    public const SUPPORTED_MODULES = ['Quotes', 'SalesOrder', 'Invoice', 'PurchaseOrder'];

    public array $registerRelatedLists = [
        ['Quotes', 'Approvals', 'Approvals', '', 'get_dependents_list', 'related_to'],
        ['SalesOrder', 'Approvals', 'Approvals', '', 'get_dependents_list', 'related_to'],
        ['Invoice', 'Approvals', 'Approvals', '', 'get_dependents_list', 'related_to'],
        ['PurchaseOrder', 'Approvals', 'Approvals', '', 'get_dependents_list', 'related_to'],
    ];

    public array $registerEventHandler = [
        [
            ['vtiger.entity.beforesave', 'vtiger.entity.aftersave', 'vtiger.entity.afterdelete'],
            'modules/Approvals/handlers/Process.php',
            'Approvals_Process_Handler',
            '',
            ['Quotes', 'SalesOrder', 'Invoice', 'PurchaseOrder', 'InventoryItem', 'Approvals'],
        ],
    ];

    public array $registerCustomLinks = [
        ['Quotes', 'DETAILVIEWBASIC', 'LBL_APPROVAL', 'template:ApprovalButton.tpl:Approvals'],
        ['SalesOrder', 'DETAILVIEWBASIC', 'LBL_APPROVAL', 'template:ApprovalButton.tpl:Approvals'],
        ['Invoice', 'DETAILVIEWBASIC', 'LBL_APPROVAL', 'template:ApprovalButton.tpl:Approvals'],
        ['PurchaseOrder', 'DETAILVIEWBASIC', 'LBL_APPROVAL', 'template:ApprovalButton.tpl:Approvals'],
        ['Approvals', 'HEADERSCRIPT', 'Approvals_Approvals_Js', 'layouts/$LAYOUT$/modules/Approvals/resources/Approvals.js'],
    ];

    public array $registerSettingsLinks = [
        ['LBL_APPROVALS', 'index.php?module=Approvals&parent=Settings&view=Index', 'LBL_AUTOMATION', 'LBL_APPROVALS_DESCRIPTION'],
    ];

    public array $blocksHeaderFields = ['approval_status', 'related_to', 'requested_by', 'assigned_user_id', 'decided_by'];
    public array $blocksSummaryFields = ['approval_no', 'related_to', 'approval_status', 'requested_by', 'assigned_user_id', 'approval_reason', 'requester_note', 'decided_by', 'decided_time', 'decision_comment'];
    public array $blocksListFields = ['approval_no', 'subject', 'related_to', 'approval_status', 'requested_by', 'assigned_user_id', 'decided_by', 'decided_time'];
    public array $relatedListFields = [['approval_no', 'approval_status', 'requested_by', 'decided_by', 'decided_time', 'decision_comment'], 'approval_no', 'DESC'];
    public array $popupFields = ['approval_no', 'subject', 'approval_status'];

    protected string $moduleNumbering = 'APR';

    /**
     * Registers numbering, history, related lists, the handler, detail buttons and the settings link.
     *
     * @return void
     * @throws Exception
     */
    public function addCustomLinks(): void
    {
        $this->updateToStandardModule();
        $this->updateNumbering();
        $this->updateHistory();
        $this->updateComments();
        $this->updateRelatedList();
        $this->updateEventHandler();
        $this->updateCustomLinks();
        $this->updateSettingsLinks();
    }

    /**
     * Removes what addCustomLinks() registered, before an update, a disable or an uninstall. A disabled or uninstalled
     * module also removes the restrictions it wrote, so no document stays locked without the approval buttons.
     *
     * @return void
     * @throws Exception
     */
    public function deleteCustomLinks(): void
    {
        if (in_array($this->eventType, ['module.disabled', 'module.preuninstall'], true)) {
            foreach (self::SUPPORTED_MODULES as $moduleName) {
                Core_RecordActionPermission_Model::getInstance()->deleteModuleSourceRules($moduleName, Approvals_Process_Model::SOURCE);
            }
        }

        $this->updateSettingsLinks(false);
        $this->updateCustomLinks(false);
        $this->updateEventHandler(false);
        $this->updateRelatedList(false);
        $this->updateComments(false);
        $this->updateHistory(false);
    }

    /**
     * Returns the block and field definitions; fields are not editable in the UI (see Approvals_Edit_View and the save actions)
     * because requests are written by the approval process only.
     *
     * @return array [BLOCK_LABEL => [fieldname => field parameters]]
     */
    public function getBlocks(): array
    {
        return [
            'LBL_APPROVAL_INFORMATION' => [
                'subject' => [
                    'uitype' => 2,
                    'column' => 'subject',
                    'table' => 'df_approvals',
                    'label' => 'Subject',
                    'typeofdata' => 'V~M',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'entity_identifier' => 1,
                    'filter' => 1,
                    'filter_sequence' => 2,
                ],
                'related_to' => [
                    'uitype' => 10,
                    'column' => 'related_to',
                    'table' => 'df_approvals',
                    'label' => 'Related To',
                    'typeofdata' => 'V~O',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'related_modules' => Approvals_Install_Model::SUPPORTED_MODULES,
                    'filter' => 1,
                    'filter_sequence' => 3,
                ],
                'approval_status' => [
                    'uitype' => 16,
                    'column' => 'approval_status',
                    'table' => 'df_approvals',
                    'label' => 'Approval Status',
                    'typeofdata' => 'V~O',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'picklist_values' => [
                        ['Pending', '#F5C46B'],
                        ['Approved', '#5CE573'],
                        ['Auto Approved', '#A8E6B4'],
                        ['Rejected', '#F08B8B'],
                        ['Cancelled', '#C7CED6'],
                        ['Invalid', '#9DB0C4'],
                    ],
                    'filter' => 1,
                    'filter_sequence' => 4,
                ],
                'requested_by' => [
                    'uitype' => 52,
                    'column' => 'requested_by',
                    'table' => 'df_approvals',
                    'label' => 'Requested By',
                    'typeofdata' => 'V~O',
                    'columntype' => 'INT(19)',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'assigned_user_id' => [
                    'uitype' => 53,
                    'column' => 'assigned_user_id',
                    'table' => 'vtiger_crmentity',
                    'label' => 'Approver',
                    'typeofdata' => 'V~M',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 5,
                ],
                'approvers' => [
                    'uitype' => 1,
                    'column' => 'approvers',
                    'table' => 'df_approvals',
                    'label' => 'Approvers',
                    'typeofdata' => 'V~O',
                    'columntype' => 'VARCHAR(255)',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'approval_reason' => [
                    'uitype' => 19,
                    'column' => 'approval_reason',
                    'table' => 'df_approvals',
                    'label' => 'Approval Reason',
                    'typeofdata' => 'V~O',
                    'columntype' => 'TEXT',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'requester_note' => [
                    'uitype' => 19,
                    'column' => 'requester_note',
                    'table' => 'df_approvals',
                    'label' => 'Requester Note',
                    'typeofdata' => 'V~O',
                    'columntype' => 'TEXT',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
            ],
            'LBL_DECISION_INFORMATION' => [
                'decided_by' => [
                    'uitype' => 52,
                    'column' => 'decided_by',
                    'table' => 'df_approvals',
                    'label' => 'Decided By',
                    'typeofdata' => 'V~O',
                    'columntype' => 'INT(19)',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 6,
                ],
                'decided_time' => [
                    'uitype' => 70,
                    'column' => 'decided_time',
                    'table' => 'df_approvals',
                    'label' => 'Decided On',
                    'typeofdata' => 'DT~O',
                    'columntype' => 'DATETIME',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'decision_comment' => [
                    'uitype' => 19,
                    'column' => 'decision_comment',
                    'table' => 'df_approvals',
                    'label' => 'Decision Comment',
                    'typeofdata' => 'V~O',
                    'columntype' => 'TEXT',
                    'displaytype' => 1,
                    'ajaxeditable' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
            ],
            'LBL_SYSTEM_INFORMATION' => [
                'approval_no' => [
                    'uitype' => 4,
                    'column' => 'approval_no',
                    'table' => 'df_approvals',
                    'label' => 'Approval No',
                    'typeofdata' => 'V~O',
                    'presence' => 0,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                    'ajaxeditable' => 0,
                    'filter' => 1,
                    'filter_sequence' => 1,
                ],
                'approval_details' => [
                    'uitype' => 19,
                    'column' => 'approval_details',
                    'table' => 'df_approvals',
                    'label' => 'Approval Details',
                    'typeofdata' => 'V~O',
                    'columntype' => 'MEDIUMTEXT',
                    'displaytype' => 3,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'fingerprint' => [
                    'uitype' => 1,
                    'column' => 'fingerprint',
                    'table' => 'df_approvals',
                    'label' => 'Fingerprint',
                    'typeofdata' => 'V~O',
                    'columntype' => 'VARCHAR(64)',
                    'displaytype' => 3,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
                'approver_role' => [
                    'uitype' => 1,
                    'column' => 'approver_role',
                    'table' => 'df_approvals',
                    'label' => 'Approver Role',
                    'typeofdata' => 'V~O',
                    'columntype' => 'VARCHAR(255)',
                    'displaytype' => 3,
                    'quickcreate' => 3,
                    'masseditable' => 0,
                ],
            ],
        ];
    }

    /**
     * Lists every table this module owns; deleteModule() drops them.
     *
     * @return array
     */
    public function getTables(): array
    {
        return ['df_approvals', 'df_approvalscf', 'df_approval_rules', 'df_approval_role_limits'];
    }

    /**
     * Creates or updates the module tables; safe to run repeatedly.
     *
     * @return void
     * @throws Exception
     */
    public function installTables(): void
    {
        $this->getTable('df_approvals', null)
            ->createTable('approvalid')
            ->createColumn('approval_no', 'varchar(100) DEFAULT NULL')
            ->createColumn('subject', 'varchar(255) DEFAULT NULL')
            ->createColumn('related_to', self::$COLUMN_INT)
            ->createColumn('approval_status', 'varchar(100) DEFAULT NULL')
            ->createColumn('approvers', 'varchar(255) DEFAULT NULL')
            ->createColumn('requested_by', self::$COLUMN_INT)
            ->createColumn('approval_reason', 'text DEFAULT NULL')
            ->createColumn('requester_note', 'text DEFAULT NULL')
            ->createColumn('decided_by', self::$COLUMN_INT)
            ->createColumn('decided_time', 'datetime DEFAULT NULL')
            ->createColumn('decision_comment', 'text DEFAULT NULL')
            ->createColumn('approval_details', 'mediumtext DEFAULT NULL')
            ->createColumn('fingerprint', 'varchar(64) DEFAULT NULL')
            ->createColumn('approver_role', 'varchar(255) DEFAULT NULL')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`approvalid`)')
            ->createKey('INDEX IF NOT EXISTS `approvals_related_to_idx` (`related_to`)')
            ->createKey('CONSTRAINT `fk_crmid_df_approvals` FOREIGN KEY IF NOT EXISTS (`approvalid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_approvalscf', null)
            ->createTable('approvalid')
            ->createKey('PRIMARY KEY IF NOT EXISTS (`approvalid`)')
            ->createKey('CONSTRAINT `fk_crmid_df_approvalscf` FOREIGN KEY IF NOT EXISTS (`approvalid`) REFERENCES `vtiger_crmentity` (`crmid`) ON DELETE CASCADE');

        $this->getTable('df_approval_rules', 'id')
            ->createTable()
            ->createColumn('module', 'varchar(100) NOT NULL')
            ->createColumn('active', 'int(1) NOT NULL DEFAULT 0')
            ->createColumn('config', 'mediumtext DEFAULT NULL')
            ->createColumn('modified_by', self::$COLUMN_INT)
            ->createColumn('modified_time', 'datetime DEFAULT NULL')
            ->createKey('UNIQUE INDEX IF NOT EXISTS `approval_rules_module_idx` (`module`)');

        // Discount limits of the roles (Approvals_RoleLimit_Model); a role without a row inherits from its parent role
        $this->getTable('df_approval_role_limits', null)
            ->createTable('roleid', 'varchar(255) NOT NULL PRIMARY KEY')
            ->createColumn('own_mode', "varchar(20) NOT NULL DEFAULT 'matrix'")
            ->createColumn('own_plus', 'decimal(5,2) NOT NULL DEFAULT 0')
            ->createColumn('approve_mode', "varchar(20) NOT NULL DEFAULT 'no'")
            ->createColumn('approve_plus', 'decimal(5,2) NOT NULL DEFAULT 0');
    }

    /**
     * Requests are private: only the approvers (owner of the request) and users above them in the role hierarchy see
     * them. Core_Install_Model::installModule() sets the default (public) sharing on every install and update, so this
     * runs after it.
     *
     * @return void
     */
    public function postInstall(): void
    {
        parent::postInstall();

        $moduleInstance = Vtiger_Module::getInstance($this->getModuleName());

        if ($moduleInstance) {
            $moduleInstance->setDefaultSharing('Private');
            RecalculateSharingRules();
        }
    }

    /**
     * Migrates an existing installation; safe to run repeatedly. The system migration runs it on every update, so it
     * changes no request data and no filters an administrator may have adjusted. Schema changes belong to installTables().
     *
     * @return void
     */
    public function migrate(): void
    {
    }
}
