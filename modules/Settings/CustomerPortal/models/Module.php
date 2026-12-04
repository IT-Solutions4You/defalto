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

class Settings_CustomerPortal_Module_Model extends Settings_Vtiger_Module_Model
{
    var $name = 'CustomerPortal';
    var $max_sequence = '';
    protected $portalModules = [];

    /** Default largest size of one file uploaded from the portal, in MB */
    public const UPLOAD_MAX_SIZE_DEFAULT = 10;

    /** Default largest number of files in one upload from the portal */
    public const UPLOAD_MAX_FILES_DEFAULT = 5;

    /** Largest number of files in one upload from the portal the settings accept */
    public const UPLOAD_MAX_FILES_LIMIT = 20;

    /** Default file extensions customers may upload from the portal */
    public const UPLOAD_EXTENSIONS_DEFAULT = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'heic', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods', 'zip'];

    /**
     * Returns the limits of files customers upload from the portal (for example comment attachments).
     * They are independent of the CRM upload limits but never exceed them: the size is capped by $upload_maxsize
     * and extensions blocked by $upload_badext are never allowed.
     *
     * @return array ['max_size_mb' => int, 'max_files' => int, 'extensions' => string[]]
     */
    public function getUploadLimits(): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT upload_max_size, upload_max_files, upload_extensions FROM vtiger_customerportal_settings', []);
        $row = $db->fetchByAssoc($result) ?: [];
        $extensions = isset($row['upload_extensions']) ? decode_html((string)$row['upload_extensions']) : null;

