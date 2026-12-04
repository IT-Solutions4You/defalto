<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
class Project_Schedule_Action extends Core_Controller_Action
{
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    public function checkPermission(Vtiger_Request $request): bool
    {
        if (!Users_Privileges_Model::isPermitted('Project', 'DetailView')
            || !Users_Privileges_Model::isPermitted('ProjectTask', 'DetailView')) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        if ($request->get('operation') !== 'data') {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $result = (new Project_Schedule_Model())->getPageData(
            (string)$request->get('start'), (string)$request->get('end'), (int)$request->get('projectid'),
            (int)$request->get('viewname'), (int)$request->get('page')
        );
        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }
}
