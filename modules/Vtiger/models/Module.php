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

vimport('~~/vtlib/Vtiger/Module.php');

/**
 * Vtiger Module Model Class
 */
#[AllowDynamicProperties]
class Vtiger_Module_Model extends Vtiger_Module implements Core_ModuleModel_Interface
{
    /**
     * Modules centrally excluded from quick and global search.
     */
    protected const QUICK_SEARCH_DISABLED_MODULES = [
        'EmailTemplates',
        'LayoutEditor',
        'Reminder',
    ];

    protected string $fontIcon = '';
    protected $blocks = false;
    protected $nameFields = false;
    protected $moduleMeta = false;
    protected $fields = false;
    protected $relations = null;
    public $summaryFields;
    public $headerFields;
    public $relationListViewFields;
    public $directRelatedFieldName;

    /**
     * Function to get the Module/Tab id
     * @return <Number>
     */
    public function getId()
    {
        return $this->id;
    }

    public function getName()
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getLabel(): string
    {
        return vtranslate($this->label, $this->name);
    }

    /**
     * Function to check whether the module is an entity type module or not
     * @return <Boolean> true/false
     */
    public function isEntityModule()
    {
        return ($this->isentitytype == '1') ? true : false;
    }

    /**
     * Function to check whether the module is enabled for quick create
     * @return <Boolean> - true/false
     */
    public function isQuickCreateSupported()
    {
        return $this->isEntityModule();
    }

    /**
     * Function to check whether the module is summary view supported
     * @return <Boolean> - true/false
     */
    public function isSummaryViewSupported()
    {
        return true;
    }

    /**
     * @return bool
     */
    public function isShowMapSupported(): bool
    {
        return false;
    }

    /**
     * Function to get singluar label key
     * @return <String> - Singular module label key
     */
    public function getSingularLabelKey()
    {
        return 'SINGLE_' . $this->get('name');
    }

    /**
     * Function to get the value of a given property
     *
     * @param <String> $propertyName
     *
     * @return <Object>
     * @throws Exception
     */
    public function get($propertyName)
    {
        if (property_exists($this, $propertyName)) {
            return $this->$propertyName;
        }
        throw new Exception($propertyName . ' doest not exists in class ' . get_class($this));
    }

    /**
     * Function to set the value of a given property
     *
     * @param <String> $propertyName
     * @param <Object> $propertyValue
     *
     * @return Vtiger_Module_Model instance
     */
    public function set($propertyName, $propertyValue)
    {
        $this->$propertyName = $propertyValue;

        return $this;
    }

    /**
     * Function checks if the module is Active
     * @return <Boolean>
     */
    public function isActive()
    {
        return in_array($this->get('presence'), [0, 2]);
    }

    /**
     * Function checks if the module is enabled for tracking changes
     * @return <Boolean>
     */
    public function isTrackingEnabled()
    {
        require_once 'modules/ModTracker/ModTracker.php';
        $trackingEnabled = ModTracker::isTrackingEnabledForModule($this->getName());

        return ($this->isActive() && $trackingEnabled);
    }

    /**
     * Function checks if comment is enabled
     * @return boolean
     */
    public function isCommentEnabled()
    {
        $enabled = false;
        $db = PearDatabase::getInstance();
        $commentsModuleModel = Vtiger_Module_Model::getInstance('ModComments');
        if ($commentsModuleModel && $commentsModuleModel->isActive()) {
            $relatedToFieldResult = $db->pquery(
                'SELECT fieldid FROM vtiger_field WHERE fieldname = ? AND tabid = ?',
                ['related_to', $commentsModuleModel->getId()]
            );
            $fieldId = $db->query_result($relatedToFieldResult, 0, 'fieldid');
            if (!empty($fieldId)) {
                $relatedModuleResult = $db->pquery('SELECT relmodule FROM vtiger_fieldmodulerel WHERE fieldid = ?', [$fieldId]);
                $rows = $db->num_rows($relatedModuleResult);

                for ($i = 0; $i < $rows; $i++) {
                    $relatedModule = $db->query_result($relatedModuleResult, $i, 'relmodule');
                    if ($this->getName() == $relatedModule) {
                        $enabled = true;
                    }
                }
            }
        } else {
            $enabled = false;
        }

        return $enabled;
    }

    public function isQuickPreviewEnabled()
    {
        $enabled = false;
        if ($this->isSummaryViewSupported()) {
            $enabled = true;
        }

        return $enabled;
    }

    /**
     * Function to save a given record model of the current module
     *
     * @param Vtiger_Record_Model $recordModel
     */
    public function saveRecord(Vtiger_Record_Model $recordModel)
    {
        $moduleName = $this->get('name');
        $focus = $recordModel->getEntity();
        $fields = $focus->column_fields;
        foreach ($fields as $fieldName => $fieldValue) {
            $fieldValue = $recordModel->get($fieldName);
            if (is_array($fieldValue)) {
                $focus->column_fields[$fieldName] = $fieldValue;
            } elseif ($fieldValue !== null) {
                /*
                 * for ajax edit, in Vtiger_SaveAjax_Action we are setting relatedContact to
                 * the record model which is an object
                 * Note : decode_html expects only strings
                 */
                $value = is_string($fieldValue) ? decode_html($fieldValue) : $fieldValue;
                $focus->column_fields[$fieldName] = $value;
            }
        }
        $focus->mode = $recordModel->get('mode');
        $focus->id = $recordModel->getId();
        $focus->save($moduleName);

        return $recordModel->setId($focus->id);
    }

    /**
     * Function to delete a given record model of the current module
     *
     * @param Vtiger_Record_Model $recordModel
     */
    public function deleteRecord(Vtiger_Record_Model $recordModel)
    {
        $moduleName = $this->get('name');
        $focus = CRMEntity::getInstance($moduleName);
        $focus->trash($moduleName, $recordModel->getId());
        if (method_exists($focus, 'transferRelatedRecords')) {
            if ($recordModel->get('transferRecordIDs')) {
                $focus->transferRelatedRecords($moduleName, $recordModel->get('transferRecordIDs'), $recordModel->getId());
            }
        }
    }

    /**
     * Function to get the module meta information
     *
     * @param <type> $userModel - user model
     */
    public function getModuleMeta($userModel = false)
    {
        if (empty($this->moduleMeta)) {
            if (empty($userModel)) {
                $userModel = Users_Record_Model::getCurrentUserModel();
            }
            $this->moduleMeta = Vtiger_ModuleMeta_Model::getInstance($this->get('name'), $userModel);
        }

        return $this->moduleMeta;
    }

    //Note : This api is using only in RelationListview - for getting columnfields of Related Module
    //Need to review........

    /**
     * Function to get the module field mapping
     * @return <array>
     */
    public function getColumnFieldMapping()
    {
        $moduleMeta = $this->getModuleMeta();
        $meta = $moduleMeta->getMeta();
        $fieldColumnMapping = $meta->getFieldColumnMapping();

        return array_flip($fieldColumnMapping);
    }

    /**
     * Function to get the ListView Component Name
     * @return string
     */
    public function getListViewName()
    {
        return 'List';
    }

    /**
     * Function to get the DetailView Component Name
     * @return string
     */
    public function getDetailViewName()
    {
        return 'Detail';
    }

    /**
     * Function to get the EditView Component Name
     * @return string
     */
    public function getEditViewName()
    {
        return 'Edit';
    }

    /**
     * Function to get the DuplicateView Component Name
     * @return string
     */
    public function getDuplicateViewName()
    {
        return 'Edit';
    }

    /**
     * Function to get the Delete Action Component Name
     * @return string
     */
    public function getDeleteActionName()
    {
        return 'Delete';
    }

    /**
     * Function to get the Default View Component Name
     * @return string
     */
    public function getDefaultViewName()
    {
        return 'List';
    }

