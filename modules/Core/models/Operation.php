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
 * Shared operation: one use case with its whole logic, callable from any API client.
 *
 * An operation owns validation, permission checks and persistence through the existing Defalto models.
 * Entry points (the Api module) only build a context and call run(). The operation declares the channels
 * (kinds of clients) allowed to call it, an English description and JSON schemas of its input and output,
 * which are published in the API catalog and become tool descriptions for AI clients.
 */
abstract class Core_Operation_Model
{
    /** Customer portal contact; data is always limited by the record scope of the contact. */
    public const CHANNEL_PORTAL = 'portal';
    /** CRM user (integrations, MCP); data is limited by the CRM permissions of the user. */
    public const CHANNEL_USER = 'user';

    /**
     * Returns the unique operation name used by clients, e.g. portal.records.list.
     *
     * @return string Operation name
     */
    abstract public function getName(): string;

    /**
     * Returns a short English description of the operation for API clients and AI tools.
     *
     * @return string Description
     */
    abstract public function getDescription(): string;

    /**
     * Returns the channels (kinds of clients) that may call the operation.
     *
     * @return array List of CHANNEL_* constants
     */
    abstract public function getChannels(): array;

    /**
     * Executes the operation with validated parameters.
     *
     * @param Core_OperationContext_Model $context Caller, run-as user, language and record scope
     * @param array                       $params  Parameters validated against getInputSchema()
     * @return array Result data (plain values, never HTML)
     * @throws Exception With a Core_OperationError_Helper code
     */
    abstract protected function execute(Core_OperationContext_Model $context, array $params): array;

    /**
     * Returns the JSON schema of the operation input; an operation without parameters accepts an empty object.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return ['type' => 'object', 'properties' => []];
    }

    /**
     * Returns the JSON schema of the operation result.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return ['type' => 'object'];
    }

    /**
     * Tells whether the operation only reads data.
     *
     * @return bool True when the operation does not change data
     */
    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * Tells whether the caller must be signed in; login and metadata operations return false.
     *
     * @return bool True when the operation needs an authenticated context
     */
    public function requiresAuthentication(): bool
    {
        return true;
    }

    /**
     * Tells whether a channel may call the operation.
     *
     * @param string $channel CHANNEL_* constant
     * @return bool True when the channel is allowed
     */
    public function isChannelAllowed(string $channel): bool
    {
        return in_array($channel, $this->getChannels(), true);
    }

    /**
     * Checks the channel and authentication, validates the parameters and executes the operation.
     *
     * @param Core_OperationContext_Model $context Caller context
     * @param array                       $params  Parameters sent by the client
     * @return array Result data
     * @throws Exception OPERATION_NOT_FOUND, AUTH_REQUIRED, VALIDATION_FAILED or an error of execute()
     */
    public function run(Core_OperationContext_Model $context, array $params): array
    {
        if (!$this->isChannelAllowed($context->getChannel())) {
            throw new Exception('Operation not found: ' . $this->getName(), Core_OperationError_Helper::OPERATION_NOT_FOUND);
        }

        if ($this->requiresAuthentication() && !$context->hasUser()) {
            throw new Exception('Authentication required', Core_OperationError_Helper::AUTH_REQUIRED);
        }

        return $this->execute($context, Core_OperationSchema_Helper::validate($this->getInputSchema(), $params));
    }

    /**
     * Returns the catalog entry of the operation: name, description and schemas.
     *
     * @return array Catalog entry
     */
    public function getCatalogEntry(): array
    {
        return [
            'name' => $this->getName(),
            'description' => $this->getDescription(),
            'readOnly' => $this->isReadOnly(),
            'authentication' => $this->requiresAuthentication(),
            'input' => $this->getInputSchema(),
            'output' => $this->getOutputSchema(),
        ];
    }
}
