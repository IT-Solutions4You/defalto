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
 * Registry of shared operations: maps operation names to classes and builds the catalog of a channel.
 *
 * An entry point extends the registry and lists its operation classes in $operationClasses.
 */
class Core_OperationRegistry_Model
{
    /** @var array Class names of the registered operations (subclasses of Core_Operation_Model) */
    protected array $operationClasses = [];
    /** @var array|null Operation instances keyed by name */
    protected ?array $operations = null;

    /**
     * Returns the registered operations keyed by name, optionally only those of one channel.
     *
     * @param string|null $channel Core_Operation_Model::CHANNEL_* constant, or null for all
     * @return array Operation name => Core_Operation_Model
     * @throws Exception INTERNAL for a class that is not an operation or a duplicate name
     */
    public function getOperations(?string $channel = null): array
    {
        if ($this->operations === null) {
            $this->operations = [];

            foreach ($this->operationClasses as $className) {
                $operation = new $className();

                if (!$operation instanceof Core_Operation_Model) {
                    throw new Exception($className . ' is not an operation', Core_OperationError_Helper::INTERNAL);
                }

                if (isset($this->operations[$operation->getName()])) {
                    throw new Exception('Duplicate operation name: ' . $operation->getName(), Core_OperationError_Helper::INTERNAL);
                }

                $this->operations[$operation->getName()] = $operation;
            }
        }

        if ($channel === null) {
            return $this->operations;
        }

        return array_filter($this->operations, fn(Core_Operation_Model $operation) => $operation->isChannelAllowed($channel));
    }

    /**
     * Returns the operation of a name that the channel may call.
     *
     * @param string $name    Operation name
     * @param string $channel Core_Operation_Model::CHANNEL_* constant
     * @return Core_Operation_Model Operation
     * @throws Exception OPERATION_NOT_FOUND when the name is unknown or not available in the channel
     */
    public function getOperation(string $name, string $channel): Core_Operation_Model
    {
        $operations = $this->getOperations($channel);

        if (!isset($operations[$name])) {
            throw new Exception('Operation not found: ' . $name, Core_OperationError_Helper::OPERATION_NOT_FOUND);
        }

        return $operations[$name];
    }

    /**
     * Returns the catalog of a channel: names, descriptions and schemas of its operations.
     *
     * @param string $channel Core_Operation_Model::CHANNEL_* constant
     * @return array List of catalog entries sorted by name
     */
    public function getCatalog(string $channel): array
    {
        $catalog = array_map(fn(Core_Operation_Model $operation) => $operation->getCatalogEntry(), $this->getOperations($channel));
        ksort($catalog);

        return array_values($catalog);
    }
}
