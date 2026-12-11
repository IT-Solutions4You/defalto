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
 * Signs in a customer portal contact with the portal user name and password and returns an access token.
 */
class Api_LoginOperation_Model extends Core_Operation_Model
{
    /** Hash verified when no single sign-in matches, so the response time does not reveal existing user names. */
    protected const DUMMY_PASSWORD_HASH = '$2y$10$DrKRvy1dMfubL5aqut3wouRZ2h4B/0snCrPzWVd9./enuNIFb/xHO';

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'auth.login';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Signs in a portal contact and returns a bearer token for the Authorization header of later calls.';
    }

    /**
     * Sign-in is available to portal contacts.
     *
     * @return array Channels
     */
    public function getChannels(): array
    {
        return [self::CHANNEL_PORTAL];
    }

    /**
     * Sign-in runs before the client has a token.
     *
     * @return bool False
     */
    public function requiresAuthentication(): bool
    {
        return false;
    }

    /**
     * Sign-in stores a token and may rehash the password.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Returns the input schema: user name, password and an optional client name.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['username', 'password'],
            'properties' => [
                'username' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Portal user name (e-mail of the contact)'],
                'password' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Portal password'],
                'client' => ['type' => 'string', 'maxLength' => 100, 'default' => 'Portal', 'description' => 'Name of the client application'],
            ],
        ];
    }

    /**
     * Returns the output schema: token, its expiry and the contact id.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'token' => ['type' => 'string', 'description' => 'Bearer token'],
                'expires_at' => ['type' => 'string', 'format' => 'date-time', 'description' => 'Expiry in UTC; every call extends it up to the maximum lifetime'],
                'contact' => ['type' => 'object', 'description' => 'Signed-in contact: id, firstname, lastname, email, account (organization name or empty)'],
            ],
        ];
    }

    /**
     * Verifies the credentials, rehashes an outdated password and creates a token.
     *
     * A user name shared by several active portal contacts is refused like a wrong password and logged.
     *
     * @param Core_OperationContext_Model $context Call context with the client IP address
     * @param array                       $params  Validated parameters
     * @return array Token data
     * @throws Exception RATE_LIMITED, AUTH_FAILED or PORTAL_NOT_CONFIGURED
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $ip = (string)$context->getClientInfo('ip');
        $userName = trim($params['username']);
        $attemptModel = Api_LoginAttempt_Model::getInstance();
        $attemptModel->checkAllowed($userName, $ip);

        if (!vtlib_isModuleActive('Contacts')) {
            throw new Exception('Portal access is disabled', Core_OperationError_Helper::AUTH_FAILED);
        }

        $portalInfoModel = Contacts_PortalInfo_Model::getInstance();
        $logins = $portalInfoModel->retrieveActiveLogins($userName);

        if (count($logins) > 1) {
            Core_Logger_Helper::getLogger('api')->warning('Portal sign-in refused: the user name is shared by ' . count($logins) . ' active portal contacts');
        }

        if (count($logins) !== 1) {
            password_verify($params['password'], self::DUMMY_PASSWORD_HASH);
            $attemptModel->saveFailedAttempt($userName, $ip);

            throw new Exception('LBL_ERROR_AUTH_FAILED', Core_OperationError_Helper::AUTH_FAILED);
        }

        $contactId = (int)$logins[0]['id'];
        $attemptModel->checkAccountAllowed($contactId);

        if (!$portalInfoModel->isPasswordValid($logins[0], $params['password'])) {
            $attemptModel->saveFailedAttempt($userName, $ip);
            $attemptModel->saveFailedAccountAttempt($contactId, $ip);

            throw new Exception('LBL_ERROR_AUTH_FAILED', Core_OperationError_Helper::AUTH_FAILED);
        }

        // The portal must be usable before a token is issued.
        Api_PortalUser_Model::getUser();

        if ($portalInfoModel->isRehashNeeded($logins[0])) {
            $portalInfoModel->savePassword($contactId, $params['password']);
        }

        $attemptModel->deleteAttempts($userName, $ip);
        $attemptModel->deleteAccountAttempts($contactId);
        $portalInfoModel->updateLoginTime($contactId);
        $token = Api_Token_Model::getInstance()->createPortalToken($contactId, $params['client'], $ip);
        $context->setClientInfo('contactId', $contactId);

        return [
            'token' => $token['token'],
            'expires_at' => $token['expires_at'],
            'contact' => Api_RecordData_Helper::getContactSummary($contactId),
        ];
    }
}
