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
 * Decision buttons in the detail view of an approved record: approve, reject (with a comment), withdraw the request.
 * Returns to the record afterwards.
 */
class Approvals_Decide_Action extends Core_Controller_Action
{
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('approve');
        $this->exposeMethod('reject');
        $this->exposeMethod('withdraw');
    }

    /**
     * The user must see the record; who may decide or withdraw is checked by the approval process.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $recordId = (int)$request->get('sourceRecord');
        $moduleName = $recordId && isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';

        if (!$moduleName || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView', $recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return true;
    }

    /**
     * Requires the CSRF token of a write request.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function process(Vtiger_Request $request)
    {
        $mode = $request->getMode();

        if (!$this->isMethodExposed($mode)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $this->invokeExposedMethod($mode, $request);

        $recordId = (int)$request->get('sourceRecord');
        header('Location: ' . Vtiger_Record_Model::getInstanceById($recordId)->getDetailViewUrl());
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function approve(Vtiger_Request $request): void
    {
        Approvals_Process_Model::getInstance()->approve(
            (int)$request->get('sourceRecord'),
            (int)$request->get('approvalRequest'),
            (string)$request->get('comment')
        );
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function reject(Vtiger_Request $request): void
    {
        Approvals_Process_Model::getInstance()->reject(
            (int)$request->get('sourceRecord'),
            (int)$request->get('approvalRequest'),
            (string)$request->get('comment')
        );
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function withdraw(Vtiger_Request $request): void
    {
        Approvals_Process_Model::getInstance()->withdraw((int)$request->get('sourceRecord'), (int)$request->get('approvalRequest'));
    }
}
