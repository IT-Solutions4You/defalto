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
 * Sends the contact an invitation to the customer portal with a link to set the password (More menu of the contact
 * detail). The invitation itself is owned by the Api module (Api_PortalInvitation_Model).
 */
class Contacts_PortalInvitation_Action extends Core_Controller_Action
{
    /**
     * Requires editing the contact, like enabling its portal access.
     *
     * @param Vtiger_Request $request Request with record
     * @return array Permission checks
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView', 'record_parameter' => 'record'];

        return $permissions;
    }

    /**
     * Turns on portal access when it is off, sends the invitation and answers with the confirmation for the user.
     *
     * @param Vtiger_Request $request Request with record
     * @return void
     * @throws Exception When the customer portal API is not active, portal access cannot be turned on or the
     *                   invitation cannot be sent
     */
    public function process(Vtiger_Request $request)
    {
        if (!vtlib_isModuleActive('Api')) {
            throw new Exception(vtranslate('LBL_PORTAL_INVITATION_NO_API', 'Contacts'));
        }

        $recordId = (int)$request->get('record');
        $invitation = Api_PortalInvitation_Model::getInstance();
        /** @var Contacts_Record_Model $recordModel */
        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, 'Contacts');
        $isPortalEnabled = false;

        if (!$recordModel->isPortalEnabled()) {
            // Checked first, so the contact is not changed when no invitation can be sent.
            $invitation->checkPortalAddress();
            $recordModel->enablePortal();
            $isPortalEnabled = true;
        }

        $email = $invitation->send($recordId, $this->getLanguage($request));
        $message = vtranslate($isPortalEnabled ? 'LBL_PORTAL_INVITATION_ENABLED_SENT' : 'LBL_PORTAL_INVITATION_SENT', 'Contacts', $email);
        $response = new Vtiger_Response();
        $response->setResult(['message' => $message, 'portal_enabled' => $isPortalEnabled]);
        $response->emit();
    }

    /**
     * Returns the language of the e-mail chosen in the window: an installed CRM language, otherwise empty (the
     * language of the current user).
     *
     * @param Vtiger_Request $request Request with language
     * @return string CRM language code or an empty string
     */
    protected function getLanguage(Vtiger_Request $request): string
    {
        $language = (string)$request->get('language');

        return array_key_exists($language, Vtiger_Language_Handler::getAllLanguages()) ? $language : '';
    }

    /**
     * Accepts only POST requests with a valid CSRF token.
     *
     * @param Vtiger_Request $request Request
     * @return bool
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
