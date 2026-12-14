<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_SaveCalendarTypeColor_Action extends Core_Controller_Action
{
    public function checkPermission(Vtiger_Request $request): bool
    {
        if (!Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return true;
    }

    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    public function process(Vtiger_Request $request)
    {
        /** @var Appointments_Module_Model $moduleModel */
        $moduleModel = Vtiger_Module_Model::getInstance('Appointments');
        $moduleModel->saveCalendarTypeColor((int)$request->get('valueId'), (string)$request->get('color'));

        $response = new Vtiger_Response();
        $response->setResult(true);
        $response->emit();
    }
}
