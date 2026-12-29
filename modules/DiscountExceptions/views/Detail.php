<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class DiscountExceptions_Detail_View extends Vtiger_Detail_View
{
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('showDefinition');
    }

    /**
     * Definition tab: the products and services of the exception with their discount, validity and minimum quantity.
     *
     * @param Vtiger_Request $request
     *
     * @return string
     * @throws Exception
     */
    public function showDefinition(Vtiger_Request $request): string
    {
        $recordId = (int)$request->get('record');

        if ('DiscountExceptions' !== getSalesEntityType($recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE', 'DiscountExceptions');
        $viewer->assign('RECORD_ID', $recordId);
        $viewer->assign('EXCEPTION_ITEMS', DiscountExceptions_Item_Model::getInstance()->getDisplayRows($recordId));
        $viewer->assign('ITEM_MODULES', DiscountExceptions_Item_Model::ITEM_MODULES);
        $viewer->assign('USER_DATE_FORMAT', Users_Record_Model::getCurrentUserModel()->get('date_format'));
        $viewer->assign('IS_DEFINITION_EDITABLE', Users_Privileges_Model::isPermitted('DiscountExceptions', 'EditView', $recordId));

        return $viewer->view('Definition.tpl', 'DiscountExceptions', true);
    }
}
