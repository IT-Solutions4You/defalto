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
 * Changes the portal password of the signed-in contact and revokes its other tokens.
 */
class Api_PasswordChangeOperation_Model extends Api_PortalOperation_Model
{
    protected const MIN_PASSWORD_LENGTH = 8;

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.password.change';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Changes the portal password of the signed-in contact. Other sessions of the contact are signed out.';
    }

    /**
     * The operation stores a new password.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: current and new password.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['currentPassword', 'newPassword'],
            'properties' => [
                'currentPassword' => ['type' => 'string', 'maxLength' => 255],
                'newPassword' => ['type' => 'string', 'maxLength' => 255, 'description' => 'At least ' . self::MIN_PASSWORD_LENGTH . ' characters'],
            ],
        ];
    }

    /**
     * Verifies the current password, stores the new one and revokes the other tokens of the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Empty result
     * @throws Exception VALIDATION_FAILED with details.fields.currentPassword or newPassword, RATE_LIMITED
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $contactId = $this->getPolicy($context)->getContactId();
        $portalInfoModel = Contacts_PortalInfo_Model::getInstance();
        $login = $portalInfoModel->retrieveActiveLogin($contactId);
        $attemptModel = Api_LoginAttempt_Model::getInstance();
        $attemptModel->checkAccountAllowed($contactId);

        $fieldErrors = [];

        if ($login === null || !$portalInfoModel->isPasswordValid($login, $params['currentPassword'])) {
            $attemptModel->saveFailedAccountAttempt($contactId, (string)$context->getClientInfo('ip'));
            $fieldErrors['currentPassword'] = Api_Message_Helper::translate($context, 'LBL_CURRENT_PASSWORD_WRONG');
        }

        if (mb_strlen($params['newPassword']) < self::MIN_PASSWORD_LENGTH) {
            $fieldErrors['newPassword'] = Api_Message_Helper::translate($context, 'LBL_PASSWORD_TOO_SHORT', self::MIN_PASSWORD_LENGTH);
        }

        Api_Message_Helper::checkFieldErrors($context, $fieldErrors);

        $portalInfoModel->savePassword($contactId, $params['newPassword']);
        Api_Token_Model::getInstance()->revokeContactTokens($contactId, (string)$context->getClientInfo('token'));

        return [];
    }
}
