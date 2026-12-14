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
 * Overview of the approval rules: one rule per supported module.
 */
class Settings_Approvals_Index_View extends Settings_Vtiger_Index_View
{
    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $qualifiedModuleName = $request->getModule(false);
        $viewer = $this->getViewer($request);

        $viewer->assign('MODULE_MODEL', Settings_Approvals_Module_Model::getInstance());
        $viewer->assign('RULES', Approvals_Rule_Model::getAll());
        $viewer->assign('CHECK_TYPES', Approvals_Check_Model::TYPES);
        $viewer->assign('MODULE', $request->getModule());
        $viewer->assign('QUALIFIED_MODULE', $qualifiedModuleName);

        $viewer->view('Index.tpl', $qualifiedModuleName);
    }
}