        return [
            'max_size_mb' => $this->convertUploadMaxSize((int)($row['upload_max_size'] ?? 0)),
            'max_files' => $this->convertUploadMaxFiles((int)($row['upload_max_files'] ?? 0)),
            'extensions' => $extensions === null ? $this->convertUploadExtensions(self::UPLOAD_EXTENSIONS_DEFAULT) : $this->convertUploadExtensions(explode(',', $extensions)),
        ];
    }

    /**
     * Returns the largest file size the CRM accepts ($upload_maxsize), in MB.
     *
     * @return int Size in MB
     */
    public function getCrmUploadMaxSize(): int
    {
        return max(1, (int)vglobal('upload_maxsize'));
    }

    /**
     * Saves the limits of files uploaded from the portal after normalizing them.
     *
     * @param int    $maxSize    Largest file size in MB
     * @param int    $maxFiles   Largest number of files in one upload
     * @param string $extensions Allowed extensions separated by commas or spaces
     * @return void
     */
    public function saveUploadLimits(int $maxSize, int $maxFiles, string $extensions): void
    {
        $this->createSettingsRow();
        PearDatabase::getInstance()->pquery(
            'UPDATE vtiger_customerportal_settings SET upload_max_size = ?, upload_max_files = ?, upload_extensions = ?',
            [
                $this->convertUploadMaxSize($maxSize),
                $this->convertUploadMaxFiles($maxFiles),
                implode(',', $this->convertUploadExtensions(preg_split('/[\s,;]+/', $extensions))),
            ]
        );
    }

    /**
     * Creates the single row of the portal settings when it is missing. A new Defalto installation creates the
     * table without the row (only the migration from vtiger inserted it), so every UPDATE of the settings would
     * save nothing until the row exists.
     *
     * @return void
     */
    protected function createSettingsRow(): void
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT 1 FROM vtiger_customerportal_settings LIMIT 1', []);

        if (!$db->num_rows($result)) {
            $db->pquery('INSERT INTO vtiger_customerportal_settings (id) VALUES (1)', []);
        }
    }

    /**
     * Returns a valid largest file size: the default when not set, at most the CRM limit.
     *
     * @param int $maxSize Size in MB, 0 when not set
     * @return int Size in MB
     */
    protected function convertUploadMaxSize(int $maxSize): int
    {
        if ($maxSize < 1) {
            $maxSize = self::UPLOAD_MAX_SIZE_DEFAULT;
        }

        return min($maxSize, $this->getCrmUploadMaxSize());
    }

    /**
     * Returns a valid largest number of files: the default when not set, at most UPLOAD_MAX_FILES_LIMIT.
     *
     * @param int $maxFiles Number of files, 0 when not set
     * @return int Number of files
     */
    protected function convertUploadMaxFiles(int $maxFiles): int
    {
        if ($maxFiles < 1) {
            $maxFiles = self::UPLOAD_MAX_FILES_DEFAULT;
        }

        return min($maxFiles, self::UPLOAD_MAX_FILES_LIMIT);
    }

    /**
     * Returns unique lower-case extensions without dots, leaving out invalid ones and those blocked by $upload_badext.
     *
     * @param array $extensions Extensions as entered
     * @return string[] Allowed extensions
     */
    protected function convertUploadExtensions(array $extensions): array
    {
        $blockedExtensions = array_map('strtolower', (array)vglobal('upload_badext'));
        $allowedExtensions = [];

        foreach ($extensions as $extension) {
            $extension = strtolower(ltrim(trim((string)$extension), '.'));

            if (preg_match('/^[a-z0-9]{1,10}$/', $extension) && !in_array($extension, $blockedExtensions, true)) {
                $allowedExtensions[$extension] = $extension;
            }
        }

        return array_values($allowedExtensions);
    }

    /**
     * Function to get Current portal user
     * @return <Interger> userId
     */
    public function getCurrentPortalUser()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery("SELECT prefvalue FROM vtiger_customerportal_prefs WHERE prefkey = 'userid' AND tabid = 0", []);
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'prefvalue');
        }

        return false;
    }

    /**
     * Stores the technical CRM user the customer portal API runs as (vtiger_customerportal_prefs, tabid 0, userid).
     * The caller validates the user (Settings_CustomerPortal_PortalUser_Model).
     *
     * @param int $userId User id
     * @return void
     */
    public function savePortalUserId(int $userId): void
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery("SELECT 1 FROM vtiger_customerportal_prefs WHERE tabid = 0 AND prefkey = 'userid'", []);

        if ($db->num_rows($result)) {
            $db->pquery("UPDATE vtiger_customerportal_prefs SET prefvalue = ? WHERE tabid = 0 AND prefkey = 'userid'", [$userId]);
        } else {
            $db->pquery("INSERT INTO vtiger_customerportal_prefs (tabid, prefkey, prefvalue) VALUES (0, 'userid', ?)", [$userId]);
        }
    }

    /**
     * Removes the technical CRM user of the customer portal API; the API then refuses portal calls.
     *
     * @return void
     */
    public function deletePortalUserId(): void
    {
        PearDatabase::getInstance()->pquery("DELETE FROM vtiger_customerportal_prefs WHERE tabid = 0 AND prefkey = 'userid'", []);
    }

    /**
     * Function to get current default assignee from portal
     * @return <Integer> userId
     */
    public function getCurrentDefaultAssignee()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery("SELECT default_assignee FROM vtiger_customerportal_settings", []);
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'default_assignee');
        }

        return false;
    }

    /**
     * Function to get list of portal modules
     * @return <Array> list of portal modules <Vtiger_Module_Model>
     */
    public function getModulesList()
    {
        if (empty($this->portalModules)) {
            $db = PearDatabase::getInstance();
            $portalModules = [];

            $query = 'SELECT vtiger_customerportal_tabs.*, vtiger_tab.name FROM vtiger_customerportal_tabs
					INNER JOIN vtiger_tab ON vtiger_customerportal_tabs.tabid = vtiger_tab.tabid AND vtiger_tab.presence = 0 ORDER BY vtiger_customerportal_tabs.sequence';
            $result = $db->pquery($query);

            while ($row = $db->fetchByAssoc($result)) {
                $tabId = $row['tabid'];

                if ($row['sequence'] > $this->max_sequence) {
                    $this->max_sequence = $row['sequence'];
                }

                $moduleModel = Vtiger_Module_Model::getInstance($tabId);

                foreach ($row as $key => $value) {
                    $moduleModel->set($key, $value);
                }

                $portalModules[$tabId] = $moduleModel;
            }

            $this->portalModules = $portalModules;
        }

        return $this->portalModules;
    }

    /**
     * Function to get list of Contact Related Modules LIst
     * @return <Array> list of Contact Related Modules <Vtiger_Module_Model>
     */
    public function getContactRelatedModulesList()
    {
        $contacModuleModel = Vtiger_Module_Model::getInstance('Contacts');
        $relationModules = Vtiger_Relation_Model::getAllRelations($contacModuleModel);
        $restrictedModules = ['ModComments', 'Potentials', 'PurchaseOrder', 'SalesOrder', 'Campaigns', 'Vendors'];
        $contactRelatedModules = [];
        foreach ($relationModules as $relationModuleModel) {
            $relatedModuleName = $relationModuleModel->get('relatedModuleName');
            if (!in_array($relatedModuleName, $restrictedModules)) {
                $relatedmoduleModel = Vtiger_Module_Model::getInstance($relatedModuleName);
                $contactRelatedModules[$relatedmoduleModel->getId()] = $relatedmoduleModel;
            }
        }

        return $contactRelatedModules;
    }

    /**
     * Function to save the details of Portal modules
     */
    public function save()
    {
        $db = PearDatabase::getInstance();
        $defaultAssignee = $this->get('defaultAssignee');
        $enableModules = $this->get('enableModules');
        $portalModulesInfo = $this->get('moduleSequence');
        $renewalPeriod = $this->get('support_notification');
        $announcement = $this->get('announcement');
        $shortcuts = $this->get('shortcuts');
        $moduleFieldsInfo = $this->get('moduleFieldsInfo');
        $relatedModuleList = $this->get('relatedModuleList');
        $charts = $this->get('charts');
        $widgets = $this->get('widgets');
        $recordsVisible = $this->get('recordsVisible');
        $recordPermissions = $this->get('recordPermissions');
        foreach ($enableModules as $moduleId => $visibility) {
            $disable = [getTabid('Accounts'), getTabid('Contacts')];
            if (in_array($moduleId, $disable)) {
                throw new Exception("Trying to access restricted module");
                exit;
            }
            $tabid = getTabid($moduleId);
            $db->pquery('INSERT INTO vtiger_customerportal_tabs(tabid,visible) VALUES(?,?) ON DUPLICATE KEY UPDATE visible = ?', [$tabid, $visibility, $visibility]);
        }

        $updateSequenceQuery = " UPDATE vtiger_customerportal_tabs SET sequence = ? WHERE tabid = ?";
        foreach ($portalModulesInfo as $tabId => $moduleDetails) {
            $db->pquery($updateSequenceQuery, [$moduleDetails['sequence'], $tabId]);
        }

        //Update the dashboard widgets, charts, announcement and support_notification details.
        $activeWidgets['widgets'] = $widgets;
        $dashboardWidgets = json_encode($activeWidgets);
        if ($dashboardWidgets) {
            $this->createSettingsRow();
            $db->pquery(
                'UPDATE vtiger_customerportal_settings SET default_assignee=?, support_notification=?, announcement=?, widgets=?',
                [$defaultAssignee, $renewalPeriod, $announcement, $dashboardWidgets]
            );
        }

        if ($this->has('uploadMaxSize')) {
            $this->saveUploadLimits((int)$this->get('uploadMaxSize'), (int)$this->get('uploadMaxFiles'), (string)$this->get('uploadExtensions'));
        }
        //Update module field info
        if (!empty($moduleFieldsInfo)) {
            foreach ($moduleFieldsInfo as $module => $fields) {
                $tabid = getTabid($module);
                $currentActiveFields = json_decode($fields, true);
                foreach ($currentActiveFields as $field => $status) {
                    if (!isFieldActive($module, $field)) {
                        $currentActiveFields[$field] = 0;
                    }
                }
                self::updateFields($tabid, json_encode($currentActiveFields));
            }
        }

        //Update related module info

        if (!empty($relatedModuleList)) {
            foreach ($relatedModuleList as $module => $info) {
                $tabid = getTabid($module);
                $db->pquery(
                    'INSERT INTO vtiger_customerportal_relatedmoduleinfo(tabid, relatedmodules) VALUES(?,?) ON DUPLICATE KEY UPDATE relatedmodules = ?',
                    [$tabid, $info, $info]
                );
            }
        }

        //Update record visiblity status

        if (!empty($recordsVisible)) {
            foreach ($recordsVisible as $module => $info) {
                $tabid = getTabid($module);
                if ($info == 'all') {
                    $db->pquery('UPDATE vtiger_customerportal_fields SET records_visible = ? WHERE tabid = ?', [1, $tabid]);
                } elseif ($info == 'onlymine') {
                    $db->pquery('UPDATE vtiger_customerportal_fields SET records_visible = ? WHERE tabid = ?', [0, $tabid]);
                }
            }
        }

        // clearing mem-cache for CustomerPortal
        Vtiger_Cache::delete('CustomerPortal', 'activeModules');
        Vtiger_Cache::delete('CustomerPortal', 'activeFields');

        //Update record permissions.
        if (!empty($recordPermissions)) {
            $updatedPermissions = [];
            foreach ($recordPermissions as $module => $permissionsArray) {
                $updatedPermissions['module'] = $module;
                foreach ($permissionsArray as $permissionKey => $permissionValues) {
                    if (is_array($permissionValues)) {
                        foreach ($permissionValues as $permissions => $value) {
                            $updatedPermissions[$permissions] = $value;
                        }
                    }
                }
            }
            $tabId = getTabid($updatedPermissions['module']);
            $db->pquery(
                'UPDATE vtiger_customerportal_tabs SET createrecord=?,editrecord=? WHERE tabid=?',
                [$updatedPermissions['create'], $updatedPermissions['edit'], getTabid($updatedPermissions['module'])]
            );
        }
    }

    public function getRelatedModules($sourceModule)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT relatedmodules FROM vtiger_customerportal_relatedmoduleinfo WHERE tabid = ? ', [getTabid($sourceModule)]);
        $relatedModules = [];
        if ($db->num_rows($result) > 0) {
            $row = $db->fetch_array($result);
            $relatedModules[$sourceModule] = json_decode(decode_html($row['relatedmodules']), true);
        }

        return $relatedModules;
    }

    public function getDashboardInfo()
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT * FROM vtiger_customerportal_settings', []);
        $noOfoRows = $db->num_rows($result);
        $dashboardInfo = [];
        if ($noOfoRows == 1) {
            while ($row = $db->fetch_array($result)) {
                $dashboardInfo['url'] = $row['url'];
                $dashboardInfo['default_assignee'] = $row['default_assignee'];
                $dashboardInfo['support_notification'] = $row['support_notification'];
                $dashboardInfo['announcement'] = $row['announcement'];
                $dashboardInfo['shortcuts'] = decode_html($row['shortcuts']);
                $dashboardInfo['widgets'] = decode_html($row['widgets']);
            }
            $currentWidgets = json_decode($dashboardInfo['widgets'], true);
            $dashboardInfo['widgets'] = json_encode($currentWidgets);
            $this->set('dashboardInfo', $dashboardInfo);
        }

        return $this;
    }

    public function getSelectedFields($tabId)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT fieldinfo FROM vtiger_customerportal_fields WHERE tabid = ?', [$tabId]);
        if ($db->num_rows($result) > 0) {
            $fieldInfo = $db->query_result($result, 0, 'fieldinfo');
        }

        return $fieldInfo;
    }

    public static function updateFields($tabId, $fieldJson)
    {
        $db = PearDatabase::getInstance();
        $db->pquery('INSERT INTO vtiger_customerportal_fields(tabid, fieldinfo) VALUES(?,?) ON DUPLICATE KEY UPDATE fieldinfo = ?', [$tabId, $fieldJson, $fieldJson]);
    }

    public function getRecordVisiblity($tabId)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT records_visible FROM vtiger_customerportal_fields WHERE tabid= ?', [$tabId]);
        if ($db->num_rows($result)) {
            $visibilityResult = $db->query_result($result, 0, 'records_visible');
            $visibilityInfo = [];
            if ($visibilityResult == 0) {
                $visibilityInfo['onlymine'] = 1;
                $visibilityInfo['all'] = 0;
                $visibilityInfo['onlypublished'] = 0;
            } elseif ($visibilityResult == 1) {
                $visibilityInfo['all'] = 1;
                $visibilityInfo['onlymine'] = 0;
                $visibilityInfo['onlypublished'] = 0;
            } elseif ($visibilityResult == 2) {
                $visibilityInfo['all'] = 0;
                $visibilityInfo['onlymine'] = 0;
                $visibilityInfo['onlypublished'] = 1;
            }
        }

        return $visibilityInfo;
    }

    public function getRecordPermissions($tabid)
    {
        $db = PearDatabase::getInstance();
        $permissionResult = $db->pquery('SELECT createrecord,editrecord FROM vtiger_customerportal_tabs WHERE tabid=?', [$tabid]);
        if ($db->num_rows($permissionResult)) {
            $createPermission = $db->query_result($permissionResult, 0, 'createrecord');
            $editPermission = $db->query_result($permissionResult, 0, 'editrecord');
            $permissionInfo = [];
            $permissionInfo['create'] = $createPermission;
            $permissionInfo['edit'] = $editPermission;
        }

        return $permissionInfo;
    }

    //Function to check if the field is editable on Portal depending on its
    //module field name and wether it is editable in CRM or No.,

    public static function isFieldCustomerPortalEditable($crmStatus, $value, $module)
    {
        $isFieldEditable = 0;
        if ($crmStatus && $value->name !== 'assigned_user_id' && $value->name !== 'contact_id') {
            $isFieldEditable = 1;
            switch ($module) {
                case 'HelpDesk'    :
                    if (in_array($value->name, ['contact_id', 'parent_id'])) {
                        $isFieldEditable = 0;
                    }
                    break;
                case 'Assets'    :
                    if (in_array($value->name, ['account', 'contact', 'datesold', 'serialnumber'])) {
                        $isFieldEditable = 0;
                    }
                    break;
            }
        }

        return $isFieldEditable;
    }
}