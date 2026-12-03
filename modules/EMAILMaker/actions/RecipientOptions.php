<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class EMAILMaker_RecipientOptions_Action extends Core_Controller_Action
{
    public function checkPermission(Vtiger_Request $request): bool
    {
        if (!EMAILMaker_EMAILMaker_Model::getInstance()->checkPermissions('EDIT')) {
            throw new Exception(vtranslate('LBL_PERMISSION', 'EMAILMaker'));
        }

        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $response = new Vtiger_Response();
        $response->setResult(EMAILMaker_TemplateRecipient_Model::getInstance()->getOptions((string)$request->get('source_module')));
        $response->emit();
    }
}
