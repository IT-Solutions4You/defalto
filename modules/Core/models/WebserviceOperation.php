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
 * Registers webservice operations added by Defalto on new installations and system updates.
 * Registration is idempotent: an operation that already exists is left unchanged.
 */
class Core_WebserviceOperation_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_ws_operation';
    protected string $tableId = 'operationid';

    /**
     * Operations owned by Defalto: name => [handler file, handler function, request type, prelogin, parameters].
     *
     * @var array<string, array{include: string, handler: string, type: string, prelogin: int, params: array<string, string>}>
     */
    public array $operations = [
        'aggregate' => [
            'include' => 'include/Webservices/Aggregate.php',
            'handler' => 'vtws_aggregate',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'elementType' => 'String',
                'groupBy' => 'String',
                'sum' => 'Encoded',
                'filters' => 'Encoded',
            ],
        ],
        'membership_license' => [
            'include' => 'include/Webservices/MembershipLicense.php',
            'handler' => 'vtws_membership_license',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [],
        ],
    ];

    /**
     * Returns the configured table object for vtiger_ws_operation.
     *
     * @return self
     */
    public function getWebserviceOperationTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Checks whether a webservice operation with the given name is registered.
     *
     * @param string $name Operation name.
     * @return bool
     */
    public function hasOperation(string $name): bool
    {
        return (bool)$this->getWebserviceOperationTable()->selectData(['operationid'], ['name' => $name]);
    }

    /**
     * Registers every missing operation from $operations with its parameters.
     *
     * @return void
     * @throws Exception When an operation cannot be inserted.
     */
    public function registerOperations(): void
    {
        require_once 'include/Webservices/Utils.php';

        foreach ($this->operations as $name => $operation) {
            if ($this->hasOperation($name)) {
                continue;
            }

            $operationId = vtws_addWebserviceOperation($name, $operation['include'], $operation['handler'], $operation['type'], $operation['prelogin']);

            if (empty($operationId)) {
                throw new Exception('Webservice operation ' . $name . ' was not registered.');
            }

            $sequence = 1;

            foreach ($operation['params'] as $paramName => $paramType) {
                vtws_addWebserviceOperationParam($operationId, $paramName, $paramType, $sequence++);
            }
        }
    }
}
