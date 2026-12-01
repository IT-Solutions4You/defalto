<?php
/**********************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *********************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Project_Module_Model extends Vtiger_Module_Model
{
    public function getModuleBasicLinks(): array
    {
        $links = parent::getModuleBasicLinks();

        if (($_REQUEST['view'] ?? '') !== 'Gantt') {
            return $links;
        }

        foreach ($links as $index => $link) {
            if ($link['linklabel'] === 'LBL_GANTT_VIEW') {
                $links[$index]['linklabel'] = 'LBL_LIST_VIEW';
                $links[$index]['linkicon'] = 'fa-solid fa-bars';
                $links[$index]['linkurl'] = 'javascript:app.controller().showListView()';
            }
        }

        return $links;
    }

    public function getSideBarLinks($linkParams)
    {
        $userPrivilegesModel = Users_Privileges_Model::getCurrentUserPrivilegesModel();
        $linkTypes = ['SIDEBARLINK', 'SIDEBARWIDGET'];
        $links = parent::getSideBarLinks($linkParams);
        $quickLinks = [];

        $projectTaskInstance = Vtiger_Module_Model::getInstance('ProjectTask');
        if ($userPrivilegesModel->hasModulePermission($projectTaskInstance->getId())) {
            $quickLinks[] = [
                'linktype'  => 'SIDEBARLINK',
                'linklabel' => 'LBL_TASKS_LIST',
                'linkurl'   => $this->getTasksListUrl(),
                'linkicon'  => '',
            ];
        }

        $projectMileStoneInstance = Vtiger_Module_Model::getInstance('ProjectMilestone');
        if ($userPrivilegesModel->hasModulePermission($projectMileStoneInstance->getId())) {
            $quickLinks[] = [
                'linktype'  => 'SIDEBARLINK',
                'linklabel' => 'LBL_MILESTONES_LIST',
                'linkurl'   => $this->getMilestonesListUrl(),
                'linkicon'  => '',
            ];
        }

        foreach ($quickLinks as $quickLink) {
            $links['SIDEBARLINK'][] = Vtiger_Link_Model::getInstanceFromValues($quickLink);
        }

        return $links;
    }

    public function getTasksListUrl()
    {
        $taskModel = Vtiger_Module_Model::getInstance('ProjectTask');

        return $taskModel->getListViewUrl();
    }

    public function getMilestonesListUrl()
    {
        $milestoneModel = Vtiger_Module_Model::getInstance('ProjectMilestone');

        return $milestoneModel->getListViewUrl();
    }

    /*
     * Function to get supported utility actions for a module
     */
    function getUtilityActionsNames()
    {
        return ['Import', 'Export', 'DuplicatesHandling'];
    }

    /**
     * Function to get relation query for particular module with function name
     *
     * @param <record>            $recordId
     * @param <String>            $functionName
     * @param Vtiger_Module_Model $relatedModule
     *
     * @return <String>
     */
    public function getRelationQuery($recordId, $functionName, $relatedModule, $relationId)
    {
        $relatedModuleName = $relatedModule->getName();
        $query = parent::getRelationQuery($recordId, $functionName, $relatedModule, $relationId);

        return $query;
    }

    /**
     * Function to get list view query for popup window
     *
     * @param <String>  $sourceModule Parent module
     * @param <String>  $field        parent fieldname
     * @param <Integer> $record       parent id
     * @param <String>  $listQuery
     *
     * @return <String> Listview Query
     */
    public function getQueryByModuleField($sourceModule, $field, $record, $listQuery)
    {
        if ($sourceModule === 'HelpDesk') {
            $condition = " vtiger_project.projectid NOT IN (SELECT relcrmid FROM vtiger_crmentityrel WHERE crmid = ? UNION SELECT crmid FROM vtiger_crmentityrel WHERE relcrmid = ?) ";
            $db = PearDatabase::getInstance();
            $condition = $db->convert2Sql($condition, [$record, $record]);

            return $this->addConditionToQuery($listQuery, $condition);
        }
    }
}
