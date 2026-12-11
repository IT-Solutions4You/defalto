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

        $contactId = (int)$logins[0]['id'];
        $code = Api_PasswordReset_Model::getInstance()->createResetCode($contactId, $ip);
        $recipient = (string)$logins[0]['user_name'];
        $link = Api_PortalMail_Helper::getPasswordLink($code);
        // The code goes only to the address stored in the CRM, never to the address of the request. The e-mail is
        // sent after the response, so the response time does not reveal whether the account exists.
        $context->addAfterResponseTask(fn() => $this->sendResetEmail($context, $contactId, $recipient, $link));

        return [];
    }

    /**
     * Sends the e-mail with the link to set a new password in the language of the portal (template
     * Api_PortalMail_Helper::PASSWORD_RESET_TEMPLATE).
     *
     * @param Core_OperationContext_Model $context   Call context (language)
     * @param int                         $contactId Contact of the portal sign-in
     * @param string                      $email     Stored portal user name of the contact
     * @param string                      $link      Link to the portal page with the code
     * @return void
     */
    protected function sendResetEmail(Core_OperationContext_Model $context, int $contactId, string $email, string $link): void
    {
        Api_PortalMail_Helper::sendLinkEmail(
            Api_PortalMail_Helper::PASSWORD_RESET_TEMPLATE,
            $contactId,
            $email,
            $context->getLanguage(),
            $link,
            Api_Message_Helper::translate($context, 'LBL_PORTAL_MAIL_VALIDITY_MINUTES', Api_Config_Model::getInt('reset_code_minutes'))
        );
    }
}
