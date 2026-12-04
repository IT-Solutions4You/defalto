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

class Vtiger_RelationListView_Model extends Vtiger_Base_Model
{
    protected $relationModel = false;
    protected $parentRecordModel = false;
    protected $relatedModuleModel = false;
    public $tab_label;

    public function setRelationModel($relation)
    {
        $this->relationModel = $relation;

        return $this;
    }

    public function getRelationModel()
    {
        return $this->relationModel;
    }

    public function setParentRecordModel($parentRecord)
    {
        $this->parentRecordModel = $parentRecord;

        return $this;
    }

    public function getParentRecordModel()
    {
        return $this->parentRecordModel;
    }

    public function setRelatedModuleModel($relatedModuleModel)
    {
        $this->relatedModuleModel = $relatedModuleModel;

        return $this;
    }

    public function getRelatedModuleModel()
    {
        return $this->relatedModuleModel;
    }

    public function getCreateViewUrl()
    {
        $relationModel = $this->getRelationModel();
        $relatedModel = $relationModel->getRelationModuleModel();
        $parentRecordModule = $this->getParentRecordModel();
        $parentModule = $parentRecordModule->getModule();

        $createViewUrl = $relatedModel->getCreateRecordUrl() . '&returnmode=showRelatedList&returntab_label=' . (isset($this->tab_label) ? $this->tab_label : "") .
            '&returnrecord=' . $parentRecordModule->getId() . '&returnmodule=' . $parentModule->getName() .
            '&returnview=Detail&returnrelatedModuleName=' . $this->getRelatedModuleModel()->getName() .
            '&returnrelationId=' . $relationModel->getId();

        if (in_array($relatedModel->getName(), InventoryItem_Utils_Helper::getInventoryItemModules())) {
            $createViewUrl .= '&relationOperation=true';
        }
        //To keep the reference fieldname and record value in the url if it is direct relation
        if ($relationModel->isDirectRelation()) {
            $relationField = $relationModel->getRelationField();
            $createViewUrl .= '&' . $relationField->getName() . '=' . $parentRecordModule->getId();
        }

        //if parent module has auto fill data it should be automatically filled
        $autoFillData = $parentModule->getAutoFillModuleAndField($parentModule->getName());
        $relatedAutoFillData = $relatedModel->getAutoFillModuleAndField($parentModule->getName());

        if ($autoFillData) {
            //There can be more than one auto-filled field.
            foreach ($autoFillData as $autoFilledField) {
                $parentAutoFillField = $autoFilledField['fieldname'];
                $parentAutoFillModule = $autoFilledField['module'];
                if ($parentRecordModule->get($parentAutoFillField)) {
                    if ($relatedAutoFillData) {
                        foreach ($relatedAutoFillData as $relatedAutoFilledField) {
                            $relatedAutoFillFieldName = $relatedAutoFilledField['fieldname'];
                            $relatedAutoFillModuleName = $relatedAutoFilledField['module'];
                            if ($parentAutoFillModule === $relatedAutoFillModuleName) {
                                $createViewUrl .= '&' . $relatedAutoFillFieldName . '=' . $parentRecordModule->get($parentAutoFillField);
                            }
                        }
                    }
                }
            }
        }

        return $createViewUrl;
    }

    public function getLinks()
    {
        $relationModel = $this->getRelationModel();
        $actions = $relationModel->getActions();

        $selectLinks = $this->getSelectRelationLinks();
        foreach ($selectLinks as $selectLinkModel) {
            $selectLinkModel->set('_selectRelation', true)->set('_module', $relationModel->getRelationModuleModel());
        }
        $addLinks = $this->getAddRelationLinks();

        $links = array_merge($selectLinks, $addLinks);
        $relatedLink = [];
        $relatedLink['LISTVIEWBASIC'] = $links;

        return $relatedLink;
    }

    public function getSelectRelationLinks()
    {
        $relationModel = $this->getRelationModel();
        $selectLinkModel = [];

        if (!$relationModel->isSelectActionSupported()) {
            return $selectLinkModel;
        }

        $relatedModel = $relationModel->getRelationModuleModel();

        $selectLinkList = [
            [
                'linktype'   => 'LISTVIEWBASIC',
                'linklabel'  => vtranslate('LBL_SELECT') . " " . vtranslate('SINGLE_' . $relatedModel->getName(), $relatedModel->getName()),
                'linkurl'    => '',
                'linkicon'   => '',
                'linkmodule' => $relatedModel->getName(),
            ]
        ];

        foreach ($selectLinkList as $selectLink) {
            $selectLinkModel[] = Vtiger_Link_Model::getInstanceFromValues($selectLink);
        }

        return $selectLinkModel;
    }

