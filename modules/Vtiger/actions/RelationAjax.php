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

class Vtiger_RelationAjax_Action extends Core_Controller_Action
{
    public function isSessionReadOnly(Vtiger_Request $request): bool
    {
        return static::class === self::class
            && in_array($request->getMode(), ['getRelatedListPageCount', 'getRelatedRecordInfo'], true);
    }

    function __construct()
    {
        parent::__construct();
        $this->exposeMethod('addRelation');
        $this->exposeMethod('deleteRelation');
        $this->exposeMethod('getRelatedListPageCount');
        $this->exposeMethod('getRelatedRecordInfo');
    }

    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $mode = $request->getMode();
        if (!empty($mode)) {
            switch ($mode) {
                case 'addRelation':
                case 'deleteRelation':
                    $permissions[] = ['module_parameter' => 'module', 'action' => 'DetailView', 'record_parameter' => 'src_record'];
                    $permissions[] = ['module_parameter' => 'related_module', 'action' => 'DetailView'];
                    break;
                case 'getRelatedListPageCount':
                    $permissions[] = ['module_parameter' => 'module', 'action' => 'DetailView', 'record_parameter' => 'record'];
                    $permissions[] = ['module_parameter' => 'relatedModule', 'action' => 'DetailView'];
                case 'getRelatedRecordInfo':
                    $permissions[] = ['module_parameter' => 'module', 'action' => 'DetailView', 'record_parameter' => 'id'];
                default:
                    break;
            }
        }

        return $permissions;
    }

    /**
     * @inheritDoc
     */
    public function postProcess(Vtiger_Request $request): void
    {
    }

    function process(Vtiger_Request $request)
    {
        $mode = $request->get('mode');
        if (!empty($mode)) {
            $this->invokeExposedMethod($mode, $request);

            return;
        }
    }

    /*
     * Function to add relation for specified source record id and related record id list
     * @param <array> $request
     *		keys					Content
     *		src_module				source module name
     *		src_record				source record id
     *		related_module			related module name
     *		related_record_list		json encoded of list of related record ids
     */
    function addRelation($request)
    {
        $sourceModule = $request->getModule();
        $sourceRecordId = $request->get('src_record');

        $relatedModule = $request->get('related_module');
        $relatedRecordIdList = $request->get('related_record_list');

        $sourceModuleModel = Vtiger_Module_Model::getInstance($sourceModule);
        $relatedModuleModel = Vtiger_Module_Model::getInstance($relatedModule);
        $relationModel = Vtiger_Relation_Model::getInstance($sourceModuleModel, $relatedModuleModel);
        foreach ($relatedRecordIdList as $relatedRecordId) {
            $relationModel->addRelation($sourceRecordId, $relatedRecordId);
        }

        $response = new Vtiger_Response();
        $response->setResult(true);
        $response->emit();
    }

    /**
     * Function to delete the relation for specified source record id and related record id list
     *
     * @param <array> $request
     *        keys                    Content
     *        src_module                source module name
     *        src_record                source record id
     *        related_module            related module name
     *        related_record_list        json encoded of list of related record ids
     */
    public function deleteRelation($request)
    {
        $sourceModule = $request->getModule();
        $sourceRecordId = $request->get('src_record');

        $relatedModule = $request->get('related_module');
        $relatedRecordIdList = $request->get('related_record_list');
        $recurringEditMode = $request->get('recurringEditMode');
        $relatedRecordList = [];

        if (!empty($recurringEditMode) && $recurringEditMode != 'current') {
            foreach ($relatedRecordIdList as $relatedRecordId) {
                $recurringRecordsList = Appointments_Recurrence_Model::getRecurringRecordsList($relatedRecordId);
                $childRecords = [];

                foreach ($recurringRecordsList as $parent => $children) {
                    $parentRecurringId = $parent;
                    $childRecords = $children;
                }

                if ('future' === $recurringEditMode) {
                    $parentKey = array_keys($childRecords, $relatedRecordId);
                    $childRecords = array_slice($childRecords, $parentKey[0]);
                }

                foreach ($childRecords as $recordId) {
                    $relatedRecordList[] = $recordId;
                }

                $relatedRecordIdList = array_slice($relatedRecordIdList, $relatedRecordId);
            }
        }

        foreach ($relatedRecordList as $record) {
            $relatedRecordIdList[] = $record;
        }

        //Setting related module as current module to delete the relation
        vglobal('currentModule', $relatedModule);

        $sourceModuleModel = Vtiger_Module_Model::getInstance($sourceModule);
        $relatedModuleModel = Vtiger_Module_Model::getInstance($relatedModule);
        $relationModel = Vtiger_Relation_Model::getInstance($sourceModuleModel, $relatedModuleModel);
        foreach ($relatedRecordIdList as $relatedRecordId) {
            $response = $relationModel->deleteRelation($sourceRecordId, $relatedRecordId);
        }

        $response = new Vtiger_Response();
        $response->setResult(true);
        $response->emit();
    }

    /**
     * Function to get the page count for reltedlist
     * @return total number of pages
     */
    function getRelatedListPageCount(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $relatedModuleName = $request->get('relatedModule');
        $parentId = $request->get('record');
        $label = $request->get('tab_label');
        $pagingModel = new Vtiger_Paging_Model();
        $parentRecordModel = Vtiger_Record_Model::getInstanceById($parentId, $moduleName);
        $relationListView = Vtiger_RelationListView_Model::getInstance($parentRecordModel, $relatedModuleName, $label);
        $totalCount = $relationListView->getRelatedEntriesCount();
        $pageLimit = $pagingModel->getPageLimit();
        $pageCount = ceil((int)$totalCount / (int)$pageLimit);

        if ($pageCount == 0) {
            $pageCount = 1;
        }
        $result = [];
        $result['numberOfRecords'] = $totalCount;
        $result['page'] = $pageCount;
        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }

    function getRelatedRecordInfo($request)
    {
        try {
            return $this->getParentRecordInfo($request);
        } catch (Exception $e) {
            $response = new Vtiger_Response();
            $response->setError($e->getCode(), $e->getMessage());
            $response->emit();
        }
    }

    function getParentRecordInfo($request)
    {
        $moduleName = $request->get('module');
        $recordModel = Vtiger_Record_Model::getInstanceById($request->get('id'), $moduleName);
        $moduleModel = $recordModel->getModule();
        $autoFillData = $moduleModel->getAutoFillModuleAndField($moduleName);

        if ($autoFillData) {
            foreach ($autoFillData as $data) {
                $autoFillModule = $data['module'];
                $autoFillFieldName = $data['fieldname'];
                $autofillRecordId = $recordModel->get($autoFillFieldName);

                $autoFillNameArray = getEntityName($autoFillModule, $autofillRecordId);
                $autoFillName = $autoFillNameArray[$autofillRecordId];

                $resultData[] = [
                    'id'        => $request->get('id'),
                    'name'      => decode_html($recordModel->getName()),
                    'parent_id' => [
                        'id'     => $autofillRecordId,
                        'name'   => decode_html($autoFillName),
                        'module' => $autoFillModule
                    ]
                ];
            }

            $result[$request->get('id')] = $resultData;
        } else {
            $resultData = [
                'id'   => $request->get('id'),
                'name' => decode_html($recordModel->getName()),
                'info' => $recordModel->getRawData()
            ];
            $result[$request->get('id')] = $resultData;
        }

        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }
}
