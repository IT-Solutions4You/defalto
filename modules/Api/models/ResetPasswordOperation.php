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
 * Sets a new portal password with the one-time code from the link of auth.forgotPassword. After success the code
 * and all other codes of the contact are deleted and all its sessions end.
 */
class Api_ResetPasswordOperation_Model extends Core_Operation_Model
{
    /** Rate limit key of wrong codes in df_api_login_attempts (counted per IP address). */
    protected const ATTEMPT_KEY = '#reset-code';
    /** Shortest new password. */
    protected const MIN_PASSWORD_LENGTH = 8;

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'auth.resetPassword';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Sets a new password of a portal contact with the one-time code from the password reset e-mail.';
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
     * The operation changes the password.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: code and new password.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['code', 'newPassword'],
            'properties' => [
                'code' => ['type' => 'string', 'maxLength' => 128, 'description' => 'Code from the reset link'],
                'newPassword' => ['type' => 'string', 'maxLength' => 255, 'description' => 'At least ' . self::MIN_PASSWORD_LENGTH . ' characters'],
            ],
        ];
    }

    /**
     * Checks the code and the new password and stores it.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Empty result
     * @throws Exception CODE_INVALID, VALIDATION_FAILED with details.fields.newPassword or RATE_LIMITED
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $ip = (string)$context->getClientInfo('ip');
        $attemptModel = Api_LoginAttempt_Model::getInstance();
        $attemptModel->checkAllowed(self::ATTEMPT_KEY, $ip);
        $resetModel = Api_PasswordReset_Model::getInstance();
        $code = (string)$params['code'];
        $contactId = preg_match('/^[A-Za-z0-9_-]{16,128}$/D', $code) ? $resetModel->getContactIdByCode($code) : null;
        $portalInfoModel = Contacts_PortalInfo_Model::getInstance();

        if ($contactId === null || !$portalInfoModel->isPortalAccessActive($contactId)) {
            $attemptModel->saveFailedAttempt(self::ATTEMPT_KEY, $ip);

            throw new Exception('LBL_ERROR_CODE_INVALID', Core_OperationError_Helper::CODE_INVALID);
        }

        if (mb_strlen($params['newPassword']) < self::MIN_PASSWORD_LENGTH) {
            Api_Message_Helper::checkFieldErrors($context, [
                'newPassword' => Api_Message_Helper::translate($context, 'LBL_PASSWORD_TOO_SHORT', self::MIN_PASSWORD_LENGTH),
            ]);
        }

        if (!$resetModel->consumeResetCode($code)) {
            throw new Exception('LBL_ERROR_CODE_INVALID', Core_OperationError_Helper::CODE_INVALID);
        }

        $portalInfoModel->savePassword($contactId, $params['newPassword']);
        $resetModel->deleteContactCodes($contactId);
        Api_Token_Model::getInstance()->revokeContactTokens($contactId);
        $attemptModel->deleteAccountAttempts($contactId);

        return [];
    }
}
