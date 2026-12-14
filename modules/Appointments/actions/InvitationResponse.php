<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
class Appointments_InvitationResponse_Action extends Core_Controller_Action
{
    public function checkPermission(Vtiger_Request $request): bool
    {
        $recordId = (int)$request->get('record');

        if (!Appointments_InvitedUsers_Model::isActiveAppointment($recordId)
            || !Users_Privileges_Model::isPermitted('Appointments', 'DetailView', $recordId)
            || !Appointments_InvitedUsers_Model::getInstance($recordId)->canRespond((int)Users_Record_Model::getCurrentUserModel()->getId())) {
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
        $model = Appointments_InvitedUsers_Model::getInstance((int)$request->get('record'));
        $userId = (int)Users_Record_Model::getCurrentUserModel()->getId();
        $answer = (string)$request->get('answer');

        if ('Proposal' === $answer) {
            $proposal = $request->getRaw('proposal');

            if (!is_string($proposal)) {
                throw new Exception(vtranslate('LBL_INVITATION_PROPOSAL_INVALID', 'Appointments'));
            }

            $model->saveTimeProposal($userId, $proposal);
        } else {
            $model->saveStatus($userId, $answer);
        }

        $viewer = new Vtiger_Viewer();
        $viewer->assign('INVITATION_DATA', $model->getInvitationData($userId));
        $response = new Vtiger_Response();
        $response->setResult(['html' => $viewer->view('InvitationStatus.tpl', 'Appointments', true),
            'message' => vtranslate('LBL_INVITATION_THANKS', 'Appointments')]);
        $response->emit();
    }
}