    public function getAddRelationLinks()
    {
        $relationModel = $this->getRelationModel();
        $addLinkModel = [];
        $addLinkList = [];
        if (!$relationModel->isAddActionSupported()) {
            return $addLinkModel;
        }
        $relatedModel = $relationModel->getRelationModuleModel();

        if ($relatedModel->get('label') == 'Documents') {
            $parentRecordModule = $this->getParentRecordModel();
            $parentModule = $parentRecordModule->getModule();
            $relationParameters = '&sourceModule=' . $parentModule->get('name') . '&sourceRecord=' . $parentRecordModule->getId() . '&relationOperation=true';

            if ($relationModel->isDirectRelation()) {
                $relationField = $relationModel->getRelationField();
                $relationParameters .= '&' . $relationField->getName() . '=' . $parentRecordModule->getId();
            }
            $addLinkList[] = [
                'linktype'    => 'LISTVIEWBASIC',
                'linklabel'   => 'LBL_FILE_UPLOAD',
                'linkurl'     => 'index.php?module=Documents&view=QuickCreateAjax&service=Vtiger&operation=UploadToVtiger&type=I' . $relationParameters,
                'linkicon'    => 'fa-upload',
                'style_class' => Vtiger_Link_Model::PRIMARY_STYLE_CLASS,
            ];
        } else {
            if (Users_Privileges_Model::isPermitted($relatedModel->getName(), 'CreateView')) {
                $addLinkList = [
                    [
                        'linktype'    => 'LISTVIEWBASIC',
                        // NOTE: $relatedModel->get('label') assuming it to be a module name - we need singular label for Add action.
                        'linklabel'   => vtranslate('LBL_ADD_RECORD', $relatedModel->getName()),
                        'linkurl'     => $this->getCreateViewUrl(),
                        'linkicon'    => '',
                        'style_class' => Vtiger_Link_Model::PRIMARY_STYLE_CLASS,
                    ]
                ];
            }
        }

        foreach ($addLinkList as $addLink) {
            $addLinkModel[] = Vtiger_Link_Model::getInstanceFromValues($addLink);
        }

        return $addLinkModel;
    }

