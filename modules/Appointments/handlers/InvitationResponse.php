<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
class Appointments_InvitationResponse_Handler
{
    public function processResponse(array $data): void
    {
        $request = new Vtiger_Request($_REQUEST, $_REQUEST);
        $recordId = (int)($data['record'] ?? 0);
        $userId = (int)($data['user'] ?? 0);
        $token = (string)$request->get('token');
        $answer = (string)$request->get('answer');
        $model = Appointments_InvitedUsers_Model::isActiveAppointment($recordId)
            ? Appointments_InvitedUsers_Model::getInstance($recordId) : null;
        $valid = $model && $model->isValidResponseToken($userId, $token);
        $isOrganizer = $valid && $model->isOrganizer($userId);
        $isPost = 'POST' === ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $isSaved = false;
        $isProposal = 'Proposal' === $answer;
        $proposalValue = $request->getRaw('proposal');
        $proposal = is_string($proposalValue) ? trim($proposalValue) : '';
        $proposalInvalid = $isPost && $isProposal && !Appointments_InvitedUsers_Model::isTimeProposalValid($proposal);

        if ($valid) {
            // This public request is limited to this invitee's token-authorized response.
            // CRMEntity uses current_user as the actual comment author.
            $GLOBALS['current_user'] = Users_Record_Model::getInstanceById($userId, 'Users')->getEntity();
            $GLOBALS['current_language'] = (string)($GLOBALS['current_user']->column_fields['language'] ?: 'en_us');
        }

        if ($valid && !$isOrganizer && $isPost && !$proposalInvalid) {
            if ($isProposal) {
                $model->saveTimeProposal($userId, $proposal);
                $isSaved = true;
            } elseif ($model->isResponseStatus($answer)) {
                $model->saveStatus($userId, $answer);
                $isSaved = true;
            }
        }

        $language = $valid ? (string)Users_Record_Model::getInstanceById($userId, 'Users')->get('language') : 'en_us';
        $labels = [];

        foreach (['title' => 'LBL_INVITATION', 'confirm' => 'LBL_INVITATION_CONFIRM', 'thanks' => 'LBL_INVITATION_THANKS',
            'invalid' => 'LBL_INVITATION_INVALID', 'proposal' => 'LBL_INVITATION_PROPOSE', 'proposalInvalid' => 'LBL_INVITATION_PROPOSAL_INVALID',
            'organizer' => 'LBL_INVITATION_YOU_ARE_ORGANIZER', 'Accepted' => 'LBL_YES', 'Declined' => 'LBL_NO',
            'Tentative' => 'LBL_INVITATION_TENTATIVE'] as $name => $key) {
            $labels[$name] = Vtiger_Language_Handler::getTranslatedString($key, in_array($name, ['Accepted', 'Declined'], true) ? 'Core' : 'Appointments', $language ?: 'en_us');
        }

        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        header('Content-Type: text/html; charset=UTF-8');
        $viewer = new Vtiger_Viewer();
        $viewer->assign('LABELS', $labels);
        $viewer->assign('IS_VALID', $valid && ($isProposal || $model->isResponseStatus($answer)));
        $viewer->assign('IS_ORGANIZER', $isOrganizer);
        $viewer->assign('IS_SAVED', $isSaved);
        $viewer->assign('IS_PROPOSAL', $isProposal);
        $viewer->assign('PROPOSAL_INVALID', $proposalInvalid);
        $viewer->assign('PROPOSAL', $proposal);
        $viewer->assign('ANSWER', $answer);
        $viewer->assign('TOKEN', $token);
        $viewer->assign('URL_ID', (string)$request->get('id'));
        $viewer->view('InvitationResponse.tpl', 'Appointments');
    }
}
