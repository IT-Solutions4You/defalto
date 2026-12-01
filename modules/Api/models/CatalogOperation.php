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
 * Publishes the operations of the caller's channel with descriptions and schemas.
 */
class Api_CatalogOperation_Model extends Core_Operation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'meta.catalog';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Lists the operations available to the client with their descriptions and input and output JSON schemas.';
    }

    /**
     * The catalog is available to portal clients.
     *
     * @return array Channels
     */
    public function getChannels(): array
    {
        return [self::CHANNEL_PORTAL];
    }

    /**
     * The catalog is public so that clients can be generated before sign-in.
     *
     * @return bool False
     */
    public function requiresAuthentication(): bool
    {
        return false;
    }

    /**
     * Returns the output schema: list of catalog entries.
     *
     * @return array Output schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['operations' => ['type' => 'array', 'items' => ['type' => 'object']]]];
    }

    /**
     * Returns the catalog of the channel of the caller.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array ['operations' => list of catalog entries]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        return ['operations' => (new Api_Registry_Model())->getCatalog($context->getChannel())];
    }
}