    public function getEntries($pagingModel)
    {
        $db = PearDatabase::getInstance();
        $parentModule = $this->getParentRecordModel()->getModule();
        $parentModuleName = $parentModule->get('name');
        $relationModule = $this->getRelationModel()->getRelationModuleModel();
        $relationModuleName = $relationModule->get('name');
        $relatedColumnFields = $relationModule->getConfigureRelatedListFields();

        $query = $this->getRelationQuery();

        if ($this->get('whereCondition') && is_array($this->get('whereCondition'))) {
            $currentUser = Users_Record_Model::getCurrentUserModel();
            $queryGenerator = new EnhancedQueryGenerator($relationModuleName, $currentUser);
            $queryGenerator->setFields(array_values($relatedColumnFields));
            $whereCondition = $this->get('whereCondition');
            foreach ($whereCondition as $fieldName => $fieldValue) {
                if (is_array($fieldValue)) {
                    $comparator = $fieldValue[1];
                    $searchValue = $fieldValue[2];
                    $type = $fieldValue[3] ?? '';

                    if ($type == 'time') {
                        $searchValue = Vtiger_Time_UIType::getTimeValueWithSeconds($searchValue);
                    }
                    $queryGenerator->addCondition($fieldName, $searchValue, $comparator, "AND");
                }
            }
            $whereQuerySplit = explode('WHERE', $queryGenerator->getWhereClause());
            $query .= " AND " . $whereQuerySplit[1];
        }

        $startIndex = $pagingModel->getStartIndex();
        $pageLimit = $pagingModel->getPageLimit();

        $orderBy = $this->getForSql('orderby');
        $sortOrder = $this->getForSql('sortorder');

        if (empty($orderBy) && $relationModuleName !== 'Users') {
            $relatedListSettingsModel = Settings_LayoutEditor_RelatedListSettings_Model::getInstance();
            $relatedListSettingsModel->set('moduleName', $relationModuleName);
            $settings = $relatedListSettingsModel->getSettings();

            if (!empty($settings['sortfield'])) {
                $sortFieldModel = $relationModule->getField($settings['sortfield']);

                if ($sortFieldModel) {
                    $orderBy = $sortFieldModel->get('column');
                    $sortOrder = $settings['sortorder'] ?: 'ASC';
                }
            }
        }

        if ($orderBy) {
            $orderByFieldModuleModel = $relationModule->getFieldByColumn($orderBy);
            if ($orderByFieldModuleModel && $orderByFieldModuleModel->isReferenceField()) {
                //If reference field then we need to perform a join with crmentity with the related to field
                $queryComponents = $split = preg_split('/ where /i', $query);
                $selectAndFromClause = $queryComponents[0];
                $whereCondition = $queryComponents[1];
                $qualifiedOrderBy = 'vtiger_crmentity' . $orderByFieldModuleModel->get('column');
                $selectAndFromClause .= ' LEFT JOIN vtiger_crmentity AS ' . $qualifiedOrderBy . ' ON ' .
                    $orderByFieldModuleModel->get('table') . '.' . $orderByFieldModuleModel->get('column') . ' = ' .
                    $qualifiedOrderBy . '.crmid ';
                $query = $selectAndFromClause . ' WHERE ' . $whereCondition;
                $query .= ' ORDER BY ' . $qualifiedOrderBy . '.label ' . $sortOrder;
            } elseif ($orderByFieldModuleModel && $orderByFieldModuleModel->isOwnerField()) {
                $query .= ' ORDER BY COALESCE(vtiger_users.userlabel,vtiger_groups.groupname) ' . $sortOrder;
            } else {
                // Qualify the column name with table to remove ambiguity
                $qualifiedOrderBy = $orderBy;
                $orderByField = $relationModule->getFieldByColumn($orderBy);
                if ($orderByField) {
                    $qualifiedOrderBy = $relationModule->getOrderBySql($qualifiedOrderBy);
                }

                $query = "$query ORDER BY $qualifiedOrderBy $sortOrder";
            }
        } elseif (empty($orderBy) && empty($sortOrder) && $relationModuleName !== "Users") {
            if (PerformancePrefs::getBoolean('LISTVIEW_DEFAULT_SORTING', true)) {
                $moduleFocus = CRMEntity::getInstance($relationModuleName);
                $orderBy = $moduleFocus->default_order_by;
                $qualifiedOrderBy = $orderBy;
                $moduleModel = Vtiger_Module_Model::getInstance($relationModuleName);
                $orderByField = $moduleModel->getFieldByColumn($orderBy);

                if ($orderByField) {
                    $qualifiedOrderBy = $moduleModel->getOrderBySql($qualifiedOrderBy);
                    $sortOrder = $moduleFocus->default_sort_order;
                    $query .= ' ORDER BY ' . $qualifiedOrderBy . ' ' . $sortOrder;
                } else {
                    $query .= ' ORDER BY vtiger_crmentity.createdtime DESC';
                }
            } else {
                $query .= ' ORDER BY vtiger_crmentity.createdtime DESC';
            }
        }

        $limitQuery = $query . ' LIMIT ' . $startIndex . ',' . $pageLimit;
        $result = $db->pquery($limitQuery, []);
        $relatedRecordList = [];
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $groupsIds = Vtiger_Util_Helper::getGroupsIdsForUsers($currentUser->getId());
        $recordsToUnset = [];
        for ($i = 0; $i < $db->num_rows($result); $i++) {
            $row = $db->fetch_row($result, $i);
            $newRow = [];
            foreach ($row as $col => $val) {
                if (array_key_exists($col, $relatedColumnFields)) {
                    $newRow[$relatedColumnFields[$col]] = $val;
                }
            }

            $record = Vtiger_Record_Model::getCleanInstance($relationModule->get('name'));
            $record->setData($newRow)->setModuleFromInstance($relationModule)->setRawData($row);
            $record->setId($row['crmid']);
            $relatedRecordList[$row['crmid']] = $record;
        }
        $pagingModel->calculatePageRange($relatedRecordList);

        $nextLimitQuery = $query . ' LIMIT ' . ($startIndex + $pageLimit) . ' , 1';
        $nextPageLimitResult = $db->pquery($nextLimitQuery, []);
        if ($db->num_rows($nextPageLimitResult) > 0) {
            $pagingModel->set('nextPageExists', true);
        } else {
            $pagingModel->set('nextPageExists', false);
        }
        //setting related list view count before unsetting permission denied records - to make sure paging should not fail
        $pagingModel->set('_relatedlistcount', php7_count($relatedRecordList));
        foreach ($recordsToUnset as $record) {
            unset($relatedRecordList[$record]);
        }

        return $relatedRecordList;
    }