    /**
     * Function to get the url for default view of the module
     * @return <string> - url
     */
    public function getDefaultUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=' . $this->getDefaultViewName();
    }

    /**
     * Function to get the url for list view of the module
     * @return <string> - url
     */
    public function getListViewUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=' . $this->getListViewName();
    }

    /**
     * Function returns the All filter for the module
     * @return <Int> custom filter id
     */
    public function getAllFilterCvidForModule()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery(
            "SELECT cvid FROM vtiger_customview WHERE viewname = 'All' AND entitytype = ?",
            [$this->getName()]
        );
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'cvid');
        }

        return false;
    }

    /**
     * URL of the records list that custom views (filters), tags and the redirect after saving a view belong to.
     * Unlike getListViewUrl() it always points to the list, even for modules whose list URL is replaced by another
     * default view (e.g. the Appointments calendar).
     */
    public function getFilterListViewUrl(): string
    {
        return $this->getListViewUrl();
    }

    /**
     * Function to get listview url with all filter
     * @return <string> URL
     */
    public function getListViewUrlWithAllFilter()
    {
        return $this->getListViewUrl() . '&viewname=' . $this->getAllFilterCvidForModule();
    }

    /**
     * Function to get the url for the Create Record view of the module
     * @return <String> - url
     */
    public function getCreateRecordUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=' . $this->getEditViewName();
    }

    /**
     * Function to get the url for the Create Record view of the module
     * @return <String> - url
     */
    public function getQuickCreateUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=QuickCreateAjax';
    }

    /**
     * Function to get the url for the Import action of the module
     * @return <String> - url
     */
    public function getImportUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=Import';
    }

    /**
     * Function to get the url for the Export action of the module
     * @return <String> - url
     */
    public function getExportUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=Export';
    }

    /**
     * Function to get the url for the Find Duplicates action of the module
     * @return <String> - url
     */
    public function getFindDuplicatesUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=FindDuplicates';
    }

    /**
     * Function to get the url to view Dashboard for the module
     * @return <String> - url
     */
    public function getDashBoardUrl()
    {
        return 'index.php?module=' . $this->get('name') . '&view=DashBoard';
    }

    /**
     * Function to get the url to view Details for the module
     * @return <String> - url
     */
    public function getDetailViewUrl($id)
    {
        return 'index.php?module=' . $this->get('name') . '&view=' . $this->getDetailViewName() . '&record=' . $id;
    }

    /**
     * Function to get a Vtiger Record Model instance from an array of key-value mapping
     *
     * @param <Array> $valueArray
     *
     * @return Vtiger_Record_Model or Module Specific Record Model instance
     */
    public function getRecordFromArray($valueArray, $rawData = false)
    {
        $modelClassName = Vtiger_Loader::getComponentClassName('Model', 'Record', $this->get('name'));
        $recordInstance = new $modelClassName();

        return $recordInstance->setData($valueArray)->setModuleFromInstance($this)->setRawData($rawData);
    }

    /**
     * Function returns all the blocks for the module
     * @return <Array of Vtiger_Block_Model> - list of block models
     */
    public function getBlocks()
    {
        if (empty($this->blocks)) {
            $blocksList = [];
            $moduleBlocks = Vtiger_Block_Model::getAllForModule($this);
            foreach ($moduleBlocks as $block) {
                $blocksList[$block->get('label')] = $block;
            }
            $this->blocks = $blocksList;
        }

        return $this->blocks;
    }

    /**
     * Function that returns all the fields for the module
     * @return <Array of Vtiger_Field_Model> - list of field models
     */
    public function getFields($blockInstance = false)
    {
        if (empty($this->fields)) {
            $moduleBlockFields = Vtiger_Field_Model::getAllForModule($this);
            $this->fields = [];
            foreach ($moduleBlockFields as $moduleFields) {
                foreach ($moduleFields as $moduleField) {
                    $block = $moduleField->get('block');
                    if (empty($block)) {
                        continue;
                    }
                    $this->fields[$moduleField->get('name')] = $moduleField;
                }
            }
        }

        return $this->fields;
    }

    /**
     * Function gives fields based on the type
     *
     * @param <String> $type - field type
     *
     * @return <Array of Vtiger_Field_Model> - list of field models
     */
    public function getFieldsByType($type)
    {
        if (!is_array($type)) {
            $type = [$type];
        }
        $fields = $this->getFields();
        $fieldList = [];
        foreach ($fields as $field) {
            $fieldType = $field->getFieldDataType();
            if (in_array($fieldType, $type)) {
                $fieldList[$field->getName()] = $field;
            }
        }

        return $fieldList;
    }

    /**
     * Function gives fields based on the type
     * @return <Vtiger_Field_Model> with field label as key
     */
    public function getFieldsByLabel()
    {
        $fields = $this->getFields();
        $fieldList = [];
        foreach ($fields as $field) {
            $fieldLabel = $field->get('label');
            $fieldList[$fieldLabel] = $field;
        }

        return $fieldList;
    }

    /**
     * Function gives fields based on the fieldid
     * @return <Vtiger_Field_Model> with field id as key
     */
    public function getFieldsById()
    {
        $fields = $this->getFields();
        $fieldList = [];
        foreach ($fields as $field) {
            $fieldId = $field->getId();
            $fieldList[$fieldId] = $field;
        }

        return $fieldList;
    }

    /**
     * Function returns all the relation models
     * @return <Array of Vtiger_Relation_Model>
     */
    public function getRelations()
    {
        if (empty($this->relations)) {
            return Vtiger_Relation_Model::getAllRelations($this);
        }

        return $this->relations;
    }

    /**
     * Function that returns all the quickcreate fields for the module
     * @return <Array of Vtiger_Field_Model> - list of field models
     */
    public function getQuickCreateFields(): array
    {
        $sequences = [];
        $blocksList = $this->getBlocks();
        $quickCreateFieldList = [];

        foreach ($blocksList as $blockName => $blockModel) {
            $fieldList = $blockModel->getFields();
            foreach ($fieldList as $fieldName => $fieldModel) {
                if ($fieldModel->isQuickCreateEnabled() && $fieldModel->isEditable()) {
                    $quickCreateFieldList[$fieldName] = $fieldModel;

                    if ($fieldModel->get('quicksequence')) {
                        $sequences[$fieldModel->get('quicksequence')] = $fieldModel->get('name');
                    }
                }
            }
        }

        ksort($sequences);

        $sequences = array_filter($sequences);

        return array_merge(array_flip($sequences), $quickCreateFieldList);
    }

    /**
     * Function to get the field mode
     *
     * @param <String> $fieldName - field name
     *
     * @return <Vtiger_Field_Model>
     */
    public function getField($fieldName)
    {
        return Vtiger_Field_Model::getInstance($fieldName, $this);
    }

    /**
     * Function to get the field by column name.
     *
     * @param <String> $columnName - column name
     *
     * @return <Vtiger_Field_Model>
     */
    public function getFieldByColumn($columnName)
    {
        $fields = $this->getFields();
        if ($fields) {
            foreach ($fields as $field) {
                if ($field->get('column') == $columnName) {
                    return $field;
                }
            }
        }

        return null;
    }

    /**
     * Function to retrieve name fields of a module
     * @return <array> - array which contains fields which together construct name fields
     */
    public function getNameFields()
    {
        $nameFieldObject = Vtiger_Cache::get('EntityField', $this->getName());

        if ($nameFieldObject && $nameFieldObject->fieldname) {
            $this->nameFields = explode(',', $nameFieldObject->fieldname);
        } else {
            $fieldNames = [];
            $adb = PearDatabase::getInstance();
            $result = $adb->pquery('SELECT fieldname, tablename, entityidfield FROM vtiger_entityname WHERE tabid = ?', [$this->getId()]);
            $this->nameFields = [];

            if ($result && $adb->num_rows($result)) {
                $fieldNames = $adb->query_result($result, 0, 'fieldname');
                $this->nameFields = explode(',', $fieldNames);
            }

            $entityObj = new stdClass();
            $entityObj->basetable = $adb->query_result($result, 0, 'tablename');
            $entityObj->basetableid = $adb->query_result($result, 0, 'entityidfield');
            $entityObj->fieldname = $fieldNames;
            Vtiger_Cache::set('EntityField', $this->getName(), $entityObj);
        }

        return $this->nameFields;
    }

    /**
     * Function to get the list of recently visisted records
     *
     * @param <Number> $limit
     *
     * @return <Array> - List of Vtiger_Record_Model or Module Specific Record Model instances
     */
    public function getRecentRecords($limit = 10)
    {
        $db = PearDatabase::getInstance();

        $currentUserModel = Users_Record_Model::getCurrentUserModel();
        $deletedCondition = $this->getDeletedRecordCondition();
        $nonAdminQuery = Users_Privileges_Model::getNonAdminAccessControlQuery($this->getName());
        $query = 'SELECT * FROM vtiger_crmentity ' . $nonAdminQuery . ' WHERE setype=? AND ' . $deletedCondition . ' AND modifiedby = ? ORDER BY modifiedtime DESC LIMIT ?';
        $params = [$this->getName(), $currentUserModel->id, $limit];
        $result = $db->pquery($query, $params);
        $noOfRows = $db->num_rows($result);

        $recentRecords = [];
        for ($i = 0; $i < $noOfRows; ++$i) {
            $row = $db->query_result_rowdata($result, $i);
            $row['id'] = $row['crmid'];
            $recentRecords[$row['id']] = $this->getRecordFromArray($row);
        }

        return $recentRecords;
    }

    /**
     * Function that returns deleted records condition
     * @return <String>
     */
    public function getDeletedRecordCondition()
    {
        return 'vtiger_crmentity.deleted = 0';
    }

    /**
     * Funtion that returns fields that will be showed in the record selection popup
     * @return <Array of fields>
     */
    public function getPopupFields()
    {
        $popupSettingsModel = Settings_LayoutEditor_PopupSettings_Model::getInstance();
        $popupSettingsModel->set('moduleName', $this->getName());
        $settings = $popupSettingsModel->getSettings();
        $moduleFields = $this->getFields();
        $columns = array_values(array_filter((array)$settings['columnslist'], function ($fieldName) use ($moduleFields) {
            return is_string($fieldName) && isset($moduleFields[$fieldName]);
        }));

        if (empty($columns)) {
            return $this->getNameFields();
        }

        return $columns;
    }

    /**
     * Function that returns related list header fields that will be showed in the Related List View
     * @return <Array> returns related fields list.
     */
    public function getRelatedListFields()
    {
        $popupSettingsModel = Settings_LayoutEditor_RelatedListSettings_Model::getInstance();
        $popupSettingsModel->set('moduleName', $this->getName());
        $settings = $popupSettingsModel->getSettings();

        if (empty($settings['columnslist'])) {
            return $this->getNameFields();
        }

        return $settings['columnslist'];
    }

    /**
     * Get field models based on the Related List Settings saved in df_relatedlistsettings.
     * Returns an empty array when no settings have been configured for this module yet.
     *
     * @return array<string, Vtiger_Field_Model>  fieldName => fieldModel, in saved order
     */
    public function getRelatedListSettingsFields(): array
    {
        $popupSettingsModel = Settings_LayoutEditor_RelatedListSettings_Model::getInstance();
        $popupSettingsModel->set('moduleName', $this->getName());
        $settings = $popupSettingsModel->getSettings();

        if (empty($settings['columnslist'])) {
            return [];
        }

        $fields = [];

        foreach ($settings['columnslist'] as $fieldName) {
            $fieldModel = $this->getField($fieldName);

            if ($fieldModel) {
                $fields[$fieldName] = $fieldModel;
            }
        }

        return $fields;
    }

    public function getConfigureRelatedListFields()
    {
        $nameFields = $this->getNameFields();
        $settingsFields = $this->getRelatedListSettingsFields();
        $relatedListFields = [];

        if (empty($settingsFields)) {
            // No settings saved – fall back to name fields only
            foreach ($nameFields as $fieldName) {
                $fieldModel = $this->getFieldByColumn($fieldName);

                if ($fieldModel) {
                    $relatedListFields[$fieldModel->get('column')] = $fieldModel->get('name');
                }
            }

            return $relatedListFields;
        }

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
            foreach ($settingsFields as $fieldModel) {
                $relatedListFields[$fieldModel->get('column')] = $fieldModel->get('name');
            }

            return $relatedListFields;
        }

        // No name field in settings – prepend name fields, then append settings fields
        foreach ($nameFields as $fieldName) {
            $fieldModel = $this->getFieldByColumn($fieldName);

            if ($fieldModel && (!isset($relatedListFields[$fieldModel->get('column')]) || !$relatedListFields[$fieldModel->get('column')])) {
                $relatedListFields[$fieldModel->get('column')] = $fieldModel->get('name');
            }
        }

        foreach ($settingsFields as $fieldModel) {
            $relatedListFields[$fieldModel->get('column')] = $fieldModel->get('name');
        }

        return $relatedListFields;
    }

    public function isWorkflowSupported()
    {
        vimport('~~modules/com_vtiger_workflow/VTWorkflowUtils.php');
        if ($this->isEntityModule() && VTWorkflowUtils::checkModuleWorkflow($this->getName())) {
            return true;
        }

        return false;
    }

    /**
     * Function checks if a module has module sequence numbering
     * @return boolean
     */
    public function hasSequenceNumberField()
    {
        if (!empty($this->fields)) {
            $fieldList = $this->getFields();
            foreach ($fieldList as $fieldName => $fieldModel) {
                if ($fieldModel->get('uitype') === '4') {
                    return true;
                }
            }
        } else {
            $db = PearDatabase::getInstance();
            $query = 'SELECT 1 FROM vtiger_field WHERE uitype=4 and tabid=?';
            $params = [(int)$this->getId()];
            $result = $db->pquery($query, $params);

            return $db->num_rows($result) > 0 ? true : false;
        }

        return false;
    }

    /**
     * Static Function to get the instance of Vtiger Module Model for the given id or name
     *
     * @param mixed id or name of the module
     */
    public static function getInstance($value)
    {
        $instance = false;
        $moduleObject = parent::getInstance($value);
        if ($moduleObject) {
            $instance = self::getInstanceFromModuleObject($moduleObject);
        }

        return $instance;
    }

    /**
     * Function to get the instance of Vtiger Module Model from a given Vtiger_Module object
     *
     * @param Vtiger_Module $moduleObj
     *
     * @return Vtiger_Module_Model instance
     */
    public static function getInstanceFromModuleObject(Vtiger_Module $moduleObj)
    {
        $objectProperties = get_object_vars($moduleObj);
        $modelClassName = Vtiger_Loader::getComponentClassName('Model', 'Module', $objectProperties['name']);
        $moduleModel = new $modelClassName();
        foreach ($objectProperties as $properName => $propertyValue) {
            $moduleModel->$properName = $propertyValue;
        }

        return $moduleModel;
    }

    /**
     * Function to get the instance of Vtiger Module Model from a given list of key-value mapping
     *
     * @param <Array> $valueArray
     *
     * @return Vtiger_Module_Model instance
     */
    public static function getInstanceFromArray($valueArray)
    {
        $modelClassName = Vtiger_Loader::getComponentClassName('Model', 'Module', $valueArray['name']);
        $instance = new $modelClassName();
        $instance->initialize($valueArray);

        return $instance;
    }

    /**
     * Function to get all modules from CRM
     *
     * @param <array> $presence
     * @param <array> $restrictedModulesList
     *
     * @return <array> List of module models <Vtiger_Module_Model>
     */
    public static function getAll($presence = [], $restrictedModulesList = [], $sequenced = false)
    {
        $db = PearDatabase::getInstance();
        self::preModuleInitialize2();
        $cacheKey = 'modules';
        if (!$presence) {
            $moduleModels = Vtiger_Cache::get('vtiger', $cacheKey);
        } else {
            $cacheKey = 'modules_' . implode("_", $presence);
            $moduleModels = Vtiger_Cache::get('vtiger', $cacheKey);
        }

        if (!$moduleModels) {
            $moduleModels = [];

            $query = 'SELECT * FROM vtiger_tab';
            $params = [];
            if ($presence) {
                $query .= ' WHERE presence IN (' . generateQuestionMarks($presence) . ')';
                array_push($params, $presence);
            }

            $result = $db->pquery($query, $params);
            $noOfModules = $db->num_rows($result);
            for ($i = 0; $i < $noOfModules; ++$i) {
                $row = $db->query_result_rowdata($result, $i);
                $moduleModels[$row['tabid']] = self::getInstanceFromArray($row);
                Vtiger_Cache::set('module', $row['tabid'], $moduleModels[$row['tabid']]);
                Vtiger_Cache::set('module', $row['name'], $moduleModels[$row['tabid']]);
            }
            if (!$presence) {
                Vtiger_Cache::set('vtiger', $cacheKey, $moduleModels);
            } else {
                Vtiger_Cache::set('vtiger', $cacheKey, $moduleModels);
            }
        }

        if ($presence && $moduleModels) {
            foreach ($moduleModels as $key => $moduleModel) {
                if (!in_array($moduleModel->get('presence'), $presence)) {
                    unset($moduleModels[$key]);
                }
            }
        }

        if ($restrictedModulesList && $moduleModels) {
            foreach ($moduleModels as $key => $moduleModel) {
                if (in_array($moduleModel->getName(), $restrictedModulesList)) {
                    unset($moduleModels[$key]);
                }
            }
        }

        return $moduleModels;
    }

    public static function getEntityModules()
    {
        self::preModuleInitialize2();
        $moduleModels = Vtiger_Cache::get('vtiger', 'EntityModules');
        if (!$moduleModels) {
            $presence = [0, 2];
            $moduleModels = self::getAll($presence);
            $restrictedModules = ['Integration', 'Dashboard'];
            foreach ($moduleModels as $key => $moduleModel) {
                if (in_array($moduleModel->getName(), $restrictedModules) || $moduleModel->get('isentitytype') != 1) {
                    unset($moduleModels[$key]);
                }
            }
            Vtiger_Cache::set('vtiger', 'EntityModules', $moduleModels);
        }

        return $moduleModels;
    }

    /**
     * Function to get the list of all searchable modules
     * @return <Array> - List of Vtiger_Module_Model instances
     */
    public static function getSearchableModules()
    {
        $userPrivModel = Users_Privileges_Model::getCurrentUserPrivilegesModel();

        $entityModules = self::getEntityModules();

        $searchableModules = [];
        foreach ($entityModules as $tabid => $moduleModel) {
            $moduleName = $moduleModel->getName();

            if ($moduleName === 'Users') {
                continue;
            }
            if ($userPrivModel->hasModuleActionPermission($moduleModel->getId(), 'DetailView')) {
                $searchableModules[$moduleName] = $moduleModel;
            }
        }

        return $searchableModules;
    }

    protected static function preModuleInitialize2()
    {
        if (!Vtiger_Cache::get('EntityField', 'all')) {
            $db = PearDatabase::getInstance();
            // Initialize meta information - to speed up instance creation (Vtiger_ModuleBasic::initialize2)
            $result = $db->pquery('SELECT modulename,tablename,entityidfield,fieldname FROM vtiger_entityname', []);

            for ($index = 0, $len = $db->num_rows($result); $index < $len; ++$index) {
                $fieldNames = $db->query_result($result, $index, 'fieldname');
                $modulename = $db->query_result($result, $index, 'modulename');
                //added to handle entity names for these two modules
                //@Note: need to move these to database
                switch ($modulename) {
                    case 'HelpDesk':
                        $fieldNames = 'ticket_title';
                        break;
                    case 'Documents':
                        $fieldNames = 'notes_title';
                        break;
                }
                $entiyObj = new stdClass();
                $entiyObj->basetable = $db->query_result($result, $index, 'tablename');
                $entiyObj->basetableid = $db->query_result($result, $index, 'entityidfield');
                $entiyObj->fieldname = $fieldNames;

                Vtiger_Cache::set('EntityField', $modulename, $entiyObj);
                Vtiger_Cache::set('EntityField', 'all', true);
            }
        }
    }

    public static function getPicklistSupportedModules()
    {
        vimport('~~/modules/PickList/PickListUtils.php');
        $modules = getPickListModules();
        $modulesModelsList = [];
        foreach ($modules as $moduleLabel => $moduleName) {
            $instance = new self();
            $instance->name = $moduleName;
            $instance->label = $moduleLabel;
            $modulesModelsList[] = $instance;
        }

        return $modulesModelsList;
    }

    public static function getCleanInstance($moduleName)
    {
        $modelClassName = Vtiger_Loader::getComponentClassName('Model', 'Module', $moduleName);
        $instance = new $modelClassName();
        $instance->name = $moduleName;

        return $instance;
    }

    /**
     * Function to get the Quick Links for the module
     *
     * @param <Array> $linkParams
     *
     * @return <Array> List of Vtiger_Link_Model instances
     */
    public function getSideBarLinks($linkParams)
    {
        $linkTypes = ['SIDEBARLINK', 'SIDEBARWIDGET'];
        $links = Vtiger_Link_Model::getAllByType($this->getId(), $linkTypes, $linkParams);

        $quickLinks = [
            [
                'linktype'  => 'SIDEBARLINK',
                'linklabel' => 'LBL_RECORDS_LIST',
                'linkurl'   => $this->getListViewUrl(),
                'linkicon'  => '',
            ],
        ];
        foreach ($quickLinks as $quickLink) {
            $links['SIDEBARLINK'][] = Vtiger_Link_Model::getInstanceFromValues($quickLink);
        }

        $quickWidgets = [
            [
                'linktype'  => 'SIDEBARWIDGET',
                'linklabel' => 'LBL_RECENTLY_MODIFIED',
                'linkurl'   => 'module=' . $this->get('name') . '&view=IndexAjax&mode=showActiveRecords',
                'linkicon'  => '',
            ],
        ];
        foreach ($quickWidgets as $quickWidget) {
            $links['SIDEBARWIDGET'][] = Vtiger_Link_Model::getInstanceFromValues($quickWidget);
        }

        return $links;
    }

    /**
     * Function returns export query - deprecated
     *
     * @param <String> $where
     *
     * @return <String> export query
     */
    public function getExportQuery($focus, $where)
    {
        if (!$focus) {
            $focus = CRMEntity::getInstance($this->getName());
        }
        $query = $focus->create_export_query($where);

        return $query;
    }

    /**
     * Function returns the default custom filter for the module
     * @return <Int> custom filter id
     */
    public function getDefaultCustomFilter()
    {
        $db = PearDatabase::getInstance();

        $result = $db->pquery(
            "SELECT cvid FROM vtiger_customview WHERE setdefault = 1 AND entitytype = ?",
            [$this->getName()]
        );
        if ($db->num_rows($result)) {
            return $db->query_result($result, 0, 'cvid');
        }

        return false;
    }

    /**
     * Function returns latest comments for the module
     *
     * @param <Vtiger_Paging_Model> $pagingModel
     *
     * @return <Array>
     */
    public function getComments($pagingModel, $user, $dateFilter = '')
    {
        $comments = [];
        if (!$this->isCommentEnabled()) {
            return $comments;
        }
        //TODO: need to handle security and performance
        $db = PearDatabase::getInstance();
        $params = [$this->getName()];
        $sql = 'SELECT vtiger_modcomments.*,vtiger_crmentity.createdtime AS createdtime,vtiger_crmentity.assigned_user_id AS assigned_user_id 
				FROM vtiger_modcomments INNER JOIN vtiger_crmentity ON vtiger_modcomments.modcommentsid = vtiger_crmentity.crmid 
				AND vtiger_crmentity.deleted = 0 
				INNER JOIN vtiger_crmentity crmentity2 ON vtiger_modcomments.related_to = crmentity2.crmid 
				AND crmentity2.deleted = 0 AND crmentity2.setype = ? 
				INNER JOIN vtiger_modtracker_basic ON vtiger_modtracker_basic.crmid = vtiger_crmentity.crmid';

        $currentUser = Users_Record_Model::getCurrentUserModel();
        if ($user === 'all') {
            if (!$currentUser->isAdminUser()) {
                $nonAdminAccessQuery = Users_Privileges_Model::getNonAdminAccessControlQuery('ModComments');
                $sql .= $nonAdminAccessQuery;
                $accessibleUsers = array_keys($currentUser->getAccessibleUsers());
                $sql .= ' AND userid IN(' . generateQuestionMarks($accessibleUsers) . ')';
                $params = array_merge($params, $accessibleUsers);
            }
        } else {
            $sql .= ' AND userid = ?';
            $params[] = $user;
        }
        //handling date filter for history widget in home page
        if (!empty($dateFilter)) {
            $sql .= ' AND vtiger_modtracker_basic.changedon BETWEEN ? AND ? ';
            $params[] = $dateFilter['start'];
            $params[] = $dateFilter['end'];
        }

        $sql .= ' ORDER BY vtiger_crmentity.createdtime DESC LIMIT ?, ?';
        $params[] = $pagingModel->getStartIndex();
        $params[] = $pagingModel->getPageLimit();
        $result = $db->pquery($sql, $params);

        $noOfRows = $db->num_rows($result);
        //setting up the count of records before checking permissions in history
        $pagingModel->set('historycount', $noOfRows);
        for ($i = 0; $i < $noOfRows; $i++) {
            $row = $db->query_result_rowdata($result, $i);
            $commentModel = Vtiger_Record_Model::getCleanInstance('ModComments');
            $commentModel->setData($row);
            $comments[] = $commentModel;
        }

        return $comments;
    }

    /**
     * Function returns comments and recent activities across module
     *
     * @param <Vtiger_Paging_Model> $pagingModel
     * @param <String>              $type - comments, updates or all
     *
     * @return <Array>
     */
    public function getHistory($pagingModel, $type = '', $userId = '', $dateFilter = '')
    {
        if (empty($userId)) {
            $userId = 'all';
        }
        if (empty($type)) {
            $type = 'all';
        }

        //TODO: need to handle security
        $comments = [];
        if ($type == 'all' || $type == 'comments') {
            $modCommentsModel = Vtiger_Module_Model::getInstance('ModComments');
            if ($modCommentsModel->isPermitted('DetailView')) {
                $comments = $this->getComments($pagingModel, $userId, $dateFilter);
            }
            if ($type == 'comments') {
                return $comments;
            }
        }

        $db = PearDatabase::getInstance();
        $sql = 'SELECT vtiger_modtracker_basic.*
								FROM vtiger_modtracker_basic
								INNER JOIN vtiger_crmentity ON vtiger_modtracker_basic.crmid = vtiger_crmentity.crmid
								AND module = ?';
        $sql .= $this->getHistoryDuplicateRelationExclusionQuery();

        $currentUser = Users_Record_Model::getCurrentUserModel();
        $params = [$this->getName()];

        if ($userId === 'all') {
            if (!$currentUser->isAdminUser()) {
                $accessibleUsers = array_keys($currentUser->getAccessibleUsers());
                $sql .= ' AND whodid IN (' . generateQuestionMarks($accessibleUsers) . ')';
                $params = array_merge($params, $accessibleUsers);
            }
        } else {
            $sql .= ' AND whodid = ?';
            $params[] = $userId;
        }
        //handling date filter for history widget in home page
        if (!empty($dateFilter)) {
            $sql .= ' AND vtiger_modtracker_basic.changedon BETWEEN ? AND ? ';
            $params[] = $dateFilter['start'];
            $params[] = $dateFilter['end'];
        }

        $sql .= ' ORDER BY vtiger_modtracker_basic.id DESC LIMIT ?, ?';
        $params[] = $pagingModel->getStartIndex();
        $params[] = $pagingModel->getPageLimit();
        $result = $db->pquery($sql, $params);

        $activites = [];
        $noOfRows = $db->num_rows($result);
        //set the records count before checking permissions and unsetting it
        //If updates count more than comments count, this count should consider
        if ($pagingModel->get('historycount') < $noOfRows) {
            $pagingModel->set('historycount', $noOfRows);
        }
        for ($i = 0; $i < $noOfRows; $i++) {
            $row = $db->query_result_rowdata($result, $i);
            if (Users_Privileges_Model::isPermitted($row['module'], 'DetailView', $row['crmid'])) {
                $modTrackerRecorModel = new ModTracker_Record_Model();
                $modTrackerRecorModel->setData($row)->setParent($row['crmid'], $row['module']);
                $time = $modTrackerRecorModel->get('changedon');
                $activites[] = $modTrackerRecorModel;
            }
        }

        $history = array_merge($activites, $comments);

        $dateTime = [];
        foreach ($history as $model) {
            if (get_class($model) == 'ModComments_Record_Model') {
                $time = $model->get('createdtime');
            } else {
                $time = $model->get('changedon');
            }
            $dateTime[] = $time;
        }

        if (!empty($history)) {
            array_multisort($dateTime, SORT_DESC, SORT_STRING, $history);

            return $history;
        }

        return false;
    }

    /**
     * Excludes relation activities duplicated by a target record activity.
     *
     * A standalone relation remains visible. A relation is hidden only when the
     * same action also created or updated its target record. The target record's
     * created time covers comments whose relation is tracked before the final
     * ModTracker create entry.
     *
     * @return string
     */
    protected function getHistoryDuplicateRelationExclusionQuery(): string
    {
        return ' AND NOT EXISTS (
            SELECT 1
            FROM vtiger_modtracker_relations history_relation
            INNER JOIN vtiger_crmentity history_target_record
                ON history_target_record.crmid = history_relation.targetid
            INNER JOIN vtiger_modtracker_basic history_target_activity
                ON history_target_activity.crmid = history_relation.targetid
                AND history_target_activity.module = history_relation.targetmodule
                AND history_target_activity.whodid = vtiger_modtracker_basic.whodid
                AND history_target_activity.status IN (0, 2)
                AND (
                    history_target_activity.changedon BETWEEN
                        DATE_SUB(vtiger_modtracker_basic.changedon, INTERVAL 5 SECOND)
                        AND DATE_ADD(vtiger_modtracker_basic.changedon, INTERVAL 5 SECOND)
                    OR (
                        history_target_activity.status = 2
                        AND history_target_record.createdtime BETWEEN
                            DATE_SUB(vtiger_modtracker_basic.changedon, INTERVAL 5 SECOND)
                            AND DATE_ADD(vtiger_modtracker_basic.changedon, INTERVAL 5 SECOND)
                    )
                )
            WHERE history_relation.id = vtiger_modtracker_basic.id
        )';
    }

    /**
     * Function to get list of fields which are required while importing records
     *
     * @param <String> $module
     *
     * @return <Array> list of fields
     */
    function getRequiredFields($module = '')
    {
        $moduleInstance = CRMEntity::getInstance($this->getName());
        $requiredFields = $moduleInstance->required_fields;
        if (empty ($requiredFields)) {
            if (empty ($module)) {
                $module = $this->getName();
            }
            $moduleInstance->initRequiredFields($module);
        }

        return $moduleInstance->required_fields;
    }

    /**
     * Function to get the module is permitted to specific action
     *
     * @param <String> $actionName
     *
     * @return <boolean>
     */
    public function isPermitted($actionName)
    {
        return ($this->isActive() && Users_Privileges_Model::isPermitted($this->getName(), $actionName));
    }

    /**
     * Function to get Specific Relation Query for this Module
     *
     * @param <type> $relatedModule
     *
     * @return <type>
     */
    public function getSpecificRelationQuery($relatedModule)
    {
        if ($relatedModule == 'Documents') {
            return ' AND vtiger_notes.filestatus = 1 ';
        }

        return '';
    }

    /**
     * Function to get where condition query for dashboards
     *
     * @param <Integer> $owner
     *
     * @return <String> query
     */
    public function getOwnerWhereConditionForDashBoards($owner)
    {
        $currentUserModel = Users_Record_Model::getCurrentUserModel();
        $sharingAccessModel = Settings_SharingAccess_Module_Model::getInstance($this->getName());
        $ownerSql = '';

        if (!empty($owner)) {
            $owner = filter_var($owner, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($owner === false) {
                throw new Exception('Invalid dashboard owner.');
            }
        }

        if (!empty($owner) && $currentUserModel->isAdminUser()) {//If admin user, then allow users data
            $ownerSql = ' assigned_user_id = ' . $owner;
        } elseif (!empty($owner)) {//If not admin user, then check sharing access for that module
            if ($sharingAccessModel->isPrivate()) {
                $subordinateUserModels = $currentUserModel->getSubordinateUsers();
                $subordinateUsers = [];

                foreach ($subordinateUserModels as $id => $name) {
                    $subordinateUsers[] = $id;
                }

                if (in_array($owner, $subordinateUsers)) {
                    $ownerSql = ' assigned_user_id = ' . $owner;
                } else {
                    $ownerSql = ' assigned_user_id = ' . $currentUserModel->getId();
                }
            } else {
                $ownerSql = ' assigned_user_id = ' . $owner;
            }
        } else {//If no owner filter, then check if the module access is Private
            if ($sharingAccessModel->isPrivate() && (!$currentUserModel->isAdminUser())) {
                $subordinateUserModels = $currentUserModel->getSubordinateUsers();
                foreach ($subordinateUserModels as $id => $name) {
                    $subordinateUsers[] = $id;
                }

                if ($subordinateUsers) {
                    array_push($subordinateUsers, $currentUserModel->getId());
                    $ownerSql = ' assigned_user_id IN (' . implode(',', $subordinateUsers) . ')';
                } else {
                    $ownerSql = ' assigned_user_id = ' . $currentUserModel->getId();
                }
            }
        }

        return $ownerSql;
    }

    /**
     * Function to get Module Header Links (for Vtiger7)
     * @return array
     */
    public function getModuleBasicLinks()
    {
        if (!$this->isEntityModule() && $this->getName() !== 'Users') {
            return [];
        }
        $createPermission = Users_Privileges_Model::isPermitted($this->getName(), 'CreateView');
        $moduleName = $this->getName();
        $basicLinks = [];
        if ($createPermission) {
            $basicLinks[] = [
                'linktype'    => 'BASIC',
                'linklabel'   => 'LBL_ADD_RECORD',
                'linkurl'     => $this->getCreateRecordUrl(),
                'linkicon'    => 'fa-plus',
                'style_class' => Vtiger_Link_Model::PRIMARY_STYLE_CLASS,
            ];
            $importPermission = Users_Privileges_Model::isPermitted($this->getName(), 'Import');
            if ($importPermission && $createPermission) {
                $basicLinks[] = [
                    'linktype'  => 'BASIC',
                    'linklabel' => 'LBL_IMPORT',
                    'linkurl'   => $this->getImportUrl(),
                    'linkicon'  => 'fa-download',
                ];
            }
        }

        $links = Vtiger_Link_Model::getAllByType(getTabid($moduleName), ['LISTVIEWBASIC']);

        if (!empty($links)) {
            /** @var Vtiger_Link_Model $link */
            foreach ($links['LISTVIEWBASIC'] as $link) {
                if (in_array($link->getLabel(), ['Send SMS'])) {
                    continue;
                }

                $basicLinks[] = [
                    'linktype'  => 'BASIC',
                    'linklabel' => $link->getLabel(),
                    'linkurl'   => $link->getUrl(),
                    'linkicon'  => $link->getIcon(),
                ];
            }
        }

        return $basicLinks;
    }

    /**
     * Function to get Settings links
     * @return <Array>
     */
    public function getSettingLinks()
    {
        $installerSettingLinks = [];

        if (class_exists('Installer_ExtensionInstall_Model')) {
            $installerSettingLinks = Installer_ExtensionInstall_Model::getModuleSettingLinks($this);
        }

        if (!$this->isEntityModule() && $this->getName() !== 'Users') {
            return $installerSettingLinks;
        }

        $layoutEditorImagePath = Vtiger_Theme::getImagePath('LayoutEditor.gif');
        $editWorkflowsImagePath = Vtiger_Theme::getImagePath('EditWorkflows.png');
        $settingsLinks = [];

        $currentUser = Users_Record_Model::getCurrentUserModel();

        if ($currentUser->isAdminUser()) {
            $settingsLinks[] = [
                'linktype'  => 'LISTVIEWSETTING',
                'linklabel' => 'LBL_EDIT_FIELDS',
                'linkurl'   => 'index.php?parent=Settings&module=LayoutEditor&sourceModule=' . $this->getName(),
                'linkicon'  => $layoutEditorImagePath,
            ];

            if ($this->isWorkflowSupported()) {
                $settingsLinks[] = [
                    'linktype'  => 'LISTVIEWSETTING',
                    'linklabel' => 'LBL_EDIT_WORKFLOWS',
                    'linkurl'   => 'index.php?parent=Settings&module=Workflows&view=List&sourceModule=' . $this->getName(),
                    'linkicon'  => $editWorkflowsImagePath,
                ];
            }

            $settingsLinks[] = [
                'linktype'  => 'LISTVIEWSETTING',
                'linklabel' => 'LBL_EDIT_PICKLIST_VALUES',
                'linkurl'   => 'index.php?parent=Settings&module=Picklist&view=Index&source_module=' . $this->getName(),
                'linkicon'  => '',
            ];

            if ($this->isEntityModule() && $this->isSummaryViewSupported()) {
                $settingsLinks[] = [
                    'linktype'  => 'LISTVIEWSETTING',
                    'linklabel' => 'LBL_SUMMARY_WIDGETS',
                    'linkurl'   => 'index.php?parent=Settings&module=Vtiger&view=SummaryWidgets&sourceModule=' . $this->getName(),
                    'linkicon'  => '',
                ];
            }

            if ($this->hasSequenceNumberField()) {
                $settingsLinks[] = [
                    'linktype'  => 'LISTVIEWSETTING',
                    'linklabel' => 'LBL_MODULE_SEQUENCE_NUMBERING',
                    'linkurl'   => 'index.php?parent=Settings&module=Vtiger&view=CustomRecordNumbering&sourceModule=' . $this->getName(),
                    'linkicon'  => '',
                ];
            }

            $webForms = Vtiger_Module_Model::getInstance('Webforms');
            if ($webForms && $webForms->isActive()) {
                $webformSupportedModule = Settings_Webforms_Module_Model:: getSupportedModulesList();
                if (array_key_exists($this->getName(), $webformSupportedModule)) {
                    $settingsLinks[] = [
                        'linktype'  => 'LISTVIEWSETTING',
                        'linklabel' => 'LBL_SETUP_WEBFORMS',
                        'linkurl'   => 'index.php?module=Webforms&parent=Settings&view=Edit&sourceModule=' . $this->getName(),
                        'linkicon'  => ''
                    ];
                }
            }
        }

        return array_merge($settingsLinks, $installerSettingLinks);
    }

    public function isCustomizable()
    {
        return $this->customized == '1' ? true : false;
    }

    public function isModuleUpgradable()
    {
        return $this->isCustomizable() ? true : false;
    }

    public function isExportable()
    {
        return $this->isCustomizable() ? true : false;
    }

    /**
     * Function to get list of field for summary view
     * @return <Array> list of field models <Vtiger_Field_Model>
     */
    public function getSummaryViewFieldsList()
    {
        if (!isset($this->summaryFields) || !$this->summaryFields) {
            $summaryFields = [];
            $fields = $this->getFields();
            foreach ($fields as $fieldName => $fieldModel) {
                if ($fieldModel->isSummaryField() && $fieldModel->isViewable()) {
                    $summaryFields[$fieldName] = $fieldModel;
                }
            }
            $this->summaryFields = $summaryFields;
        }

        return $this->summaryFields;
    }

    /**
     * Function to get list of field for header view
     * @return <Array> list of field models <Vtiger_Field_Model>
     */
    public function getHeaderViewFieldsList()
    {
        if (!isset($this->headerFields) || !$this->headerFields) {
            $headerFields = [];
            $fields = $this->getFields();
            foreach ($fields as $fieldName => $fieldModel) {
                if ($fieldModel->isHeaderField() && $fieldModel->isViewable()) {
                    $headerFields[$fieldName] = $fieldModel;
                }
            }
            $this->headerFields = $headerFields;
        }

        return $this->headerFields;
    }

    /**
     * Function to get list of field for header view
     * @return <Array> list of field models <Vtiger_Field_Model>
     */
    public function getHeaderAndSummaryViewFieldsList()
    {
        if (!isset($this->relationListViewFields) || !$this->relationListViewFields) {
            $summaryViewFields = $this->getSummaryViewFieldsList();
            $headerViewFields = $this->getHeaderViewFieldsList();
            $allRelationListViewFields = array_merge($headerViewFields, $summaryViewFields);
            $relationListViewFields = [];
            $nameFields = $this->getNameFields();
            foreach ($nameFields as $nameField) {
                if (array_key_exists($nameField, $summaryViewFields)) {
                    $relationListViewFields[$nameField] = $summaryViewFields[$nameField];
                }
            }
            foreach ($allRelationListViewFields as $fieldName => $fieldModel) {
                if (!in_array($fieldName, $nameFields)) {
                    $relationListViewFields[$fieldName] = $fieldModel;
                }
            }
            $this->relationListViewFields = $relationListViewFields;
        }

        return $this->relationListViewFields;
    }

    /**
     * Function returns query for module record's search
     *
     * @param <String>  $searchValue  - part of record name (label column of crmentity table)
     * @param <Integer> $parentId     - parent record id
     * @param <String>  $parentModule - parent module name
     *
     * @return <String> - query
     */
    public function getSearchRecordsQuery($searchValue, $searchFields, $parentId = false, $parentModule = false)
    {
        $db = PearDatabase::getInstance();
        $query = $db->convert2Sql("SELECT " . implode(',', $searchFields) . " FROM vtiger_crmentity WHERE label LIKE ? AND vtiger_crmentity.deleted = 0", ["%$searchValue%"]);

        return $query;
    }

    /**
     * Function searches the records in the module, if parentId & parentModule
     * is given then searches only those records related to them.
     *
     * @param <String>  $searchValue  - Search value
     * @param <Integer> $parentId     - parent recordId
     * @param <String>  $parentModule - parent module name
     *
     * @return <Array of Vtiger_Record_Model>
     */
    public function searchRecord($searchValue, $parentId = false, $parentModule = false, $relatedModule = false)
    {
        $searchFields = ['crmid', 'label', 'setype'];
        $matchingRecords = [];

        if (!empty($searchValue) && empty($parentId) && empty($parentModule)) {
            $matchingRecords = Vtiger_Record_Model::getSearchResult($searchValue, $this->getName());
        } elseif ($parentId && $parentModule) {
            $db = PearDatabase::getInstance();
            $result = $db->pquery($this->getSearchRecordsQuery($searchValue, $searchFields, $parentId, $parentModule), []);
            $noOfRows = $db->num_rows($result);
            $moduleModels = [];

            for ($i = 0; $i < $noOfRows; ++$i) {
                $row = $db->query_result_rowdata($result, $i);

                if (Users_Privileges_Model::isPermitted($row['setype'], 'DetailView', $row['crmid'])) {
                    $row['id'] = $row['crmid'];
                    $moduleName = $row['setype'];

                    if (!array_key_exists($moduleName, $moduleModels)) {
                        $moduleModels[$moduleName] = Vtiger_Module_Model::getInstance($moduleName);
                    }

                    $moduleModel = $moduleModels[$moduleName];
                    $modelClassName = Vtiger_Loader::getComponentClassName('Model', 'Record', $moduleName);
                    $recordInstance = new $modelClassName();
                    $matchingRecords[$moduleName][$row['id']] = $recordInstance->setData($row)->setModuleFromInstance($moduleModel);
                }
            }
        }

        return $matchingRecords;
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

        $focus = CRMEntity::getInstance($this->getName());
        $focus->id = $recordId;

        $result = $focus->$functionName($recordId, $this->getId(), $relatedModule->getId(), $relationId);
        $query = ($result['query'] ?? '') . ' ' . $this->getSpecificRelationQuery($relatedModuleName);
        $nonAdminQuery = $this->getNonAdminAccessControlQueryForRelation($relatedModuleName);

        //modify query if any module has summary fields, those fields we are displayed in related list of that module
        $relatedListFields = $relatedModule->getConfigureRelatedListFields();

        if ($relatedModuleName == 'Documents') {
            $relatedListFields['filelocationtype'] = 'filelocationtype';
            $relatedListFields['filestatus'] = 'filestatus';
        }

        if (php7_count($relatedListFields) > 0) {
            $currentUser = Users_Record_Model::getCurrentUserModel();
            $queryGenerator = new QueryGenerator($relatedModuleName, $currentUser);
            $queryGenerator->setFields($relatedListFields);
            $selectColumnSql = $queryGenerator->getSelectClauseColumnSQL();
            $newQuery = preg_split('/FROM/i', $query);
            $selectColumnSql = 'SELECT DISTINCT vtiger_crmentity.crmid,' . $selectColumnSql;
            $query = $selectColumnSql . ' FROM ' . ($newQuery[1] ?? '');
        }

        if ($nonAdminQuery) {
            $query = appendFromClauseToQuery($query, $nonAdminQuery);
        }

        return $query;
    }

    /**
     * Function to get Non admin access control query
     *
     * @param <String> $relatedModuleName
     *
     * @return <String>
     */
    public function getNonAdminAccessControlQueryForRelation($relatedModuleName)
    {
        $modulesList = ['Faq', 'PriceBook', 'Vendors', 'Users'];

        if (!in_array($relatedModuleName, $modulesList)) {
            return Users_Privileges_Model::getNonAdminAccessControlQuery($relatedModuleName);
        }
    }

    /**
     * Function returns the default column for Alphabetic search
     * @return <String> columnname
     */
    public function getAlphabetSearchField()
    {
        $focus = CRMEntity::getInstance($this->get('name'));

        return $focus->def_basicsearch_col;
    }

    /**
     * Function which will give complusory mandatory fields
     * @return type
     */
    public function getCompulsoryMandatoryFieldList()
    {
        $focus = CRMEntity::getInstance($this->getName());
        $compulsoryMandtoryFields = $focus->mandatory_fields;
        if (empty($compulsoryMandtoryFields)) {
            $compulsoryMandtoryFields = [];
        }

        return $compulsoryMandtoryFields;
    }

    /**
     * Function returns all the related modules for workflows create entity task
     * @return <JSON>
     */
    public function vtJsonDependentModules()
    {
        vimport('~~/modules/com_vtiger_workflow/WorkflowComponents.php');
        $db = PearDatabase::getInstance();
        $param = ['modulename' => $this->getName()];

        return vtJsonDependentModules($db, $param);
    }

    /**
     * Function returns mandatory field Models
     * @return <Array of Vtiger_Field_Model>
     */
    public function getMandatoryFieldModels()
    {
        $fields = $this->getFields();
        $mandatoryFields = [];
        if ($fields) {
            foreach ($fields as $field) {
                if ($field->isMandatory()) {
                    $mandatoryFields[] = $field;
                }
            }
        }

        return $mandatoryFields;
    }

    public function getRelatedModuleRecordIds(Vtiger_Request $request, $recordIds = [], $nonAdminCheck = false)
    {
        $db = PearDatabase::getInstance();
        $relationIds = $request->get('related_modules');
        if (empty($relationIds)) {
            return [];
        }

        $focus = CRMEntity::getInstance($this->getName());
        $relatedModuleMapping = $focus->related_module_table_index;

        $relationFieldMapping = [];
        $queryParams = [$this->getId()];
        foreach ($relationIds as $reltionId) {
            array_push($queryParams, $reltionId);
        }
        $query = "SELECT relationfieldid,related_tabid
                    FROM vtiger_relatedlists
                    WHERE vtiger_relatedlists.tabid=? AND relation_id IN (" . generateQuestionMarks($relationIds) . ")";

        $relationRes = $db->pquery($query, $queryParams);

        $num_rows = $db->num_rows($relationRes);
        for ($i = 0; $i < $num_rows; $i++) {
            $relatedTabId = $db->query_result($relationRes, $i, 'related_tabid');
            $relationfieldid = $db->query_result($relationRes, $i, 'relationfieldid');
            $relatedModuleModel = Vtiger_Module_Model::getInstance($relatedTabId);
            $relationFieldMapping[] = ['relatedModuleName' => $relatedModuleModel->getName(), 'relationfieldid' => $relationfieldid];
        }

        $relatedIds = [];
        if (!empty($relationFieldMapping)) {
            foreach ($relationFieldMapping as $mappingDetails) {
                //for ($i=0; $i<count($relatedModules); $i++) {
                $params = [];
                $module = $mappingDetails['relatedModuleName'];
                $relationFieldId = $mappingDetails['relationfieldid'];
                $sql = "SELECT vtiger_crmentity.crmid FROM vtiger_crmentity";

                if (empty($relationFieldId)) {
                    $tablename = $relatedModuleMapping[$module]['table_name'];
                    $tabIndex = $relatedModuleMapping[$module]['table_index'];
                    $relIndex = $relatedModuleMapping[$module]['rel_index'];

                    if (empty($tablename)) {
                        //Fallback to vtiger_crmentityrel if both focus and relationfieldid is empty
                        $tablename = 'vtiger_crmentityrel';
                        $tabIndex = 'crmid';
                        $relIndex = 'crmid';
                    }
                    //END

                    if ($tablename == 'vtiger_crmentityrel') {
                        $sql .= " INNER JOIN $tablename ON ($tablename.relcrmid = vtiger_crmentity.crmid OR $tablename.crmid = vtiger_crmentity.crmid)
                                  WHERE ($tablename.crmid IN (" . generateQuestionMarks($recordIds) . ") AND ($tablename.relmodule = '" . $module . "')) 
                                    OR ($tablename.relcrmid IN (" . generateQuestionMarks($recordIds) . ") AND ($tablename.module = '" . $module . "'))";
                        foreach ($recordIds as $key => $recordId) {
                            array_push($params, $recordId);
                        }
                    } else {
                        $sql .= " INNER JOIN $tablename ON $tablename.$tabIndex = vtiger_crmentity.crmid
                            WHERE $tablename.$relIndex IN (" . generateQuestionMarks($recordIds) . ")";
                    }
                } else {
                    $fieldModel = Vtiger_Field_Model::getInstance($relationFieldId);
                    $relatedModuleFocus = CRMEntity::getInstance($module);
                    $tablename = $fieldModel->get('table');
                    $relIndex = $fieldModel->get('column');
                    if ($tablename == $relatedModuleFocus->table_name) {
                        $tabIndex = $relatedModuleFocus->table_index;
                        $sql .= " INNER JOIN $tablename ON $tablename.$tabIndex = vtiger_crmentity.crmid
                        WHERE $tablename.$relIndex IN (" . generateQuestionMarks($recordIds) . ")";
                    } else {
                        $modulePrimaryTableName = $relatedModuleFocus->table_name;
                        $modulePrimaryTableIndex = $relatedModuleFocus->table_index;
                        $tabIndex = $relatedModuleFocus->tab_name_index[$tablename];
                        $sql .= " INNER JOIN $modulePrimaryTableName ON $modulePrimaryTableName.$modulePrimaryTableIndex = vtiger_crmentity.crmid
                            INNER JOIN $tablename ON $tablename.$tabIndex = $modulePrimaryTableName.$modulePrimaryTableIndex 
                            WHERE $tablename.$relIndex IN (" . generateQuestionMarks($recordIds) . ")";
                    }
                }
                if ($nonAdminCheck) {
                    $sqlComponents = explode(" WHERE ", $sql);
                    if (empty($relatedModuleFocus)) {
                        $relatedModuleFocus = CRMEntity::getInstance($module);
                    }
                    $user = Users_Record_Model::getCurrentUserModel();
                    $relationAccessQuery = $relatedModuleFocus->getNonAdminAccessControlQuery($module, $user);
                    $sql = $sqlComponents[0] . $relationAccessQuery . " WHERE " . $sqlComponents[1];
                }

                $sql .= ' AND vtiger_crmentity.deleted = 0';
                foreach ($recordIds as $key => $recordId) {
                    array_push($params, $recordId);
                }

                $result1 = $db->pquery($sql, $params);
                $num_rows = $db->num_rows($result1); //should give doc crmid.
                for ($j = 0; $j < $num_rows; $j++) {
                    $relatedIds[] = $db->query_result($result1, $j, 'crmid');
                }
            }

            return $relatedIds;
        } else {
            return $relatedIds;
        }
    }

    public function transferRecordsOwnership($transferOwnerId, $relatedModuleRecordIds)
    {
        foreach ($relatedModuleRecordIds as $recordId) {
            try {
                $recordModel = Vtiger_Record_Model::getInstanceById($recordId);
                $recordModel->set('assigned_user_id', $transferOwnerId);
                $recordModel->set('mode', 'edit');
                // Transferring ownership with related module as Inventory modules, removes line item details.
                // So setting $_REQUEST['ajxaction'] to DETAILVIEW
                $_REQUEST['ajxaction'] = 'DETAILVIEW';
                $recordModel->save();
            } catch (DuplicateException $e) {
                return $e->getDuplicationMessage();
            } catch (Exception $e) {
            }
        }
    }

    /**
     * Function to get orderby sql from orderby field
     */
    public function getOrderBySql($orderBy)
    {
        $orderByField = $this->getFieldByColumn($orderBy);

        return $orderByField->get('table') . '.' . $orderBy;
    }

    public function getDefaultSearchField()
    {
        $nameFields = $this->getNameFields();

        //To make the first field as the name field
        return $nameFields[0];
    }

    /**
     * Modules can override this method to opt out of quick and global search.
     */
    public function isQuickSearchEnabled()
    {
        return !in_array($this->getName(), self::QUICK_SEARCH_DISABLED_MODULES, true);
    }

    /**
     * function to check if the extension module is permitted for utility action
     * @return <boolean> false
     */
    public function isUtilityActionEnabled()
    {
        return false;
    }

    public function isListViewNameFieldNavigationEnabled()
    {
        return true;
    }

    /**
     * Checks whether the record may be duplicated: the profile permission and the action rules of the record.
     *
     * @param string     $action   permission action of the copy (CreateView)
     * @param int|string $recordId record to duplicate
     *
     * @return bool
     */
    public function isDuplicateOptionAllowed($action, $recordId)
    {
        return Users_Privileges_Model::isPermitted($this->getName(), $action, $recordId)
            && Core_RecordActionPermission_Model::getInstance()->isActionPermitted((int)$recordId, Core_RecordActionPermission_Model::ACTION_DUPLICATE);
    }

    public function isCreateOptionAllowed()
    {
        return Users_Privileges_Model::isPermitted($this->getName(), 'CreateView');
    }

    /**
     * function to check if the module is related to supplied module name
     *
     * @param <string> $moduleName
     *
     * @return boolean - true if module is related
     */
    public function isModuleRelated($moduleName)
    {
        $relations = $this->getRelations();
        $relatedModules = [];
        foreach ($relations as $relation) {
            $relatedModules[] = $relation->getRelationModuleName();
        }
        if (in_array($moduleName, $relatedModules)) {
            return true;
        }

        return false;
    }

    /**
     * Function to get the autofill reference module for a module
     *
     * @param <String> $moduleName
     *
     * @return <String> Auto Fill Module Name
     */
    public function getAutoFillModule($moduleName)
    {
        $autoFillModules = [];
        switch ($moduleName) {
            case 'Contacts'    :
                $autoFillModules[] = 'Accounts';
                break;
            case 'Project'    :
                $autoFillModules = ['Contacts', 'Accounts'];
                break;
        }

        return $autoFillModules;
    }

    /**
     * Function to get the Auto Fill Module and Field in array
     *
     * @param <String> $moduleName
     *
     * @return <Array> $autoFill - Contains Module Name and Field Name
     */
    public function getAutoFillModuleAndField($moduleName)
    {
        $autoFill = [];
        $autoFillValues = $fieldNamesList = [];
        $autoFillModule = $this->getAutoFillModule($moduleName);
        if (!$autoFillModule) {
            $referenceFields = $this->getFieldsByType('reference');
            foreach ($referenceFields as $fieldName => $fieldModel) {
                $referenceList = $fieldModel->getReferenceList();
                foreach ($referenceList as $referenceModuleName) {
                    if ($referenceModuleName == $autoFillModule && !$fieldModel->isCustomField() && !in_array($fieldName, $fieldNamesList)) {
                        $autoFill['module'] = $autoFillModule;
                        $autoFill['fieldname'] = $fieldName;
                        $fieldNamesList[] = $fieldName;
                        $autoFillValues[] = $autoFill;
                        break;
                    }
                }
            }
        }

        return $autoFillValues;
    }

    /**
     * Function is used to give links in the All menu bar
     */
    public function getQuickMenuModels()
    {
        if ($this->isEntityModule()) {
            $moduleName = $this->getName();
            $listViewModel = Vtiger_ListView_Model::getCleanInstance($moduleName);
            $basicListViewLinks = $listViewModel->getBasicLinks();

            $createPermission = Users_Privileges_Model::isPermitted($moduleName, 'CreateView');
            $importPermission = Users_Privileges_Model::isPermitted($moduleName, 'Import');
            if ($importPermission && $createPermission) {
                $basicListViewLinks[] = [
                    'linktype'  => 'LISTVIEW',
                    'linklabel' => 'LBL_IMPORT',
                    'linkurl'   => $this->getImportUrl(),
                    'linkicon'  => '',
                ];
            }
        }
        if ($basicListViewLinks) {
            foreach ($basicListViewLinks as $basicListViewLink) {
                if (is_array($basicListViewLink)) {
                    $links[] = Vtiger_Link_Model::getInstanceFromValues($basicListViewLink);
                } elseif (is_a($basicListViewLink, 'Vtiger_Link_Model')) {
                    $links[] = $basicListViewLink;
                }
            }
        }

        return $links;
    }

    /*
     * Function to get supported utility actions for a module
     */
    function getUtilityActionsNames()
    {
        return ['Import', 'Export', 'Merge', 'DuplicatesHandling'];
    }

    /*
     * Function to get pair of supported utility actionid and action name.
     * Used when creating a new profile.
     */
    function getUtilityActions()
    {
        $utilityActions = [];
        $utilityActionsArray = $this->getUtilityActionsNames();

        foreach ($utilityActionsArray as $utilityAction) {
            $utilityActionId = getActionid($utilityAction);
            $utilityActions[$utilityActionId] = $utilityAction;
        }

        return $utilityActions;
    }

    /**
     * function to check if module allows profile level utility
     * @return <boolean>
     */
    public function isProfileLevelUtilityAllowed()
    {
        return true;
    }

    /**
     * function to check if module is restricted from compose email popup
     * @return <boolean>
     */
    public function restrictToListInComposeEmailPopup()
    {
        //does not restrict the module to be listed in compose email popup
        return false;
    }

    public function getAdditionalImportFields()
    {
        return [];
    }

    /**
     * Function which will be give you the actions that are allowed when this module is added as a tab
     */
    public function getRelationShipActions()
    {
        return ["ADD", "SELECT"];
    }

    public function isNew()
    {
        return false;
    }

    /**
     * Function to get the basic view url of extension
     *
     * @param type $sourceModule
     *
     * @return type
     */
    function getBaseExtensionUrl($sourceModule)
    {
        return 'index.php?module=' . $sourceModule . '&view=Extension&extensionModule=' . $this->getName() . '&extensionView=Index';
    }

    function getExtensionSettingsUrl($sourceModule)
    {
        return $this->getBaseExtensionUrl($sourceModule) . '&mode=settings';
    }

    function getExtensionLogsListViewUrl($sourceModule)
    {
        return $this->getBaseExtensionUrl($sourceModule) . '&mode=showLogs';
    }

    /**
     * Function get the launch url of extension module.
     */
    function getExtensionLaunchUrl()
    {
        return 'index.php?module=' . $this->getName() . '&view=List';
    }

    function isFilterColumnEnabled()
    {
        return true;
    }

    function isStarredEnabled()
    {
        return true;
    }

    /**
     * Function to get the app name for module
     */
    public function getAppName(): array
    {
        return Settings_MenuEditor_Module_Model::getApps($this->getName());
    }

    public function getCustomPicklistDependency()
    {
        return [];
    }

    function isTagsEnabled()
    {
        return true;
    }

    public static function getSyncActionsInDuplicatesCheck()
    {
        return [
            1 => 'LBL_PREFER_LATEST_RECORD',
            2 => 'LBL_PREFER_INTERNAL_RECORD',
            //						3 => 'LBL_PREFER_VTIGER_RECORD',
            4 => 'LBL_PREFER_EXTERNAL_RECORD'
        ];
    }

    public function isFieldsDuplicateCheckAllowed()
    {
        return true;
    }

    public function isExcelEditAllowed()
    {
        return $this->isPermitted('EditView');
    }

    public function getModuleIcon($height = '')
    {
        $moduleName = $this->getName();
        $lowerModuleName = strtolower($moduleName);
        $title = vtranslate($moduleName, $moduleName);

        if (!empty($this->getFontIcon())) {
            return "<i style='font-size: $height' class='" . $this->getFontIcon() . "' title='$title'></i>";
        }

        $moduleIcon = "<i style='font-size: $height' class='vicon-$lowerModuleName' title='$title'></i>";

        if ($this->source == 'custom') {
            $moduleIcon = "<i style='font-size: $height' class='fa-solid fa-puzzle-piece'></i>";
        }

        $imageFilePath = 'layouts/' . Vtiger_Viewer::getLayoutName() . "/modules/$moduleName/$moduleName.png";

        if (file_exists($imageFilePath)) {
            $moduleIcon = "<img style='height: $height;' src='$imageFilePath' title='$title'/>";
        }

        return $moduleIcon;
    }

    public static function getModuleIconPath($moduleName)
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);

        return $moduleModel->getModuleIcon();
    }

    public function getFontIcon()
    {
        return $this->fontIcon;
    }

    /**
     * @return array
     */
    public function getHeaderFieldsConfig(): array
    {
        $fields = $this->getFields();
        $fieldsCount = 0;
        $config = [];

        foreach ($fields as $field) {
            if ($field->isHeaderField() && $field->isActiveField() && $field->isViewable() && 'assigned_user_id' !== $field->getName()) {
                $fieldsCount++;
                $sequence = (int)$field->get('headerfieldsequence') ?: $fieldsCount + 5;

                if ('boolean' === $field->getFieldDataType()) {
                    $config[$sequence] = ['type' => 'check', 'field' => $field,];
                } else {
                    $config[$sequence] = ['type' => 'field', 'field' => $field,];
                }
            }
        }

        ksort($config);

        while (5 > $fieldsCount) {
            $fieldsCount++;
            $config[] = ['type' => 'space',];
        }

        $config[] = ['type' => 'user', 'field' => $this->getField('assigned_user_id'),];

        return $config;
    }

    /**
     * @param string $category
     *
     * @return string
     */
    public function getCustomViewUrl(string $category = ''): string
    {
        if ($this->getDefaultViewName() !== 'List') {
            $url = $this->getDefaultUrl();
        } else {
            $cvId = $this->getDefaultCustomFilter();

            if ($cvId) {
                $url = implode('', [$this->getListViewUrl(), '&viewname=', $cvId]);
            } else {
                $url = $this->getListViewUrlWithAllFilter();
            }
        }

        $module = $this->getName();

        if (!empty(ListViewSession::getCurrentTag($module))) {
            $tagId = ListViewSession::getCurrentTag($module);
            $tag = Vtiger_Tag_Model::getInstanceById($tagId);
            $tag->setModuleName($module);

            if ($tag) {
                $url = $tag->getListViewUrl();
            }
        } elseif (!empty(ListViewSession::getCurrentView($module))) {
            $viewId = ListViewSession::getCurrentView($module);
            $view = CustomView_Record_Model::getInstanceById($viewId);

            if ($view) {
                $url = $view->getListViewUrl();
            }
        }

        if (!empty($category)) {
            $url .= '&app=' . $category;
        }

        return $url;
    }

    /**
     * @param string $moduleName
     * @param array  $fieldNames
     *
     * @return void
     */
    public static function deleteFields(string $moduleName, array $fieldNames): void
    {
        $moduleModels = Vtiger_Module_Model::getInstance($moduleName);

        foreach ($fieldNames as $fieldName) {
            $fieldModel = $moduleModels->getField($fieldName);

            if ($fieldModel) {
                $fieldModel->delete();
            }
        }
    }

    public function addConditionToQuery($query, $condition): string
    {
        $position = stripos($query, 'where');

        if ($position) {
            $split = preg_split('/where/i', $query, 2);
            $overRideQuery = $split[0] . ' WHERE ' . $split[1] . ' AND ' . $condition;
        } else {
            $overRideQuery = $query . ' WHERE ' . $condition;
        }

        return $overRideQuery;
    }
}
