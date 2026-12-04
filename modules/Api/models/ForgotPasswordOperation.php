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
 * Sends a portal contact an e-mail with a one-time link for setting a new password.
 *
 * The answer is always the same, whether the e-mail belongs to a portal contact or not, so the operation does not
 * reveal who has a portal account. The link points to the portal address configured in the CRM ($PORTAL_URL,
 * shown in Settings → Customer Portal), never to an address from the request, so nobody can have a valid code sent
 * to a page of their own.
 */
class Api_ForgotPasswordOperation_Model extends Core_Operation_Model
{
    /** Prefix of the rate limit key of reset requests in df_api_login_attempts. */
    protected const ATTEMPT_PREFIX = '#reset:';

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'auth.forgotPassword';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Sends a link for setting a new password to the e-mail of a portal contact. The answer is always empty, also for unknown e-mails.';
    }

    /**
     * The operation is used by the portal.
     *
     * @return array [CHANNEL_PORTAL]
     */
    public function getChannels(): array
    {
        return [self::CHANNEL_PORTAL];
    }

    /**
     * The operation runs without a token.
     *
     * @return bool False
     */
    public function requiresAuthentication(): bool
    {
        return false;
    }

    /**
     * The operation creates a reset code and sends an e-mail.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: e-mail of the contact.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['email'],
            'properties' => [
                'email' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Portal user name (e-mail of the contact)'],
            ],
        ];
    }

    /**
     * Creates a reset code and e-mails the link when the e-mail belongs to exactly one active portal contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Empty result
     * @throws Exception RATE_LIMITED after too many requests
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $email = trim($params['email']);
        $ip = (string)$context->getClientInfo('ip');
        $attemptModel = Api_LoginAttempt_Model::getInstance();
        $attemptModel->checkAllowed(self::ATTEMPT_PREFIX . $email, $ip);
        $attemptModel->checkKeyAllowed(self::ATTEMPT_PREFIX . $email, 'reset_requests_per_email');
        $attemptModel->saveFailedAttempt(self::ATTEMPT_PREFIX . $email, $ip);
        $portalUrl = (string)vglobal('PORTAL_URL');

        if ($portalUrl === '') {
            Core_Logger_Helper::getLogger('api')->warning('Password reset e-mail not sent: $PORTAL_URL is not configured');

            return [];
        }

        $logins = vtlib_isModuleActive('Contacts') ? Contacts_PortalInfo_Model::getInstance()->retrieveActiveLogins($email) : [];

        // Shared e-mails are refused like at sign-in; the answer stays the same.
        if (count($logins) !== 1) {
            return [];
        }

        $code = Api_PasswordReset_Model::getInstance()->createResetCode((int)$logins[0]['id'], $ip);
        $recipient = (string)$logins[0]['user_name'];
        $link = rtrim($portalUrl, '/') . '/index.php?module=Core&view=ResetPassword&code=' . $code;
        // The code goes only to the address stored in the CRM, never to the address of the request. The e-mail is
        // sent after the response, so the response time does not reveal whether the account exists.
        $context->addAfterResponseTask(fn() => $this->sendResetEmail($context, $recipient, $link));

        return [];
    }

    /**
     * Sends the e-mail with the reset link in the language of the call. A failed delivery is only logged,
     * so the answer does not reveal that the e-mail exists.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param string                      $email   Recipient
     * @param string                      $link    Reset link
     * @return void
     */
    protected function sendResetEmail(Core_OperationContext_Model $context, string $email, string $link): void
    {
        global $HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME;

        $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        $mailer = ITS4YouEmails_Mailer_Model::getCleanInstance();
        $mailer->retrieveSMTPVtiger();

        // Keep the sender of the outgoing server settings (the relay and SPF accept it); the support address is
        // the sender only when the server settings have none, otherwise it receives the replies.
        if ($mailer->From === '' || $mailer->From === 'root@localhost') {
            $mailer->setFrom($HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME);
        } else {
            $mailer->FromName = (string)$HELPDESK_SUPPORT_NAME;
            $mailer->addReplyTo($HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME);
        }

        $mailer->addAddress($email);
        $mailer->Subject = Api_Message_Helper::translate($context, 'LBL_RESET_EMAIL_SUBJECT');
        $mailer->Body = '<p>' . htmlspecialchars(Api_Message_Helper::translate($context, 'LBL_RESET_EMAIL_INTRO'), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><a href="' . $safeLink . '">' . htmlspecialchars(Api_Message_Helper::translate($context, 'LBL_RESET_EMAIL_LINK'), ENT_QUOTES, 'UTF-8') . '</a></p>'
            . '<p>' . htmlspecialchars(Api_Message_Helper::translate($context, 'LBL_RESET_EMAIL_VALIDITY', Api_Config_Model::getInt('reset_code_minutes')), ENT_QUOTES, 'UTF-8') . '</p>';
        $mailer->isHTML();

        if (!$mailer->send()) {
            Core_Logger_Helper::getLogger('api')->error('Password reset e-mail not sent: ' . $mailer->ErrorInfo);
        }
    }
}
