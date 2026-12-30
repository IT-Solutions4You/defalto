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
        'user_profile' => [
            'include' => 'include/Webservices/UserProfile.php',
            'handler' => 'vtws_user_profile',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [],
        ],
        'assignable_owners' => [
            'include' => 'include/Webservices/AssignableOwners.php',
            'handler' => 'vtws_assignable_owners',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'module' => 'String',
            ],
        ],
        'pdf_templates' => [
            'include' => 'include/Webservices/Pdf.php',
            'handler' => 'vtws_pdf_templates',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'record' => 'String',
            ],
        ],
        'pdf_generate' => [
            'include' => 'include/Webservices/Pdf.php',
            'handler' => 'vtws_pdf_generate',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'record' => 'String',
                'template_id' => 'String',
                'language' => 'String',
                'title' => 'String',
            ],
        ],
        'email_options' => [
            'include' => 'include/Webservices/Email.php',
            'handler' => 'vtws_email_options',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'record' => 'String',
            ],
        ],
        'email_prepare' => [
            'include' => 'include/Webservices/Email.php',
            'handler' => 'vtws_email_prepare',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'record' => 'String',
                'template_id' => 'String',
                'language' => 'String',
                'recipient' => 'String',
            ],
        ],
        'email_send' => [
            'include' => 'include/Webservices/Email.php',
            'handler' => 'vtws_email_send',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'record' => 'String',
                'template_id' => 'String',
                'language' => 'String',
                'to' => 'String',
                'cc' => 'String',
                'pdf_template_ids' => 'String',
                'subject' => 'String',
                'body' => 'String',
            ],
        ],
        'report_list' => [
            'include' => 'include/Webservices/Report.php',
            'handler' => 'vtws_report_list',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'search' => 'String',
            ],
        ],
        'report_run' => [
            'include' => 'include/Webservices/Report.php',
            'handler' => 'vtws_report_run',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'report_id' => 'String',
                'limit' => 'String',
            ],
        ],
        'workflow_list' => [
            'include' => 'include/Webservices/Workflow.php',
            'handler' => 'vtws_workflow_list',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'module' => 'String',
            ],
        ],
        'workflow_status' => [
            'include' => 'include/Webservices/Workflow.php',
            'handler' => 'vtws_workflow_status',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'workflow_id' => 'String',
                'active' => 'String',
            ],
        ],
        'template_variables' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_template_variables',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'maker' => 'String',
                'module' => 'String',
            ],
        ],
        'pdf_template_create' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_pdf_template_create',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'element' => 'Encoded',
            ],
        ],
        'email_template_create' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_email_template_create',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'element' => 'Encoded',
            ],
        ],
        'template_get' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_template_get',
            'type' => 'GET',
            'prelogin' => 0,
            'params' => [
                'maker' => 'String',
                'id' => 'String',
            ],
        ],
        'template_update' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_template_update',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'maker' => 'String',
                'id' => 'String',
                'element' => 'Encoded',
            ],
        ],
        'template_restore' => [
            'include' => 'include/Webservices/Template.php',
            'handler' => 'vtws_template_restore',
            'type' => 'POST',
            'prelogin' => 0,
            'params' => [
                'maker' => 'String',
                'id' => 'String',
                'backup_id' => 'String',
            ],
        ],
    ];

    /**
     * Inherited operations whose stored handler cannot be called with the stored parameters:
     * name => [replaced handler function, new handler function, parameters].
     *
     * @var array<string, array{replaces: string, handler: string, params: array<string, string>}>
     */
    public array $correctedOperations = [
        'convertlead' => [
            'replaces' => 'vtws_convertlead',
            'handler' => 'vtws_convertlead_element',
            'params' => [
                'element' => 'Encoded',
            ],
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
     * Returns the configured table object for vtiger_ws_operation_parameters.
     *
     * @return self
     */
    public function getWebserviceOperationParametersTable(): self
    {
        return $this->getTable('vtiger_ws_operation_parameters', $this->tableId);
    }

    /**
     * Corrects the handler and parameters of the operations from $correctedOperations. Operations that are missing,
     * already corrected or customized (another handler) are left unchanged. The handler is written last, so an
     * interrupted correction is repeated by the next run.
     *
     * @return void
     * @throws Exception When the stored operation cannot be read or updated.
     */
    public function correctOperations(): void
    {
        require_once 'include/Webservices/Utils.php';

        foreach ($this->correctedOperations as $name => $operation) {
            $search = ['name' => $name, 'handler_method' => $operation['replaces']];
            $data = $this->getWebserviceOperationTable()->selectData(['operationid'], $search);

            if (empty($data['operationid'])) {
                continue;
            }

            $operationId = (int)$data['operationid'];
            $this->getWebserviceOperationParametersTable()->deleteData(['operationid' => $operationId]);
            $sequence = 1;

            foreach ($operation['params'] as $paramName => $paramType) {
                vtws_addWebserviceOperationParam($operationId, $paramName, $paramType, $sequence++);
            }

            $this->getWebserviceOperationTable()->updateData(['handler_method' => $operation['handler']], ['operationid' => $operationId]);
        }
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
