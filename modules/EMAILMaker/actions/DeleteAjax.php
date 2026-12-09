<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class EMAILMaker_DeleteAjax_Action extends Vtiger_Save_Action
{
    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        return true;
    }

    public function process(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $cvId = '';

        EMAILMaker_Debugger_Model::GetInstance()->Init();

        $EMAILMakerModel = EMAILMaker_EMAILMaker_Model::getInstance();

        if ($EMAILMakerModel->checkPermissions("DELETE") == false) {
            throw new Exception(vtranslate("LBL_PERMISSION", "EMAILMaker"));
        }
        $adb = PearDatabase::getInstance();

        if ($request->has('record') && !$request->isEmpty('record')) {
            $templateid = $request->get('record');
            $checkRes = $adb->pquery("select module from vtiger_emakertemplates where templateid=?", [$templateid]);
            $checkRow = $adb->fetchByAssoc($checkRes);

            $EMAILMakerModel->checkTemplatePermissions($checkRow["module"], $templateid);
            $adb->pquery("UPDATE vtiger_emakertemplates SET deleted = ? where templateid=?", ['1', $templateid]);
            EMAILMaker_PDFTemplate_Model::deleteLinks([(int)$templateid]);
            Core_TemplateRecipient_Model::getInstance()->deleteByTemplate('EMAILMaker', [(int)$templateid]);
        } else {
            $idlist = $request->get('idlist');
            $id_array = explode(';', $idlist);
            $checkRes = $adb->pquery("select templateid, module from vtiger_emakertemplates where templateid IN (" . generateQuestionMarks($id_array) . ")", $id_array);
            $checkArr = [];
            while ($checkRow = $adb->fetchByAssoc($checkRes)) {
                $checkArr[$checkRow["templateid"]] = $checkRow["module"];
            }
            for ($i = 0; $i < count($id_array) - 1; $i++) {
                $EMAILMakerModel->checkTemplatePermissions($checkArr[$id_array[$i]], $id_array[$i]);
                $sql = "UPDATE vtiger_emakertemplates SET deleted = ? where templateid=?";
                $adb->pquery($sql, ['1', $id_array[$i]]);
                EMAILMaker_PDFTemplate_Model::deleteLinks([(int)$id_array[$i]]);
                Core_TemplateRecipient_Model::getInstance()->deleteByTemplate('EMAILMaker', [(int)$id_array[$i]]);
            }
        }
        $response = new Vtiger_Response();

        if ($request->get('action') == 'Delete') {
            $response->setResult("index.php?module=EMAILMaker&view=List");
        } else {
            $response->setResult(['viewname' => $cvId, 'module' => $moduleName]);
        }

        $response->emit();
    }
}