    public function getHeaders()
    {
        $relationModel = $this->getRelationModel();
        $relatedModuleModel = $relationModel->getRelationModuleModel();
        $headerFields = [];
        $nameFields = $relatedModuleModel->getNameFields();

        $settingsFields = $relatedModuleModel->getRelatedListSettingsFields();

        if (empty($settingsFields)) {
            // No settings saved – fall back to name fields only
            foreach ($nameFields as $fieldName) {
                if (!isset($headerFields[$fieldName]) || !$headerFields[$fieldName]) {
                    $headerFields[$fieldName] = $relatedModuleModel->getFieldByColumn($fieldName);
                }
            }
        } else {
            // Determine whether at least one name field appears in the settings list
            $settingsContainsNameField = false;

            foreach ($nameFields as $fieldName) {
                if (isset($settingsFields[$fieldName])) {
                    $settingsContainsNameField = true;
                    break;
                }
            }

            if ($settingsContainsNameField) {
                // Settings already include a name field – use settings fields as-is
                $headerFields = $settingsFields;
            } else {
                // No name field in settings – prepend name fields, then append settings fields
                foreach ($nameFields as $fieldName) {
                    if (!isset($headerFields[$fieldName]) || !$headerFields[$fieldName]) {
                        $headerFields[$fieldName] = $relatedModuleModel->getFieldByColumn($fieldName);
                    }
                }

                foreach ($settingsFields as $fieldName => $fieldModel) {
                    $headerFields[$fieldName] = $fieldModel;
                }
            }
        }

        return $this->filterParentModuleReferenceFields($headerFields);
    }

    /**
     * Remove uitype=10 reference fields that point back to the parent module —
     * showing e.g. "Organization Name → Accounts" inside the Accounts detail view
     * is redundant.
     *
     * @param array<string, Vtiger_Field_Model> $headerFields
     *
     * @return array<string, Vtiger_Field_Model>
     */
    private function filterParentModuleReferenceFields(array $headerFields): array
    {
        $parentModuleName = $this->getParentRecordModel()->getModule()->get('name');

        return array_filter($headerFields, function ($fieldModel) use ($parentModuleName) {
            if (!$fieldModel || $fieldModel->get('uitype') != 10) {
                return true;
            }

            return !in_array($parentModuleName, $fieldModel->getReferenceList());
        });
    }

    /**
     * Function to get Relation query
     * @return string
     */
    public function getRelationQuery()
    {
        /** @var Vtiger_Relation_Model $relationModel */
        $relationModel = $this->getRelationModel();

        if (!empty($relationModel) && $relationModel->get('name') != null) {
            $recordModel = $this->getParentRecordModel();

            return $relationModel->getQuery($recordModel);
        }
        $relatedModuleModel = $this->getRelatedModuleModel();
        $relatedModuleName = $relatedModuleModel->getName();

        $relatedModuleBaseTable = $relatedModuleModel->basetable;
        $relatedModuleEntityIdField = $relatedModuleModel->basetableid;

        $parentModuleModel = $relationModel->getParentModuleModel();
        $parentModuleBaseTable = $parentModuleModel->basetable;
        $parentModuleEntityIdField = $parentModuleModel->basetableid;
        $parentRecordId = $this->getParentRecordModel()->getId();
        $parentModuleDirectRelatedField = $parentModuleModel->get('directRelatedFieldName');

        $relatedModuleFields = array_keys($this->getHeaders());
        $currentUserModel = Users_Record_Model::getCurrentUserModel();
        $queryGenerator = new QueryGenerator($relatedModuleName, $currentUserModel);
        $queryGenerator->setFields($relatedModuleFields);

        $query = $queryGenerator->getQuery();

        $queryComponents = preg_split('/ FROM /i', $query);
        $query = $queryComponents[0] . ' ,vtiger_crmentity.crmid FROM ' . $queryComponents[1];

        $whereSplitQueryComponents = preg_split('/ WHERE /i', $query);
        $joinQuery = ' INNER JOIN ' . $parentModuleBaseTable . ' ON ' . $parentModuleBaseTable . '.' . $parentModuleDirectRelatedField . " = " . $relatedModuleBaseTable . '.' . $relatedModuleEntityIdField;

        $query = "$whereSplitQueryComponents[0] $joinQuery WHERE $parentModuleBaseTable.$parentModuleEntityIdField = $parentRecordId AND $whereSplitQueryComponents[1]";

        return $query;
    }

