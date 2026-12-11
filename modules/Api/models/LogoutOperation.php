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
 * Signs out: revokes the token of the call.
 */
class Api_LogoutOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'auth.logout';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Signs out and revokes the bearer token of this call.';
    }

    /**
     * Sign-out revokes a token.
     *
     * @return bool False
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Revokes the token sent with the call.
     *
     * @param Core_OperationContext_Model $context Call context with the token
     * @param array                       $params  No parameters
     * @return array ['revoked' => true]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        Api_Token_Model::getInstance()->revokeToken((string)$context->getClientInfo('token'));

        return ['revoked' => true];
    }
}
