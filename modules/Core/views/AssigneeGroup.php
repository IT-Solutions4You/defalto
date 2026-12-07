<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_AssigneeGroup_View extends Vtiger_BasicAjax_View
{
    public function checkPermission(Vtiger_Request $request): bool
    {
        (new Core_AssigneeGroup_Model())->checkContext(
            $request->getModule(), (string)$request->get('field'), (int)$request->get('record')
        );

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $viewer->assign('GROUP_MEMBERS', (new Core_AssigneeGroup_Model())->getMembers($request->getModule()));
        $viewer->assign('GROUP_CURRENT_USER', 'Users:' . Users_Record_Model::getCurrentUserModel()->getId());
        $viewer->assign('GROUP_IS_ADMIN', Users_Record_Model::getCurrentUserModel()->isAdminUser());
        $viewer->view('AssigneeGroup.tpl', 'Core');
    }
}