    /**
     * Create the related-list model for a parent record and related module.
     * A requested relation label must resolve to a relation; without a label the relation model may stay false
     * so callers can probe whether the modules are related at all.
     *
     * @param Vtiger_Record_Model $parentRecordModel Parent record whose related list is shown
     * @param string $relationModuleName Related module name
     * @param string|bool $label Relation label (tab_label); empty or false selects the first relation between the modules
     *
     * @return self
     * @throws Exception When a non-empty label does not match any relation between the modules
     */
    public static function getInstance($parentRecordModel, $relationModuleName, $label = false): self
    {
        $parentModuleName = $parentRecordModel->getModule()->get('name');
        $className = Vtiger_Loader::getComponentClassName('Model', 'RelationListView', $parentModuleName);
        $instance = new $className();

        $parentModuleModel = $parentRecordModel->getModule();
        $relatedModuleModel = Vtiger_Module_Model::getInstance($relationModuleName);
        $instance->setRelatedModuleModel($relatedModuleModel);

        $relationModel = Vtiger_Relation_Model::getInstance($parentModuleModel, $relatedModuleModel, $label);
        $instance->setParentRecordModel($parentRecordModel);

        if (!$relationModel) {
            $relatedModuleName = $relatedModuleModel->getName();
            $parentModuleModel = $instance->getParentRecordModel()->getModule();
            $referenceFieldOfParentModule = $parentModuleModel->getFieldsByType('reference');
            foreach ($referenceFieldOfParentModule as $fieldName => $fieldModel) {
                $relatedModuleNames = $fieldModel->getReferenceList();

                if (in_array($relatedModuleName, $relatedModuleNames)) {
                    $relationModelClassName = Vtiger_Loader::getComponentClassName('Model', 'Relation', $parentModuleModel->getName());
                    $relationModel = new $relationModelClassName();
                    $relationModel->setParentModuleModel($parentModuleModel)->setRelationModuleModel($relatedModuleModel);
                    $parentModuleModel->set('directRelatedFieldName', $fieldModel->get('column'));
                }
            }
        }

        if (!$relationModel) {
            if (!empty($label)) {
                throw new Exception(vtranslate('LBL_RELATION_NOT_FOUND'));
            }

            $relationModel = false;
        }

        $instance->setRelationModel($relationModel);

        return $instance;
    }

    /**
     * Function to get Total number of record in this relation
     * @return <Integer>
     */
    public function getRelatedEntriesCount()
    {
        $db = PearDatabase::getInstance();
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $realtedModuleModel = $this->getRelatedModuleModel();
        $relatedModuleName = $realtedModuleModel->getName();
        $relationQuery = $this->getRelationQuery();
        $relationQuery = preg_replace("/[ \t\n\r]+/", " ", $relationQuery);
        $position = stripos($relationQuery, ' from ');
        if ($position) {
            $split = preg_split('/ FROM /i', $relationQuery);
            $splitCount = php7_count($split);
            $relationQuery = 'SELECT COUNT(DISTINCT vtiger_crmentity.crmid) AS count';
            for ($i = 1; $i < $splitCount; $i++) {
                $relationQuery = $relationQuery . ' FROM ' . $split[$i];
            }
        }
        if (strpos($relationQuery, ' GROUP BY ') !== false) {
            $parts = explode(' GROUP BY ', $relationQuery);
            $relationQuery = $parts[0];
        }
        $result = $db->pquery($relationQuery, []);
        if ($result) {
            return $db->query_result($result, 0, 'count');
        } else {
            return 0;
        }
    }

    /**
     * Function to update relation query
     *
     * @param <String> $relationQuery
     *
     * @return <String> $updatedQuery
     */
    public function updateQueryWithWhereCondition($relationQuery)
    {
        $condition = '';

        $whereCondition = $this->get("whereCondition");
        $count = php7_count($whereCondition);
        if ($count > 1) {
            $appendAndCondition = true;
        }

        $i = 1;
        foreach ($whereCondition as $fieldName => $fieldValue) {
            if (is_array($fieldValue)) {
                $fieldColumn = $fieldValue[0];
                $comparator = $fieldValue[1];
                $value = $fieldValue[2];
                if ($comparator == "c") {
                    $condition .= "$fieldColumn like '%$value%' ";
                } else {
                    $condition .= "$fieldColumn = '$value' ";
                }
            } else {
                $condition .= " $fieldName = '$fieldValue' ";
            }
            if ($appendAndCondition && ($i++ != $count)) {
                $condition .= " AND ";
            }
        }

        $pos = stripos($relationQuery, 'where');
        if ($pos) {
            $split = preg_split('/where/i', $relationQuery);
            $updatedQuery = $split[0] . ' WHERE ' . $split[1] . ' AND ' . $condition;
        } else {
            $updatedQuery = $relationQuery . ' WHERE ' . $condition;
        }

        return $updatedQuery;
    }
}
