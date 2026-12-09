<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

require_once 'include/Webservices/WebServiceError.php';
require_once 'include/Webservices/WebServiceErrorCode.php';
require_once 'modules/com_vtiger_workflow/include.inc';

/**
 * Workflow operations used by the core webservice handlers (workflow_list, workflow_status) for external assistants
 * such as the ITS4You AI Connector (MCP). Only CRM administrators may use them, as in Settings.
 */
class Settings_Workflows_Webservice_Model
{
    protected Users $user;

    /**
     * Returns the model for the webservice session user.
     *
     * @param Users $user Webservice session user.
     * @return self
     * @throws WebServiceException ACCESS_DENIED when the user is not an administrator.
     */
    public static function getInstance(Users $user): self
    {
        $instance = new self();
        $instance->user = $user;
        $instance->checkAdministrator();

        return $instance;
    }

    /**
     * Returns the workflows, optionally of one module.
     *
     * @param string $moduleName Module name; empty for all modules.
     * @return array list of ['id', 'name', 'description', 'module', 'trigger', 'active', 'tasks']
     */
    public function getWorkflows(string $moduleName): array
    {
        $triggers = $this->getTriggerNames();
        $workflows = [];

        foreach ((new Settings_Workflows_Workflow_Model())->fetchWorkflowsWithTaskCount(trim($moduleName)) as $row) {
            $condition = (int)$row['execution_condition'];
            $name = !empty($row['workflowname']) ? $row['workflowname'] : $row['summary'];
            $workflows[] = [
                'id' => (string)$row['workflow_id'],
                'name' => decode_html((string)$name),
                'description' => decode_html((string)$row['summary']),
                'module' => (string)$row['module_name'],
                'trigger' => $triggers[$condition] ?? (string)$row['execution_condition'],
                'active' => '1' === (string)$row['status'],
                'tasks' => (int)$row['tasks'],
            ];
        }

        return $workflows;
    }

    /**
     * Enables or disables a workflow.
     *
     * @param int $workflowId Workflow id.
     * @param bool $active True to enable, false to disable.
     * @return array ['id' => string, 'active' => bool]
     * @throws Exception RECORD_NOT_FOUND when the workflow does not exist.
     */
    public function setWorkflowActive(int $workflowId, bool $active): array
    {
        if (0 >= $workflowId || !(new Settings_Workflows_Workflow_Model())->hasWorkflow($workflowId)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'Workflow not found.');
        }

        Settings_Workflows_Record_Model::updateWorkflowStatus($workflowId, $active ? 1 : 0);

        return [
            'id' => (string)$workflowId,
            'active' => $active,
        ];
    }

    /**
     * Checks that the session user is a CRM administrator.
     *
     * @return void
     * @throws WebServiceException ACCESS_DENIED otherwise.
     */
    protected function checkAdministrator(): void
    {
        if (!is_admin($this->user)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'Only CRM administrators may manage workflows.');
        }
    }

    /**
     * Returns the technical trigger names by workflow execution condition.
     *
     * @return array<int, string>
     */
    protected function getTriggerNames(): array
    {
        return [
            VTWorkflowManager::$ON_FIRST_SAVE => 'on_first_save',
            VTWorkflowManager::$ONCE => 'once',
            VTWorkflowManager::$ON_EVERY_SAVE => 'on_every_save',
            VTWorkflowManager::$ON_MODIFY => 'on_modify',
            VTWorkflowManager::$ON_SCHEDULE => 'scheduled',
            VTWorkflowManager::$MANUAL => 'manual',
        ];
    }
}
