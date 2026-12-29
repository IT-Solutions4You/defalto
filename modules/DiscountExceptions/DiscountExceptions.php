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
 * Discount exceptions assigned to organizations: percentages for single products and services (DiscountExceptions_Item_Model).
 */
class DiscountExceptions extends CRMEntity
{
    public string $moduleVersion = '1.0';
    public string $moduleName = 'DiscountExceptions';
    public string $moduleLabel = 'Discount Exceptions';
    public string $parentName = 'INVENTORY';
    public $table_name = 'df_discountexceptions';
    public $table_index = 'discountexceptionsid';
    public $customFieldTable = ['df_discountexceptionscf', 'discountexceptionsid'];
    public $tab_name = ['vtiger_crmentity', 'df_discountexceptions', 'df_discountexceptionscf'];
    public $tab_name_index = [
        'vtiger_crmentity' => 'crmid',
        'df_discountexceptions' => 'discountexceptionsid',
        'df_discountexceptionscf' => 'discountexceptionsid',
    ];
    public $list_fields = [
        'Exception No' => ['discountexceptions', 'discountexceptions_no'],
        'Exception Name' => ['discountexceptions', 'exceptionname'],
        'Assigned To' => ['crmentity', 'assigned_user_id'],
    ];
    public $list_fields_name = [
        'Exception No' => 'discountexceptions_no',
        'Exception Name' => 'exceptionname',
        'Assigned To' => 'assigned_user_id',
    ];
    public $list_link_field = 'exceptionname';
    public $def_basicsearch_col = 'exceptionname';
    public $def_detailview_recname = 'exceptionname';
    public $mandatory_fields = ['exceptionname', 'assigned_user_id'];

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
