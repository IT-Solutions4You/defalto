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
 * Webservice operation `workflow_list`: workflows of the CRM (administrators only).
 *
 * @param string $module Module name; empty for all modules.
 * @param Users $user Session user.
 * @return array{workflows: array}
 * @throws Exception On access errors.
 */
function vtws_workflow_list($module, $user)
{
    return ['workflows' => Settings_Workflows_Webservice_Model::getInstance($user)->getWorkflows((string)$module)];
}

/**
 * Webservice operation `workflow_status`: enables or disables a workflow (administrators only).
 *
 * @param string $workflow_id Workflow id from workflow_list.
 * @param string $active "1", "true" or "yes" to enable; anything else disables.
 * @param Users $user Session user.
 * @return array{id: string, active: bool}
 * @throws Exception On access or parameter errors.
 */
function vtws_workflow_status($workflow_id, $active, $user)
{
    $isActive = in_array(strtolower(trim((string)$active)), ['1', 'true', 'yes'], true);

    return Settings_Workflows_Webservice_Model::getInstance($user)->setWorkflowActive((int)$workflow_id, $isActive);
}
