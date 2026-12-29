<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Discounts_Detail_View extends Vtiger_Detail_View
{
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('showDefinition');
    }

    /**
     * Definition tab: the percentages of the product and service categories and of the other items.
     *
     * @param Vtiger_Request $request
     *
     * @return string
     * @throws Exception
     */
    public function showDefinition(Vtiger_Request $request): string
    {
        $recordId = (int)$request->get('record');

        if ('Discounts' !== getSalesEntityType($recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE', 'Discounts');
        $viewer->assign('RECORD_ID', $recordId);
        $viewer->assign('DEFINITION_SECTIONS', Discounts_Definition_Model::getInstance()->getSections($recordId));
        $viewer->assign('IS_DEFINITION_EDITABLE', Users_Privileges_Model::isPermitted('Discounts', 'EditView', $recordId));

        return $viewer->view('Definition.tpl', 'Discounts', true);
    }
}
