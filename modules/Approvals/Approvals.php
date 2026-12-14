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
 * Approval requests: one record per request to approve a quote, order, invoice or purchase order.
 * Requests are created and decided by Approvals_Process_Model, never edited by hand.
 */
class Approvals extends CRMEntity
{
    public string $moduleVersion = '1.1';
    public string $moduleName = 'Approvals';
    public string $moduleLabel = 'Approvals';
    public string $parentName = 'SALES';
    public $table_name = 'df_approvals';
    public $table_index = 'approvalid';
    public $customFieldTable = ['df_approvalscf', 'approvalid'];
    public $tab_name = ['vtiger_crmentity', 'df_approvals', 'df_approvalscf'];
    public $tab_name_index = [
        'vtiger_crmentity' => 'crmid',
        'df_approvals' => 'approvalid',
        'df_approvalscf' => 'approvalid',
    ];
    public $list_fields = [
        'Approval No' => ['approvals', 'approval_no'],
        'Subject' => ['approvals', 'subject'],
        'Approval Status' => ['approvals', 'approval_status'],
        'Requested By' => ['crmentity', 'assigned_user_id'],
    ];
    public $list_fields_name = [
        'Approval No' => 'approval_no',
        'Subject' => 'subject',
        'Approval Status' => 'approval_status',
        'Requested By' => 'assigned_user_id',
    ];
    public $list_link_field = 'subject';
    public $def_basicsearch_col = 'subject';
    public $def_detailview_recname = 'subject';
    public $mandatory_fields = ['subject', 'assigned_user_id'];

    /**
     * Delegates vtlib lifecycle events (enable, disable, update, uninstall) to the install model.
     *
     * @param string $moduleName Module name
     * @param string $eventType  vtlib event type, e.g. module.enabled
     *
     * @return void
     * @throws Exception
     */
    public function vtlib_handler($moduleName, $eventType): void
    {
        Core_Install_Model::getInstance((string)$eventType, (string)$moduleName)->install();
    }
}
