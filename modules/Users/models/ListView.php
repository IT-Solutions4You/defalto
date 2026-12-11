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

class Users_ListView_Model extends Vtiger_ListView_Model
{
    public function getRecordActionLinks(Users_Record_Model $record, bool $isModuleEditable, bool $isModuleDeletable): array
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $recordId = $record->getId();
        $isActive = $record->getRaw('status') === 'Active';
        $links = [];

        if ($isActive) {
            if (Users_Privileges_Model::isPermittedToChangeUsername($recordId)) {
                $links[] = [
                    'linklabel' => 'LBL_CHANGE_USERNAME',
                    'linkicon' => 'fa fa-user',
                    'linkurl' => Vtiger_Link_Model::URL_JAVASCRIPT . 'Settings_Users_List_Js.triggerChangeUsername(' . json_encode($record->getChangeUsernameUrl()) . ');',
                ];
            }

            $links[] = [
                'linklabel' => 'LBL_CHANGE_PASSWORD',
                'linkicon' => 'fa fa-key',
                'linkurl' => Vtiger_Link_Model::URL_JAVASCRIPT . 'Settings_Users_List_Js.triggerChangePassword(' . json_encode($record->getChangePwdUrl()) . ');',
            ];

            if ($isModuleEditable) {
                $links[] = [
                    'linklabel' => 'LBL_EDIT',
                    'linkicon' => 'fa fa-pencil',
                    'linkclass' => 'editLink',
                    'linkurl' => $record->getEditViewUrl() . '&parentblock=LBL_USER_MANAGEMENT',
                ];
            }
        }

        if ($isModuleDeletable && $recordId !== $currentUser->getId()) {
            if (!$isActive) {
                $links[] = [
                    'linklabel' => 'LBL_RESTORE_USER',
                    'linkicon' => 'fa fa-undo',
                    'linkurl' => Vtiger_Link_Model::URL_JAVASCRIPT . 'Settings_Users_List_Js.restoreUser(' . $recordId . ', event);',
                ];
            }

            $links[] = [
                'linklabel' => 'LBL_REMOVE_USER',
                'linkicon' => 'fa fa-trash',
                'linkurl' => Vtiger_Link_Model::URL_JAVASCRIPT . 'Settings_Users_List_Js.triggerDeleteUser(' . json_encode($record->getDeleteUrl()) . ($isActive ? '' : ', "true"') . ');',
            ];
        }

        if ($links) {
            array_unshift($links, ['linkurl' => Vtiger_Link_Model::URL_LABEL, 'linklabel' => 'LBL_USER']);
        }

        if ($currentUser->isAdminUser() && $isActive) {
            $links[] = ['linkurl' => Vtiger_Link_Model::URL_DIVIDER];
            $links[] = ['linkurl' => Vtiger_Link_Model::URL_LABEL, 'linklabel' => 'LBL_CALENDAR'];
            $links[] = [
                'linklabel' => 'LBL_VIEW',
                'linkicon' => 'fa fa-calendar',
                'linkurl' => $record->getCalendarSettingsDetailViewUrl(),
            ];
            $links[] = [
                'linklabel' => 'LBL_EDIT',
                'linkicon' => 'fa fa-pencil-square-o',
                'linkurl' => $record->getCalendarSettingsEditViewUrl(),
            ];
        }

        return array_map([Vtiger_Link_Model::class, 'getInstanceFromValues'], $links);
    }

    /**
     * Function to get the list of listview links for the module
     *
     * @param <Array> $linkParams
     *
     * @return <Array> - Associate array of Link Type to List of Vtiger_Link_Model instances
     */
    public function getListViewLinks($linkParams)
    {
        $linkTypes = ['LISTVIEWBASIC', 'LISTVIEW', 'LISTVIEWSETTING'];
        $links = Vtiger_Link_Model::getAllByType($this->getModule()->getId(), $linkTypes, $linkParams);

        $basicLinks = $this->getBasicLinks();
        foreach ($basicLinks as $basicLink) {
            $links['LISTVIEWBASIC'][] = Vtiger_Link_Model::getInstanceFromValues($basicLink);
        }

        $links['LISTVIEW'] = [];
        $advancedLinks = $this->getAdvancedLinks();
        foreach ($advancedLinks as $advancedLink) {
            $links['LISTVIEW'][] = Vtiger_Link_Model::getInstanceFromValues($advancedLink);
        }

        $usersList = Users_Record_Model::getActiveAdminUsers();
        $settingLinks = [];
        if (php7_count($usersList)) {
            $changeOwnerLink = [
                'linktype'  => 'LISTVIEWSETTING',
                'linklabel' => 'LBL_CHANGE_OWNER',
                'linkurl'   => $this->getModule()->getChangeOwnerUrl(),
                'linkicon'  => ''
            ];
            array_push($settingLinks, $changeOwnerLink);
        }

        $settingLinks = array_merge($settingLinks, $this->getSettingLinks());
        if (php7_count($settingLinks) > 0) {
            foreach ($settingLinks as $settingLink) {
                $links['LISTVIEWSETTING'][] = Vtiger_Link_Model::getInstanceFromValues($settingLink);
            }
        }

        return $links;
    }

    /**
     * Function to get the list of Mass actions for the module
     *
     * @param <Array> $linkParams
     *
     * @return <Array> - Associative array of Link type to List of  Vtiger_Link_Model instances for Mass Actions
     */
    public function getListViewMassActions($linkParams)
    {
        return [];
    }

    /**
     * Functions returns the query
     * @return string
     */
    public function getQuery()
    {
        $listQuery = parent::getQuery();
        $searchKey = $this->get('search_key');
        $db = PearDatabase::getInstance();
        $params = [];

        if (!empty($searchKey)) {
            $listQueryComponents = explode(" WHERE vtiger_users.status='Active' AND", $listQuery);
            $listQuery = implode(' WHERE ', $listQueryComponents);
        }

        // Impose non-admin restrictions.
        $userRecord = Users_Record_Model::getCurrentUserModel();

        if ($userRecord && !$userRecord->isAdminUser()) {
            $users = array_merge([$userRecord->getId()], array_keys($userRecord->getAccessibleUsers()));
            $listQuery .= ' AND vtiger_users.id IN (' . implode(',', $users) . ') ';
        }

        return $db->convert2Sql($listQuery, $params);
    }

    /**
     * Function to get the list view entries
     *
     * @param Vtiger_Paging_Model $pagingModel , $status (Active or Inactive User). Default false
     *
     * @return <Array> - Associative array of record id mapped to Vtiger_Record_Model instance.
     */
    public function getListViewEntries($pagingModel)
    {
        $queryGenerator = $this->get('query_generator');

        // Added as Users module do not have custom filters and id column is added by querygenerator.
        $fields = $queryGenerator->getFields();
        $fields[] = 'id';
        $queryGenerator->setFields($fields);

        return parent::getListViewEntries($pagingModel);
    }

    /*
	 * Function to give advance links of Users module
	 * @return array of advanced links
	 */
    public function getAdvancedLinks()
    {
        $moduleModel = $this->getModule();
        $createPermission = Users_Privileges_Model::isPermitted($moduleModel->getName(), 'EditView');
        $advancedLinks = [];
        $importPermission = Users_Privileges_Model::isPermitted($moduleModel->getName(), 'Import');
        if ($importPermission && $createPermission) {
            $advancedLinks[] = [
                'linktype'  => 'LISTVIEW',
                'linklabel' => 'LBL_IMPORT',
                'linkurl'   => $moduleModel->getImportUrl(),
                'linkicon'  => ''
            ];
        }

        return $advancedLinks;
    }
}
