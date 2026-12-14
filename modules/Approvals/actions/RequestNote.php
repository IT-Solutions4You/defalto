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
 * Note of the requester for the approver (Approvals.js): before a document goes to approval the form asks
 * why the requester needs an exception; the note is kept in the session and stored with the next request.
 * - check: whether the saved document would need an approval now
 * - save: keeps the note for the record
 */
class Approvals_RequestNote_Action extends Core_Controller_Action
{
    /** Maximum length of a note */
    public const MAX_LENGTH = 2000;

    public function __construct()
    {
        parent::__construct();

        $this->exposeMethod('check');
        $this->exposeMethod('save');
    }

    /**
     * The user must be allowed to edit the document.
     *
     * @param Vtiger_Request $request
     *
     * @return bool
     * @throws Exception
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $recordId = (int)$request->get('record');
        $moduleName = $recordId ? (string)getSalesEntityType($recordId) : '';

        if (!in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true) || !Users_Privileges_Model::isPermitted($moduleName, 'EditView', $recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return true;
    }

    /**
     * Requires the CSRF token of a write request: the note is stored for the next request of the record.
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
     */
    public function process(Vtiger_Request $request)
    {
        $this->invokeExposedMethod((string)$request->getMode(), $request);
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     * @throws Exception
     */
    public function check(Vtiger_Request $request): void
    {
        $recordModel = Vtiger_Record_Model::getInstanceById((int)$request->get('record'));
        $response = new Vtiger_Response();
        $response->setResult([
            'required' => Approvals_Process_Model::getInstance()->isApprovalExpected($recordModel),
            'title' => vtranslate('LBL_NOTE_TITLE', 'Approvals'),
            'info' => vtranslate('LBL_NOTE_INFO', 'Approvals'),
            'placeholder' => vtranslate('LBL_NOTE_PLACEHOLDER', 'Approvals'),
            'send' => vtranslate('LBL_NOTE_SEND', 'Approvals'),
            'cancel' => vtranslate('LBL_CANCEL', 'Vtiger'),
        ]);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public function save(Vtiger_Request $request): void
    {
        $note = mb_substr(trim((string)$request->getRaw('note')), 0, self::MAX_LENGTH);
        Approvals_Process_Model::getInstance()->setRequestNote((int)$request->get('record'), $note);

        $response = new Vtiger_Response();
        $response->setResult(['success' => true]);
        $response->emit();
    }
}
