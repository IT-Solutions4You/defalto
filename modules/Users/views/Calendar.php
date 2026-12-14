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

class Users_Calendar_View extends Vtiger_Detail_View
{
    function __construct()
    {
        parent::__construct();
        $this->exposeMethod('calendarSettingsEdit');
        $this->exposeMethod('calendarSettingsDetail');
    }

    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $currentUserModel = Users_Record_Model::getCurrentUserModel();
        $record = $request->get('record');

        if ($currentUserModel->isAdminUser() == true || $currentUserModel->get('id') == $record) {
            return true;
        }

        throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
    }

    /**
     * @inheritDoc
     */
    protected function preProcessTplName(Vtiger_Request $request): string
    {
        return 'CalendarDetailViewPreProcess.tpl';
    }

    /**
     * @inheritDoc
     */
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
        if ($this->checkPermission($request)) {
            $qualifiedModuleName = $request->getModule(false);
            $currentUser = Users_Record_Model::getCurrentUserModel();
            $recordId = $request->get('record');
            $moduleName = $request->getModule();
            $detailViewModel = Vtiger_DetailView_Model::getInstance($moduleName, $recordId);
            $recordModel = $detailViewModel->getRecord();

            $detailViewLinkParams = ['MODULE' => $moduleName, 'RECORD' => $recordId];
            $detailViewLinks = $detailViewModel->getDetailViewLinks($detailViewLinkParams);

            $viewer = $this->getViewer($request);
            $viewer->assign('RECORD', $recordModel);

            $viewer->assign('MODULE_MODEL', $detailViewModel->getModule());
            $viewer->assign('DETAILVIEW_LINKS', $detailViewLinks);
            $viewer->assign('MODULE_BASIC_ACTIONS', []);

            $viewer->assign('IS_EDITABLE', $detailViewModel->getRecord()->isEditable($moduleName));
            $viewer->assign('IS_DELETABLE', $detailViewModel->getRecord()->isDeletable($moduleName));

            $linkParams = ['MODULE' => $moduleName, 'ACTION' => $request->get('view')];
            $linkModels = $detailViewModel->getSideBarLinks($linkParams);
            $viewer->assign('QUICK_LINKS', $linkModels);
            $viewer->assign('PAGETITLE', $this->getPageTitle($request));
            $viewer->assign('SCRIPTS', $this->getHeaderScripts($request));
            $viewer->assign('STYLES', $this->getHeaderCss($request));
            $viewer->assign('LANGUAGE_STRINGS', $this->getJSLanguageStrings($request));
            $globalSearchModules = GlobalSearch_Search_Model::getInstance()->getModuleModels();
            $viewer->assign('SEARCHABLE_MODULES', $globalSearchModules);
            $viewer->assign('GLOBAL_SEARCH_MODULES', $globalSearchModules);

            $menuModelsList = Vtiger_Menu_Model::getAll(true);
            $selectedModule = $request->getModule();
            $menuStructure = Vtiger_MenuStructure_Model::getInstanceFromMenuList($menuModelsList, $selectedModule);

            // Order by pre-defined automation process for QuickCreate.
            uksort($menuModelsList, ['Vtiger_MenuStructure_Model', 'sortMenuItemsByProcess']);

            $companyDetails = Vtiger_CompanyDetails_Model::getInstanceById();
            $companyLogo = $companyDetails->getLogo();

            $viewer->assign('CURRENTDATE', date('Y-n-j'));
            $viewer->assign('MODULE', $selectedModule);
            $viewer->assign('PARENT_MODULE', $request->get('parent'));
            $viewer->assign('VIEW', $request->get('view'));
            $viewer->assign('MENUS', $menuModelsList);
            $viewer->assign('QUICK_CREATE_MODULES', Vtiger_Menu_Model::getAllForQuickCreate());
            $viewer->assign('MENU_STRUCTURE', $menuStructure);
            $viewer->assign('MENU_SELECTED_MODULENAME', $selectedModule);
            $viewer->assign('MENU_TOPITEMS_LIMIT', $menuStructure->getLimit());
            $viewer->assign('COMPANY_LOGO', $companyLogo);
            $viewer->assign('USER_MODEL', Users_Record_Model::getCurrentUserModel());

            $homeModuleModel = Vtiger_Module_Model::getInstance('Home');
            $viewer->assign('HOME_MODULE_MODEL', $homeModuleModel);
            $viewer->assign('HEADER_LINKS', $this->getHeaderLinks());
            $viewer->assign('ANNOUNCEMENT', $this->getAnnouncement());
            $viewer->assign('CURRENT_VIEW', $request->get('view'));
            $viewer->assign('SKIN_PATH', Vtiger_Theme::getCurrentUserThemePath());
            $viewer->assign('LANGUAGE', $currentUser->get('language'));
            $viewer->assign('QUALIFIED_MODULE', $qualifiedModuleName);
            $settingsModel = Settings_Vtiger_Module_Model::getInstance();
            $menuModels = $settingsModel->getMenus();

            if (!empty($selectedMenuId)) {
                $selectedMenu = Settings_Vtiger_Menu_Model::getInstanceById($selectedMenuId);
            } elseif (!empty($moduleName) && $moduleName != 'Vtiger') {
                $fieldItem = Settings_Vtiger_Index_View::getSelectedFieldFromModule($menuModels, $moduleName);
                if ($fieldItem) {
                    $selectedMenu = Settings_Vtiger_Menu_Model::getInstanceById($fieldItem->get('blockid'));
                    $fieldId = $fieldItem->get('fieldid');
                } else {
                    reset($menuModels);
                    $firstKey = key($menuModels);
                    $selectedMenu = $menuModels[$firstKey];
                }
            } else {
                reset($menuModels);
                $firstKey = key($menuModels);
                $selectedMenu = $menuModels[$firstKey];
            }

            $settingsMenItems = [];
            foreach ($menuModels as $menuModel) {
                $menuItems = $menuModel->getMenuItems();
                foreach ($menuItems as $menuItem) {
                    $settingsMenItems[$menuItem->get('name')] = $menuItem;
                }
            }
            $viewer->assign('SETTINGS_MENU_ITEMS', $settingsMenItems);

            $moduleModel = Vtiger_Module_Model::getInstance($moduleName);

            $moduleFields = $moduleModel->getFields();

            foreach ($moduleFields as $fieldName => $fieldModel) {
                $fieldsInfo[$fieldName] = $fieldModel->getFieldInfo();
            }

            $calendarModuleModel = Vtiger_Module_Model::getInstance('Appointments');
            $eventFields = ['defaulteventstatus' => 'calendar_status', 'defaultactivitytype' => 'calendar_type'];

            foreach ($eventFields as $userField => $eventField) {
                $fieldsInfo[$userField]['picklistvalues'] = $calendarModuleModel->getField($eventField)->getPicklistValues();
            }

            $viewer->assign('FIELDS_INFO', json_encode($fieldsInfo));

            $activeBLock = Settings_Vtiger_Module_Model::getActiveBlockName($request);
            $viewer->assign('ACTIVE_BLOCK', $activeBLock);

            Core_Modifiers_Model::modifyForClass(get_class($this), 'preProcess', $request->getModule(), $viewer, $request);

            if ($display) {
                $this->preProcessDisplay($request);
            }
        }
    }

    /**
     * @inheritDoc
     */
    protected function preProcessDisplay(Vtiger_Request $request): void
    {
        $viewer = $this->getViewer($request);
        $viewer->view($this->preProcessTplName($request), $request->getModule());
    }

    public function process(Vtiger_Request $request)
    {
        $mode = $request->getMode();
        if ($mode == 'Edit') {
            $this->invokeExposedMethod('calendarSettingsEdit', $request);
        } else {
            $this->invokeExposedMethod('calendarSettingsDetail', $request);
        }
    }

    public function initializeView($viewer, Vtiger_Request $request)
    {
        $recordId = $request->get('record');
        $currentUserModel = Users_Record_Model::getCurrentUserModel();
        $module = $request->getModule();
        $detailViewModel = Vtiger_DetailView_Model::getInstance('Users', $recordId ?: $currentUserModel->getId());
        $userRecordStructure = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($detailViewModel->getRecord(), Vtiger_RecordStructure_Model::RECORD_STRUCTURE_MODE_EDIT);
        $recordStructure = $userRecordStructure->getStructure();
        $dayStartPicklistValues = Users_Record_Model::getDayStartsPicklistValues($recordStructure);
        $hourFormatFieldModel = $recordStructure['LBL_CALENDAR_SETTINGS']['hour_format'];
        $calendarSettings['LBL_CALENDAR_SETTINGS'] = $recordStructure['LBL_CALENDAR_SETTINGS'];
        $recordModel = $detailViewModel->getRecord();
        $moduleModel = $recordModel->getModule();
        $viewer->assign('IS_AJAX_ENABLED', $recordModel->isEditable());
        $blocksList = $moduleModel->getBlocks();
        $viewer->assign('CURRENTUSER_MODEL', $currentUserModel);
        $viewer->assign('BLOCK_LIST', $blocksList);
        $viewer->assign("DAY_STARTS", Zend_Json::encode($dayStartPicklistValues));
        $viewer->assign('RECORD_STRUCTURE', $calendarSettings);
        $viewer->assign('MODULE', $module);
        $viewer->assign('MODULE_NAME', $module);
        $viewer->assign('RECORD', $recordModel);
        $viewer->assign('RECORD_ID', $recordId);

        $viewer->assign('HOUR_FORMAT_VALUE', $hourFormatFieldModel->get('fieldvalue'));
    }

    public function calendarSettingsEdit(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $this->initializeView($viewer, $request);

        Core_Modifiers_Model::modifyForClass(get_class($this), 'calendarSettingsEdit', $request->getModule(), $viewer, $request);

        $viewer->view('CalendarSettingsEditView.tpl', $request->getModule());
    }

    public function calendarSettingsDetail(Vtiger_Request $request)
    {
        $viewer = $this->getViewer($request);
        $this->initializeView($viewer, $request);

        Core_Modifiers_Model::modifyForClass(get_class($this), 'calendarSettingsDetail', $request->getModule(), $viewer, $request);

        $viewer->view('CalendarSettingsDetailView.tpl', $request->getModule());
    }

    /**
     * @inheritDoc
     */
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        $headerScriptInstances = parent::getHeaderScripts($request);
        $moduleName = $request->getModule();
        $moduleDetailFile = 'modules.' . $moduleName . '.resources.PreferenceDetail';
        unset($headerScriptInstances[$moduleDetailFile]);

        $jsFileNames = [
            "modules.Users.resources.Detail",
            "modules.Users.resources.Users",
            'modules.' . $moduleName . '.resources.PreferenceDetail',
            'modules.' . $moduleName . '.resources.Calendar',
            'modules.' . $moduleName . '.resources.PreferenceEdit',
            'modules.Settings.Vtiger.resources.Index',
            "~layouts/d1/lib/jquery/Lightweight-jQuery-In-page-Filtering-Plugin-instaFilta/instafilta.min.js"
        ];

        $jsScriptInstances = $this->checkAndConvertJsScripts($jsFileNames);

        return array_merge($headerScriptInstances, $jsScriptInstances);
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateReadAccess();
    }
}
