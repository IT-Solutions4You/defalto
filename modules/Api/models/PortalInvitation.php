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
 * Invitation of a contact to the customer portal: an e-mail with a one-time link where the customer sets the password
 * (the portal page of the password reset). Safer than sending a password; the link is valid for invitation_days.
 */
class Api_PortalInvitation_Model
{
    /**
     * Returns the invitation model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Sends the invitation to the portal e-mail of the contact; an earlier invitation or reset link stops working.
     *
     * @param int    $contactId Contact with active portal access
     * @param string $language  CRM language code of the e-mail; empty = the language of the current user
     * @return string Address the invitation was sent to
     * @throws Exception When the portal address is not configured, the contact has no active portal access, its
     *                   e-mail is shared by another portal contact or the e-mail cannot be sent
     */
    public function send(int $contactId, string $language = ''): string
    {
        $this->checkPortalAddress();
        $portalInfo = Contacts_PortalInfo_Model::getInstance();
        $login = $portalInfo->retrieveActiveLogin($contactId);

        if ($login === null || trim((string)$login['user_name']) === '') {
            throw new Exception(vtranslate('LBL_INVITATION_NO_ACCESS', 'Api'));
        }

        $email = trim((string)$login['user_name']);

        // The portal refuses sign-in for an e-mail of several contacts, so an invitation would not work.
        if (count($portalInfo->retrievePortalContactIds($email)) > 1) {
            throw new Exception(vtranslate('LBL_INVITATION_SHARED_EMAIL', 'Api', $email));
        }

        $days = max(1, Api_Config_Model::getInt('invitation_days'));
        $code = Api_PasswordReset_Model::getInstance()->createResetCode($contactId, (string)($_SERVER['REMOTE_ADDR'] ?? ''), $days * 24 * 60);
        $language = $language !== '' ? $language : Vtiger_Language_Handler::getLanguage();
        $isSent = Api_PortalMail_Helper::sendLinkEmail(
            Api_PortalMail_Helper::INVITATION_TEMPLATE,
            $contactId,
            $email,
            $language,
            Api_PortalMail_Helper::getPasswordLink($code),
            sprintf((string)Api_Response_Model::getTranslation('LBL_PORTAL_MAIL_VALIDITY_DAYS', $language), $days)
        );

        if (!$isSent) {
            throw new Exception(vtranslate('LBL_INVITATION_NOT_SENT', 'Api'));
        }

        return $email;
    }

    /**
     * Stops an invitation while the address of the customer portal is not configured, so callers can check it before
     * changing the contact.
     *
     * @return void
     * @throws Exception When $PORTAL_URL is empty
     */
    public function checkPortalAddress(): void
    {
        if ((string)vglobal('PORTAL_URL') === '') {
            throw new Exception(vtranslate('LBL_INVITATION_NO_PORTAL_URL', 'Api'));
        }
    }
}
