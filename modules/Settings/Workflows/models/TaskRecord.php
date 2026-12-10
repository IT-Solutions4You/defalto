<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/*
 * Workflow Task Record Model Class
 */
require_once 'modules/com_vtiger_workflow/include.inc';
require_once 'modules/com_vtiger_workflow/VTTaskManager.inc';

class Settings_Workflows_TaskRecord_Model extends Settings_Vtiger_Record_Model
{
    const TASK_STATUS_ACTIVE = 1;

    public $task_manager;
    public $task_object;
    public $workflow;
    public $task_type;

    public function getId()
    {
        return $this->get('task_id');
    }

    public function getName()
    {
        return $this->get('summary');
    }

    public function isActive()
    {
        return $this->get('status') == self::TASK_STATUS_ACTIVE;
    }

    public function getTaskObject()
    {
        return $this->task_object;
    }

    public function isOwnerNameMapping(array $mappingInfo, array $ownerFieldModels): bool
    {
        return array_key_exists($mappingInfo['fieldname'], $ownerFieldModels)
            && ($mappingInfo['valuetype'] ?? 'rawtext') === 'rawtext'
            && !empty($mappingInfo['value'])
            && !is_numeric($mappingInfo['value']);
    }

    public function isParentOwnerField(string $fieldName, Vtiger_Module_Model $moduleModel): bool
    {
        // Parent owner field selections are resolved when the task executes.
        $field = $moduleModel->getField($fieldName);

        return $field && $field->getFieldDataType() === 'owner';
    }

    public function retrieveOwnerByName(string $ownerName): Users_Record_Model|Settings_Groups_Record_Model|null
    {
        $ownerModel = Users_Record_Model::getInstanceByName($ownerName)
            ?: Settings_Groups_Record_Model::getInstanceByName($ownerName);

        if ($ownerModel) {
            return $ownerModel;
        }

        // Older mappings can contain HTML entities; exact literal names take precedence.
        $decodedOwnerName = decode_html($ownerName);

        if ($decodedOwnerName !== $ownerName) {
            return Users_Record_Model::getInstanceByName($decodedOwnerName)
                ?: Settings_Groups_Record_Model::getInstanceByName($decodedOwnerName);
        }

        return null;
    }

    public function setTaskObject($task)
    {
        $this->task_object = $task;

        return $this;
    }

    public function getTaskManager()
    {
        return $this->task_manager;
    }

    public function setTaskManager($tm)
    {
        $this->task_manager = $tm;
    }

    public function getEditViewUrl()
    {
        return 'index.php?module=Workflows&parent=Settings&view=EditTask&type=' . $this->getTaskType()->getName() . '&task_id=' . $this->getId(
            ) . '&for_workflow=' . $this->getWorkflow()->getId();
    }

    public function getV7EditViewUrl()
    {
        return 'index.php?module=Workflows&parent=Settings&view=EditV7Task&type=' . $this->getTaskType()->getName() . '&task_id=' . $this->getId(
            ) . '&for_workflow=' . $this->getWorkflow()->getId();
    }

    public function getDeleteActionUrl()
    {
        return 'index.php?module=Workflows&parent=Settings&action=TaskAjax&mode=Delete&task_id=' . $this->getId();
    }

    public function getChangeStatusUrl()
    {
        return 'index.php?module=Workflows&parent=Settings&action=TaskAjax&mode=ChangeStatus&task_id=' . $this->getId();
    }

    public function getWorkflow()
    {
        return $this->workflow;
    }

    public function setWorkflowFromInstance($workflowModel)
    {
        $this->workflow = $workflowModel;

        return $this;
    }

    public function getTaskType()
    {
        if (!$this->task_type) {
            $taskObject = $this->getTaskObject();
            $taskClass = get_class($taskObject);
            $this->task_type = Settings_Workflows_TaskType_Model::getInstanceFromClassName($taskClass);
        }

        return $this->task_type;
    }

    public static function getAllForWorkflow($workflowModel, $active = false)
    {
        $db = PearDatabase::getInstance();

        $tm = new VTTaskManager();
        $tasks = $tm->getTasksForWorkflow($workflowModel->getId());
        $taskModels = [];
        foreach ($tasks as $task) {
            if (!$active || $task->active == self::TASK_STATUS_ACTIVE) {
                $taskModels[$task->id] = self::getInstanceFromTaskObject($task, $workflowModel, $tm);
            }
        }

        return $taskModels;
    }

    public static function getInstance()
    {
        [$taskId, $workflowModel] = array_pad(func_get_args(), 2, null);
        $db = PearDatabase::getInstance();
        $tm = new VTTaskManager();
        $task = $tm->retrieveTask($taskId);
        if ($workflowModel == null) {
            $workflowModel = Settings_Workflows_Record_Model::getInstance($task->workflowId);
        }

        return self::getInstanceFromTaskObject($task, $workflowModel, $tm);
    }

