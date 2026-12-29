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
 * Discounts assigned to organizations: percentages by product and service category (Discounts_Definition_Model).
 */
class Discounts extends CRMEntity
{
    public string $moduleVersion = '1.0';
    public string $moduleName = 'Discounts';
    public string $moduleLabel = 'Discounts';
    public string $parentName = 'INVENTORY';
    public $table_name = 'df_discounts';
    public $table_index = 'discountsid';
    public $customFieldTable = ['df_discountscf', 'discountsid'];
    public $tab_name = ['vtiger_crmentity', 'df_discounts', 'df_discountscf'];
    public $tab_name_index = [
        'vtiger_crmentity' => 'crmid',
        'df_discounts' => 'discountsid',
        'df_discountscf' => 'discountsid',
    ];
    public $list_fields = [
        'Discount No' => ['discounts', 'discounts_no'],
        'Discount Name' => ['discounts', 'discountname'],
        'Assigned To' => ['crmentity', 'assigned_user_id'],
    ];
    public $list_fields_name = [
        'Discount No' => 'discounts_no',
        'Discount Name' => 'discountname',
        'Assigned To' => 'assigned_user_id',
    ];
    public $list_link_field = 'discountname';
    public $def_basicsearch_col = 'discountname';
    public $def_detailview_recname = 'discountname';
    public $mandatory_fields = ['discountname', 'assigned_user_id'];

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
