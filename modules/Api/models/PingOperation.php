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
 * Checks that the API is reachable; used by clients before sign-in to verify the API version.
 */
class Api_PingOperation_Model extends Core_Operation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'meta.ping';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Checks that the API is reachable and returns the API version.';
    }

    /**
     * Ping is available to portal clients.
     *
     * @return array Channels
     */
    public function getChannels(): array
    {
        return [self::CHANNEL_PORTAL];
    }

    /**
     * Ping does not need a signed-in client.
     *
     * @return bool False
     */
    public function requiresAuthentication(): bool
    {
        return false;
    }

    /**
     * Returns the output schema: the API version.
     *
     * @return array Output schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['version' => ['type' => 'string', 'description' => 'Version of the Api module']]];
    }

    /**
     * Returns the version of the Api module.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array ['version' => string]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        return ['version' => (string)Vtiger_Module_Model::getInstance('Api')->get('version')];
    }
}