    /**
     * @param string $taskName
     * @param object $workflowModel
     *
     * @return bool|self
     * @throws Exception
     */
    public static function getInstanceByName(string $taskName, object $workflowModel): bool|self
    {
        $data = (new self())->getTaskTable()->selectData(['task_id as id'], ['workflow_id' => $workflowModel->getId(), 'summary' => $taskName]);

        return $data['id'] ? self::getInstance((int)$data['id'], $workflowModel) : false;
    }

    public function updateTaskOwners($ownerModel, $newOwnerModel): void
    {
        $table = $this->getTaskTable();
        $db = $table->getDB();
        $newOwnerName = $newOwnerModel->get('user_name');

        if (!$newOwnerName) {
            $newOwnerName = $newOwnerModel->getName();
        }

        $newOwnerId = $newOwnerModel->getId();
        $ownerName = $ownerModel->get('user_name');

        if (!$ownerName) {
            $ownerName = $ownerModel->getName();
        }

        $ownerId = $ownerModel->getId();
        $decodedOwnerName = decode_html($ownerName);
        $nameSearchValue = '%"fieldname":"assigned_user_id","value":"' . $ownerName . '"%';
        $decodedNameSearchValue = '%"fieldname":"assigned_user_id","value":"' . $decodedOwnerName . '"%';
        $idSearchValue = '%"fieldname":"assigned_user_id","value":"' . $ownerId . '"%';
        $fieldSearchValue = '%s:16:"assigned_user_id"%';
        // Shared CRUD does not support the OR/LIKE selection of serialized task payloads.
        $result = $db->pquery(
            'SELECT task,task_id,workflow_id FROM ' . $table->get('table') . ' WHERE task LIKE ? OR task LIKE ? OR task LIKE ? OR task LIKE ?',
            [$nameSearchValue, $decodedNameSearchValue, $idSearchValue, $fieldSearchValue]
        );
        $taskManager = null;

        while ($row = $db->fetchByAssoc($result, -1, false)) {
            $taskManager ??= new VTTaskManager();
            $task = $taskManager->unserializeTask($row['task']);

            if (property_exists($task, 'field_value_mapping')) {
                $fieldMapping = Zend_Json::decode($task->field_value_mapping);

                if (!empty($fieldMapping)) {
                    foreach ($fieldMapping as $key => $condition) {
                        if ($condition['fieldname'] == 'assigned_user_id') {
                            $value = $condition['value'];

                            if (is_numeric($value) && $value == $ownerId) {
                                $condition['value'] = $newOwnerId;
                            } elseif ($value == $ownerName) {
                                $condition['value'] = $newOwnerName;
                            } elseif ($value == $decodedOwnerName) {
                                $condition['value'] = decode_html($newOwnerName);
                            }
                        }

                        $fieldMapping[$key] = $condition;
                    }

                    $task->field_value_mapping = Zend_Json::encode($fieldMapping);
                    $table->updateData(['task' => serialize($task)], ['workflow_id' => $row['workflow_id'], 'task_id' => $row['task_id']]);
                }
            } elseif (property_exists($task, 'assigned_user_id')) {
                $value = $task->assigned_user_id;

                if ($value == $ownerId) {
                    $task->assigned_user_id = $newOwnerId;
                }

                $table->updateData(['task' => serialize($task)], ['workflow_id' => $row['workflow_id'], 'task_id' => $row['task_id']]);
            }
        }
    }

    public function getTaskTable(): Core_DatabaseData_Model
    {
        return (new Core_DatabaseData_Model())->getTable('com_vtiger_workflowtasks', 'task_id');
    }

    /**
     * @throws Exception
     */
    public function createTables(): void
    {
        $this->getTaskTable()
            ->createTable()
            ->createColumn('workflow_id', 'int(11) DEFAULT NULL')
            ->createColumn('summary', 'varchar(400) NOT NULL')
            ->createColumn('task', 'text NOT NULL')
            ->createKey('PRIMARY KEY IF NOT EXISTS (task_id)')
            ->createKey('UNIQUE KEY IF NOT EXISTS com_vtiger_workflowtasks_idx (task_id)');
    }

    public static function getCleanInstance($workflowModel, $taskName)
    {
        $db = PearDatabase::getInstance();
        $tm = new VTTaskManager();
        $task = $tm->createTask($taskName, $workflowModel->getId());

        return self::getInstanceFromTaskObject($task, $workflowModel, $tm);
    }

    public static function getInstanceFromTaskObject($task, $workflowModel, $tm)
    {
        $taskId = $task->id;
        $summary = $task->summary;
        $status = $task->active;

        $taskModel = new self();
        $taskModel->setTaskManager($tm);

        return $taskModel->set('task_id', $taskId)->set('summary', $summary)->set('status', $status)
            ->setTaskObject($task)->setWorkflowFromInstance($workflowModel);
    }

    /**
     * Function deletes workflow task
     */
    public function delete()
    {
        $this->task_manager->deleteTask($this->getId());
    }

    /**
     * Function saves workflow task
     */
    public function save()
    {
        $taskObject = $this->getTaskObject();
        $this->task_manager->saveTask($taskObject);
    }
}
