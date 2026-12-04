<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_AssigneeGroup_Action extends Core_Controller_Action
{
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    public function checkPermission(Vtiger_Request $request): bool
    {
        (new Core_AssigneeGroup_Model())->checkContext(
            $request->getModule(), (string)$request->get('field'), (int)$request->get('record')
        );

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $result = (new Core_AssigneeGroup_Model())->createGroup(
            $request->getModule(), $request->getRaw('groupname'),
            $request->get('description'), $request->get('members')
        );
        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }
}
