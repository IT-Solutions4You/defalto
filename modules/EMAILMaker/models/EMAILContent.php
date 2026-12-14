<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class EMAILMaker_EMAILContent_Model extends EMAILMaker_EMAILContentUtils_Model
{
    private static $is_inventory_module = false;
    private static $Email_Images = [];
    private static $templateid;
    private static $recipientid;
    private static $recipientmodule;
    private static $module;
    private static $recordId;
    private static $language;

    /** @var CRMEntity */
    private static $focus;
    private static $db;
    private static $mod_strings;
    private static $def_charset;
    private static $site_url;
    private static $rowbreak;
    private static $ignored_picklist_values = [];
    private static $subject;
    private static $body;
    private static $preview;
    private static $templatename;
    private static $type;
    private static $section_sep = "&#%ITS%%%@@@%%%ITS%#&";
    private static $inventory_table_array = [];
    private static $inventory_id_array = [];
    private static $org_colsOLD = [];
    private static $relBlockModules = [];
    private static $load_related_documents = false;
    private static $folders_related_documents = [];

    public $EMAILMaker = false;

    private $vatBlock = [];

    public function __construct()
    {
        if (!defined('LOGO_PATH')) {
            define("LOGO_PATH", 'test/logo/');
        }

        self::$db = PearDatabase::getInstance();
        self::$def_charset = vglobal('default_charset');
        $mod_strings_array = Vtiger_Language_Handler::getModuleStringsFromFile(self::$language, self::$module);
        self::$mod_strings = $mod_strings_array['languageStrings'];

        $this->EMAILMaker = new EMAILMaker_EMAILMaker_Model();
        $this->getIgnoredPicklistValues();

        self::$rowbreak = "<rowbreak />";
        self::$site_url = trim(vglobal('site_URL'), "/");
        self::$inventory_table_array = $this->getInventoryTableArray();
        self::$inventory_id_array = $this->getInventoryIdArray();

        if (empty(self::$is_inventory_module)) {
            self::$is_inventory_module = [];
        }

        self::$is_inventory_module[self::$module] = InventoryItem_Utils_Helper::isInventoryModule(self::$module);
        self::$org_colsOLD = $this->getOrgOldCols();
    }

    private function getIgnoredPicklistValues()
    {
        $result = self::$db->pquery("SELECT value FROM vtiger_emakertemplates_ignorepicklistvalues", []);
        while ($row = self::$db->fetchByAssoc($result)) {
            self::$ignored_picklist_values[] = $row["value"];
        }
    }

    /**
     * @param int         $templateId
     * @param string      $language
     * @param string|null $moduleName
     * @param int|null    $recordId
     * @param int|null    $recipientRecordId
     * @param string|null $recipientModuleName
     *
     * @return EMAILMaker_EMAILContent_Model
     */
    public static function getInstanceById(
        int $templateId,
        string $language,
        ?string $moduleName = null,
        ?int $recordId = null,
        ?int $recipientRecordId = null,
        ?string $recipientModuleName = null
    ): self {
        $self = self::getInstance($moduleName, $recordId, $language, $recipientRecordId, $recipientModuleName);

        if (!empty($recordId)) {
            self::$focus->retrieve_entity_info($recordId, $moduleName);
            self::$focus->id = $recordId;
        }

        if (!empty($templateId)) {
            self::$templateid = $templateId;
            $self->getTemplateData();
        }

        return $self;
    }

    private function getTemplateData()
    {
        $result = self::$db->pquery('SELECT *  FROM vtiger_emakertemplates WHERE templateid=?', [self::$templateid]);
        $data = self::$db->fetch_array($result);
        $body = $data['body'];

        if (vtlib_isModuleActive('ITS4YouStyles')) {
            $body = (new ITS4YouStyles_Module_Model())->addStyles($body, self::$templateid, "EMAILMaker");
        }

        $this->setBody($body);
        $this->setSubject($data['subject']);
        self::$templatename = $data['templatename'];
        self::$load_related_documents = !empty($data['load_related_documents']);
        self::$folders_related_documents = array_filter(explode(',', $data['folders_related_documents']));
    }

    private function getDecimalData()
    {
        $settings = EMAILMaker_Record_Model::getDecimalSettings();

        self::$decimal_point = html_entity_decode($settings['point'], ENT_QUOTES);
        self::$thousands_separator = html_entity_decode($settings['thousands'], ENT_QUOTES);
        self::$decimals = $settings['decimals'];
    }

    /**
     * @param string      $moduleName
     * @param int         $recordId
     * @param string      $language
     * @param int|null    $recipientRecordId
     * @param string|null $recipientModuleName
     *
     * @return self
     * @throws Exception
     */
    public static function getInstance(string $moduleName, int $recordId, string $language, ?int $recipientRecordId = null, ?string $recipientModuleName = null): self
    {
        self::$language = $language;
        self::$module = $moduleName;

        if (!empty($moduleName)) {
            self::$focus = CRMEntity::getInstance($moduleName);

            if (!empty($recordId)) {
                self::$focus->retrieve_entity_info($recordId, $moduleName);
                self::$focus->id = $recordId;
            }
        }

        self::$recipientid = $recipientRecordId;
        self::$recipientmodule = $recipientModuleName;

        $self = new self();
        $self->getDecimalData();

        return $self;
    }

    public function replaceGeneralFields()
    {
        foreach (EMAILMaker_Fields_Model::getGeneralFieldsOptions() as $variable => $label) {
            self::$rep['$' . $variable . '$'] = $this->getGeneralFieldsValue($variable);
        }
    }

    public function retrieveRecordId()
    {
        if (self::$focus && !empty(self::$focus->id)) {
            self::$recordId = self::$focus->id;
        }
    }

    public function retrieveRecordModel($recordId = null): void
    {
        if (!self::$recordModel && !empty(self::$recordId)) {
            self::$recordModel = Vtiger_Record_Model::getInstanceById(self::$recordId, self::$module);
        }
    }

    public function getRecordModel()
    {
        $this->retrieveRecordId();
        $this->retrieveRecordModel();

        return self::$recordModel;
    }

    /**
     * @param string $fieldName
     *
     * @return string
     */
    public function getGeneralFieldsValue($fieldName)
    {
        global $site_URL, $PORTAL_URL, $current_user, $HELPDESK_SUPPORT_NAME, $HELPDESK_SUPPORT_EMAIL_ID;

        $siteUrl = rtrim($site_URL, '/') . '/';
        $portalUrl = rtrim($PORTAL_URL, '/') . '/';
        $recordModel = $this->getRecordModel();
        $moduleName = self::$module;
        $recordId = null;

        if ($recordModel) {
            $recordId = $recordModel->getId();
        }

        switch ($fieldName) {
            case 'crmdetailviewurl':
                return $recordModel ? $siteUrl . $recordModel->getDetailViewUrl() : '';
            case 'portaldetailviewurl':
                // The Defalto customer portal (Api module) opens records by view=Detail, the legacy vtiger portal by action=index.
                if ($recordId && vtlib_isModuleActive('Api')) {
                    return $portalUrl . 'index.php?module=' . rawurlencode($moduleName) . '&view=Detail&record=' . (int)$recordId;
                }

                $recordIdNames = [
                    'HelpDesk' => 'ticketid',
                    'Faq'      => 'faqid',
                    'Products' => 'productid',
                ];
                $recordIdName = isset($recordIdNames[$moduleName]) ? $recordIdNames[$moduleName] : 'id';

                return $recordId ? $portalUrl . 'index.php?module=' . $moduleName . '&action=index&' . $recordIdName . '=' . $recordId . '&status=true' : '';
            case 'dbtimezone':
                return DateTimeField::getDBTimeZone();
            case 'siteurl':
                return $siteUrl;
            case 'portalurl':
                return $portalUrl;
            case 'support_name':
                return $HELPDESK_SUPPORT_NAME;
            case 'support_email_id':
                return $HELPDESK_SUPPORT_EMAIL_ID;
            case 'portalpdfurl':
                return $recordId ? $portalUrl . 'index.php?module=' . $moduleName . '&action=index&id=' . $recordId . '&downloadfile=true' : '';
            default:
                return '';
        }
    }

    public function replaceCurrentDate()
    {
        $currentDateTime = DateTimeField::convertToUserTimeZone('now');

        self::$rep['##DD-MM-YYYY##'] = $currentDateTime->format('d-m-Y');
        self::$rep['##DD.MM.YYYY##'] = $currentDateTime->format('d.m.Y');
        self::$rep['##MM-DD-YYYY##'] = $currentDateTime->format('m-d-Y');
        self::$rep['##YYYY-MM-DD##'] = $currentDateTime->format('Y-m-d');
        self::$rep['##HH:II:SS##'] = $currentDateTime->format('H:i:s');
        self::$rep['##HH:II##'] = $currentDateTime->format('H:i');
    }

    /**
     * @throws Exception
     */
    public function getContent($convert_recipient = true, $convert_source = true, $fixImg = false)
    {
        self::$content = self::$subject . self::$section_sep;
        self::$content .= self::$body;

        $this->retrieveAssignedUserId();
        $this->replaceGeneralFields();
        $this->replaceCurrentDate();

        self::$rep["&nbsp;"] = " ";
        self::$rep["##PAGE##"] = "{PAGENO}";
        self::$rep["##PAGES##"] = "{nb}";
        self::$rep["src='"] = "src='" . vglobal('img_root_directory');

        $moduleToLower = strtolower(self::$module);

        if ($convert_source) {
            self::$rep['$s-' . $moduleToLower . '-crmid$'] = self::$focus->id;
            self::$rep['$s-' . $moduleToLower . '_crmid$'] = self::$focus->id;

            $createdTime = new DateTimeField(self::$focus->column_fields['createdtime']);
            $displayValueCreated = $createdTime->getDisplayDateTimeValue();
            $modifiedTime = new DateTimeField(self::$focus->column_fields['modifiedtime']);
            $displayValueModified = $modifiedTime->getDisplayDateTimeValue();
        }

        self::$rep['$s-' . $moduleToLower . '-createdtime-datetime$'] = $displayValueCreated;
        self::$rep['$s-' . $moduleToLower . '-modifiedtime-datetime$'] = $displayValueModified;
        self::$rep['$s-' . $moduleToLower . '_createdtime_datetime$'] = $displayValueCreated;
        self::$rep['$s-' . $moduleToLower . '_modifiedtime_datetime$'] = $displayValueModified;

        if ($convert_source) {
            $this->convertEntityImages();
        }
        $this->replaceContent();
        self::$content = html_entity_decode(self::$content, ENT_QUOTES, self::$def_charset);  //because of encrypting it is here

        $recipient_id = self::$recipientid;
        $recipient_module = self::$recipientmodule;

        if ($convert_recipient && $recipient_id != "" && $recipient_module != "") {
            $recipient_module = self::$recipientmodule;
            $focus_recipient = CRMEntity::getInstance($recipient_module);
            $focus_recipient->id = $recipient_id;

            $this->retrieve_entity_infoCustom($focus_recipient, $focus_recipient->id, $recipient_module);
            self::$rep["$" . strtolower($recipient_module) . "-crmid$"] = $focus_recipient->id;
            self::$rep["$" . strtolower($recipient_module) . "_crmid$"] = $focus_recipient->id;
            $this->replaceContent();
            $this->replaceFieldsToContent($recipient_module, $focus_recipient, false, false, true);
            $this->replaceContent();
        }
        if ($convert_source) {
            $this->convertRelatedModule();
            $this->convertRelatedBlocks();
            $this->convertInventoryBlocks();
            $this->convertVatBlocks();
            $this->replaceImages();
            $this->replaceFieldsToContent(self::$module, self::$focus);

            self::$content = $this->convertListViewBlock(self::$content);
        }
        $this->handleRowbreak();
        $this->replaceUserCompanyFields($convert_source);
        $this->replaceLabels();
        $this->convertHideTR();

        if (strtoupper(self::$def_charset) != "UTF-8") {
            self::$content = iconv(self::$def_charset, "UTF-8//TRANSLIT", self::$content);
        }

        $this->replaceCustomFunctions();
        $EMAIL_content = [];
        if ($convert_recipient) {
            $Clear_Modules = ["Accounts", "Contacts", "Vendors", "Leads", "Users"];
            foreach ($Clear_Modules as $clear_module) {
                if ($clear_module != $recipient_module) {
                    $tabid1 = getTabId($clear_module);
                    $field_inf = "_fieldinfo_cache";
                    $temp = &VTCacheUtils::$$field_inf;
                    unset($temp[$tabid1]);
                    $focus1 = CRMEntity::getInstance($clear_module);
                    self::$rep["$" . strtolower($clear_module) . "-crmid$"] = "";
                    self::$rep["$" . "s-" . strtolower($clear_module) . "-crmid$"] = "";
                    self::$rep["$" . strtolower($clear_module) . "_crmid$"] = "";
                    self::$rep["$" . "s-" . strtolower($clear_module) . "_crmid$"] = "";
                    $this->replaceFieldsToContent($clear_module, $focus1, false, false, true);
                    $this->replaceFieldsToContent($clear_module, $focus1);
                    unset($focus1);
                }
                $this->replaceContent();
            }
            $this->replaceCustomFunctions("_after");
            [$EMAIL_content["pre_subject"], $EMAIL_content["pre_body"]] = explode(self::$section_sep, self::$content);
        }
        if ($convert_recipient || $fixImg) {
            $this->fixImg();
        }
        [$EMAIL_content["subject"], $EMAIL_content["body"]] = explode(self::$section_sep, self::$content);

        $this->setSubject($EMAIL_content["subject"]);
        $this->setBody($EMAIL_content["body"]);
        $this->setPreview($EMAIL_content);
    }

    public function retrieveAssignedUserId(): void
    {
        if (!empty($this->focus->column_fields["assigned_user_id"]) || empty($this->focus->id)) {
            return;
        }

        $result = self::$db->pquery('SELECT assigned_user_id FROM vtiger_crmentity WHERE crmid=?', [self::$focus->id]);
        $this->focus->column_fields["assigned_user_id"] = self::$db->query_result($result, 0, "assigned_user_id");
    }

    public function setSubject($subject)
    {
        self::$subject = $subject;
    }

    public function setBody($body)
    {
        self::$body = $body;
    }

    public function setPreview($EMAIL_content)
    {
        if (isset($EMAIL_content["pre_body"])) {
            self::$preview = $EMAIL_content["pre_body"];
        } else {
            self::$preview = $EMAIL_content["body"];
        }
    }

    private function convertEntityImages()
    {
        $recordData = self::$focus->column_fields;

        self::$rep['$s-users-imagename$'] = $this->getUserImage($recordData['assigned_user_id'], self::$site_url);
        self::$rep['$c-users-imagename$'] = $this->getUserImage($recordData['creator'] ? $recordData['creator'] : $recordData['creator_user_id'], self::$site_url);
        self::$rep['$m-users-imagename$'] = $this->getUserImage($recordData['modifiedby'], self::$site_url);
        self::$rep['$l-users-imagename$'] = $this->getUserImage($_SESSION['authenticated_user_id'], self::$site_url);

        switch (self::$module) {
            case "Contacts":
                self::$rep['$s-contacts-imagename$'] = $this->getContactImage(self::$focus->id, self::$site_url);
                break;
            case "Products":
                self::$rep['$s-products-imagename$'] = $this->getProductImage(self::$focus->id, self::$site_url);
                break;
        }
    }



    private function retrieve_entity_infoCustom(&$focus, $record, $module)
    {
        $result = [];
        foreach ($focus->tab_name_index as $table_name => $index) {
            $result[$table_name] = self::$db->pquery("SELECT * FROM " . $table_name . " WHERE " . $index . "=?", [$record]);
        }
        $tabid = getTabid($module);
        $result1 = self::$db->pquery("SELECT fieldname, fieldid, fieldlabel, columnname, tablename, uitype, typeofdata, presence FROM vtiger_field WHERE tabid=?", [$tabid]);
        $noofrows = self::$db->num_rows($result1);

        if ($noofrows) {
            while ($resultrow = self::$db->fetch_array($result1)) {
                $fieldcolname = $resultrow["columnname"];
                $tablename = $resultrow["tablename"];
                $fieldname = $resultrow["fieldname"];

                $fld_value = "";
                if (isset($result[$tablename])) {
                    $fld_value = self::$db->query_result($result[$tablename], 0, $fieldcolname);
                }
                $focus->column_fields[$fieldname] = $fld_value;
            }
        }
        $focus->column_fields["record_id"] = $record;
        $focus->column_fields["record_module"] = $module;
    }

    /**
     * @param string      $module
     * @param CRMEntity   $focus
     * @param bool|string $isRelated
     * @param bool|string $inventoryCurrency
     * @param bool        $isRecipient
     * @param string      $related
     *
     * @return array|bool
     * @throws Exception
     */
    private function replaceFieldsToContent($module, $focus, $isRelated = false, $inventoryCurrency = false, $isRecipient = false, $related = 'r-')
    {
        $convEntity = $module;
        $record = !empty($focus->id) ? $focus->id : null;

        if ($inventoryCurrency) {
            $inventory_content = [];
        }

        if (false === $isRelated) {
            $related = $isRecipient ? '' : 's-';
        } elseif (true !== $isRelated) {
            $convEntity = $isRelated . '-' . $convEntity;
        }

        $recordStructure = $this->getRecordStructure($module, $record);
        $recordModel = $recordStructure->getRecord();
        $structureValues = $recordStructure->getStructure();

        foreach ($structureValues as $blockFields) {
            foreach ($blockFields as $fieldModel) {
                $fieldName = $fieldModel->get('name');
                $fieldLabel = $fieldModel->get('label');
                $fieldDisplayValue = '';

                if (!empty($focus->id)) {
                    $fieldDisplayValue = $this->getFieldDisplayValue($fieldModel, $inventoryCurrency, $recordModel);
                }

                $label = self::getTranslate($fieldLabel, $module);

                if (!$isRelated) {
                    self::$rep[$this->getVariableLabel($related . $fieldName, 1)] = $label;
                    self::$rep[$this->getVariable($related . $fieldName, 1)] = $fieldDisplayValue;
                }

                self::$rep[$this->getVariableLabel($related . $convEntity . '-' . $fieldName, 1)] = $label;
                self::$rep[$this->getVariableLabel($convEntity . '-' . $fieldName, 1)] = $label;
                self::$rep[$this->getVariableLabel('M_' . $fieldLabel)] = $label;

                if ($inventoryCurrency) {
                    $inventory_content[strtoupper($module . '-' . $fieldName)] = $fieldDisplayValue;
                    $inventory_content[strtoupper($module . '_' . $fieldName)] = $fieldDisplayValue;
                } else {
                    self::$rep[$this->getVariable($related . $convEntity . '-' . $fieldName, 1)] = $fieldDisplayValue;
                }
            }
        }

        if ($inventoryCurrency) {
            return $inventory_content;
        } else {
            $this->replaceContent();
        }

        return true;
    }


    /**
     * @param array    $values
     * @param string   $module
     * @param null|int $record
     *
     * @return array
     */
    public function updateStructureValues(&$values, $module, $record = null)
    {
        $structureValues = $this->getRecordStructureValues($module, $record);

        foreach ($structureValues as $blockLabel => $blockFields) {
            foreach ($blockFields as $fieldName => $field) {
                $values[$blockLabel][$fieldName] = $field;
            }
        }

        return $values;
    }

    /**
     * @param string   $module
     * @param null|int $record
     *
     * @return array
     */
    public function getRecordStructureValues($module, $record = null)
    {
        return $this->getRecordStructure($module, $record)->getStructure();
    }

    /**
     * @param          $module
     * @param null|int $record
     *
     * @return Vtiger_RecordStructure_Model
     */
    public function getRecordStructure($module, $record = null)
    {
        if ($record) {
            $detailViewModel = Vtiger_DetailView_Model::getInstance($module, $record);
            $recordStructure = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($detailViewModel->getRecord(), '');
        } else {
            $moduleModel = Vtiger_Module_Model::getInstance($module);
            $recordStructure = Vtiger_RecordStructure_Model::getInstanceForModule($moduleModel, '');
        }

        return $recordStructure;
    }

    public function getFieldDisplayValue($field, $inventoryCurrency, $recordModel = false)
    {
        $current_user = Users_Record_Model::getCurrentUserModel();
        $fieldValue = $field->get('fieldvalue');
        $fieldDataType = $field->getFieldDataType();

        if ($recordModel && Core_AmountCurrency_Model::isAmountCurrencyField($field)) {
            return Core_AmountCurrency_Model::getDisplayValue(
                $this->formatNumberToEMAIL($fieldValue),
                $recordModel,
                $field->get('name'),
            );
        }

        switch ($fieldDataType) {
            case 'reference':
            case 'owner':
            case 'email':
                $fieldDisplayValue = $field->getEditViewDisplayValue($fieldValue);
                break;
            case 'double':
            case 'currency':
            case 'percentage':
                $fieldDisplayValue = $this->formatNumberToEMAIL($fieldValue);
                break;
            case 'text':
                $fieldDisplayValue = decode_html($field->getDisplayValue($fieldValue));
                break;
            default:
                if (self::$focus && !empty(self::$focus->id)) {
                    $fieldDisplayValue = $field->getDisplayValue($fieldValue, self::$focus->id);
                } else {
                    $fieldDisplayValue = $field->getDisplayValue($fieldValue);
                }
                break;
        }

        return $fieldDisplayValue;
    }

    private function formatNumberToEMAIL($value)
    {
        $number = "";
        if (is_numeric($value)) {
            $number = number_format($value, (int)self::$decimals, self::$decimal_point, self::$thousands_separator);
        }

        return $number;
    }

    private function convertRelatedModule()
    {
        $field_inf = "_fieldinfo_cache";
        $fieldModRel = $this->GetFieldModuleRel();
        $module_tabid = getTabId(self::$module);
        $Query_Parr = ['3', '64', $module_tabid];
        $sql = 'SELECT fieldid, fieldname, uitype, columnname FROM vtiger_field WHERE (displaytype != ? OR fieldid = ?) AND tabid = ?';
        $result = self::$db->pquery($sql, $Query_Parr);
        $num_rows = self::$db->num_rows($result);

        if ($num_rows > 0) {
            while ($row = self::$db->fetch_array($result)) {
                $columnname = $row["columnname"];
                $fk_record = self::$focus->column_fields[$row["fieldname"]];
                $related_module = $this->getUITypeRelatedModule($row["uitype"], $fk_record);

                if (!empty($related_module) && vtlib_isModuleActive($related_module)) {
                    $tabid = getTabId($related_module);
                    $temp = &VTCacheUtils::$$field_inf;
                    unset($temp[$tabid]);
                    $focus2 = CRMEntity::getInstance($related_module);
                    if ($fk_record != "" && $fk_record != "0") {
                        $result_delete = self::$db->pquery("SELECT deleted FROM vtiger_crmentity WHERE crmid=? AND deleted=?", [$fk_record, "0"]);
                        if (self::$db->num_rows($result_delete) > 0) {
                            $focus2->retrieve_entity_info($fk_record, $related_module);
                            $focus2->id = $fk_record;
                        }
                    }
                    self::$rep["$" . "r-" . strtolower($related_module) . "-crmid$"] = $focus2->id;
                    self::$rep["$" . "r-" . strtolower($columnname) . "-crmid$"] = $focus2->id;
                    self::$rep["$" . "r-" . strtolower($related_module) . "_crmid$"] = $focus2->id;
                    self::$rep["$" . "r-" . strtolower($columnname) . "_crmid$"] = $focus2->id;

                    $createdTime = new DateTimeField($focus2->column_fields['createdtime']);
                    $displayValueCreated = $createdTime->getDisplayDateTimeValue();
                    $modifiedTime = new DateTimeField($focus2->column_fields['modifiedtime']);
                    $displayValueModified = $modifiedTime->getDisplayDateTimeValue();

                    self::$rep["$" . "r-" . strtolower($related_module) . "-createdtime-datetime$"] = $displayValueCreated;
                    self::$rep["$" . "r-" . strtolower($columnname) . "-createdtime-datetime$"] = $displayValueCreated;
                    self::$rep["$" . "r-" . strtolower($related_module) . "-modifiedtime-datetime$"] = $displayValueModified;
                    self::$rep["$" . "r-" . strtolower($columnname) . "-modifiedtime-datetime$"] = $displayValueModified;
                    self::$rep["$" . "r-" . strtolower($related_module) . "_createdtime_datetime$"] = $displayValueCreated;
                    self::$rep["$" . "r-" . strtolower($columnname) . "_createdtime_datetime$"] = $displayValueCreated;
                    self::$rep["$" . "r-" . strtolower($related_module) . "_modifiedtime_datetime$"] = $displayValueModified;
                    self::$rep["$" . "r-" . strtolower($columnname) . "_modifiedtime_datetime$"] = $displayValueModified;

                    if (isset($related_module)) {
                        $entityImg = "";
                        switch ($related_module) {
                            case "Contacts":
                                $entityImg = $this->getContactImage($focus2->id, self::$site_url);
                                break;
                            case "Products":
                                $entityImg = $this->getProductImage($focus2->id, self::$site_url);
                                break;
                        }
                        self::$rep['$r-' . strtolower($related_module) . '-imagename$'] = $entityImg;
                        self::$rep['$r-' . strtolower($columnname) . '-imagename$'] = $entityImg;
                        self::$rep['$r-' . strtolower($columnname) . '-' . strtolower($related_module) . '-imagename$'] = $entityImg;
                    }
                    $this->replaceContent();
                    $this->replaceFieldsToContent($related_module, $focus2, true);
                    $this->replaceFieldsToContent($related_module, $focus2, $columnname);
                    unset($focus2);
                }
                if ($row["uitype"] == "68") {
                    $fieldModRel[$row["fieldid"]][] = "Contacts";
                    $fieldModRel[$row["fieldid"]][] = "Accounts";
                }
                if (isset($fieldModRel[$row["fieldid"]])) {
                    foreach ($fieldModRel[$row["fieldid"]] as $idx => $relMod) {
                        if ($relMod == $related_module) {
                            continue;
                        }
                        $tmpTabId = getTabId($relMod);
                        $temp = &VTCacheUtils::$$field_inf;
                        unset($temp[$tmpTabId]);
                        if (!empty($tmpTabId) && vtlib_isModuleActive($relMod) && file_exists('modules/' . $relMod . '/' . $relMod . '.php')) {
                            $tmpFocus = CRMEntity::getInstance($relMod);
                            self::$rep["$" . "r-" . strtolower($relMod) . "-crmid$"] = $tmpFocus->id;
                            self::$rep["$" . "r-" . strtolower($columnname) . "-crmid$"] = $tmpFocus->id;
                            self::$rep["$" . "r-" . strtolower($relMod) . "_crmid$"] = $tmpFocus->id;
                            self::$rep["$" . "r-" . strtolower($columnname) . "_crmid$"] = $tmpFocus->id;

                            $createdTime = new DateTimeField($tmpFocus->column_fields['createdtime']);
                            $displayValueCreated = $createdTime->getDisplayDateTimeValue();
                            $modifiedTime = new DateTimeField($tmpFocus->column_fields['modifiedtime']);
                            $displayValueModified = $modifiedTime->getDisplayDateTimeValue();

                            self::$rep["$" . "r-" . strtolower($relMod) . "-createdtime-datetime$"] = $displayValueCreated;
                            self::$rep["$" . "r-" . strtolower($columnname) . "-createdtime-datetime$"] = $displayValueCreated;
                            self::$rep["$" . "r-" . strtolower($relMod) . "-modifiedtime-datetime$"] = $displayValueModified;
                            self::$rep["$" . "r-" . strtolower($columnname) . "-modifiedtime-datetime$"] = $displayValueModified;
                            self::$rep["$" . "r-" . strtolower($relMod) . "_createdtime_datetime$"] = $displayValueCreated;
                            self::$rep["$" . "r-" . strtolower($columnname) . "_createdtime_datetime$"] = $displayValueCreated;
                            self::$rep["$" . "r-" . strtolower($relMod) . "_modifiedtime_datetime$"] = $displayValueModified;
                            self::$rep["$" . "r-" . strtolower($columnname) . "_modifiedtime_datetime$"] = $displayValueModified;

                            $this->replaceFieldsToContent($relMod, $tmpFocus, true);
                            $this->replaceFieldsToContent($relMod, $tmpFocus, $columnname);
                            unset($tmpFocus);
                        }
                    }
                }
            }
        }
    }

    private function getInventoryCurrencyInfoCustom($module, $focus)
    {
        $record_id = "";
        $inventory_table = self::$inventory_table_array[$module];
        $inventory_id = self::$inventory_id_array[$module];
        if (!empty($focus->id)) {
            $record_id = $focus->id;
        }

        return $this->getInventoryCurrencyInfoCustomArray($inventory_table, $inventory_id, $record_id);
    }

    private function getFieldValue($efocus, $emodule, $fieldname, $value, $UITypes, $inventory_currency = false)
    {
        return $this->getFieldValueUtils(
            $efocus,
            $emodule,
            $fieldname,
            $value,
            $UITypes,
            $inventory_currency,
            self::$ignored_picklist_values,
            self::$def_charset,
            self::$decimals,
            self::$decimal_point,
            self::$thousands_separator,
            self::$language
        );
    }

    private function handleRowbreak()
    {
        EMAILMaker_EMAILMaker_Model::getSimpleHtmlDomFile();
        $html = str_get_html(self::$content);
        $toSkip = 0;
        if (is_array($html->find("rowbreak"))) {
            foreach ($html->find("rowbreak") as $pb) {
                if ($pb->outertext == self::$rowbreak) {
                    $tmpPb = $pb;
                    while ($tmpPb != null && $tmpPb->tag != "td") {
                        $tmpPb = $tmpPb->parent();
                    }
                    if ($tmpPb->tag == "td") {
                        if ($toSkip > 0) {
                            $toSkip--;
                            continue;
                        }
                        $prev_sibling = $tmpPb->prev_sibling();
                        $prev_sibling_styles = [];
                        while ($prev_sibling != null) {
                            $prev_sibling_styles[] = $this->getDOMElementAtts($prev_sibling);
                            $prev_sibling = $prev_sibling->prev_sibling();
                        }
                        $next_sibling = $tmpPb->next_sibling();
                        $next_sibling_styles = [];
                        while ($next_sibling != null) {
                            $next_sibling_styles[] = $this->getDOMElementAtts($next_sibling);
                            $next_sibling = $next_sibling->next_sibling();
                        }
                        $partsArr = explode(self::$rowbreak, $tmpPb->innertext);
                        for ($i = 0; $i < (count($partsArr) - 1); $i++) {
                            $tmpPb->innertext = $partsArr[$i];
                            $addition = '<tr>';
                            for ($j = 0; $j < count($prev_sibling_styles); $j++) {
                                $addition .= '<td ' . $prev_sibling_styles[$j] . '>&nbsp;</td>';
                            }
                            $addition .= '<td style="' . $tmpPb->getAttribute("style") . '">' . $partsArr[$i + 1] . '</td>';
                            for ($j = 0; $j < count($next_sibling_styles); $j++) {
                                $addition .= '<td ' . $next_sibling_styles[$j] . '>&nbsp;</td>';
                            }
                            $addition .= '</tr>';
                            $tmpPb->parent()->outertext = $tmpPb->parent()->outertext . $addition;
                        }
                        $toSkip = count($partsArr) - 2;
                    }
                }
            }
            self::$content = $html->save();
        }
    }

    protected function replaceTermsAndConditions()
    {
        $value = Core_Utils_Helper::getTermsAndConditions(self::$module);

        if (empty($value)) {
            $value = Core_Utils_Helper::getTermsAndConditions('Inventory');
        }

        self::$rep['$TERMS_AND_CONDITIONS$'] = nl2br($value);
    }

    /**
     * @throws Exception
     */
    public function replaceCompanyFields(): void
    {
        $userId = intval(self::$focus->column_fields['assigned_user_id'] ?? Users_Record_Model::getCurrentUserModel()->getId());
        $fields = Core_TemplateContent_Helper::getCompanyFields($userId, self::$language);

        self::$rep = array_merge(self::$rep, $fields);
    }

    /**
     * @throws Exception
     */
    private function replaceUserCompanyFields($convert_source): void
    {
        $this->replaceCompanyFields();
        $this->replaceTermsAndConditions();

        $current_user = Users_Record_Model::getCurrentUserModel();

        if ($convert_source) {
            //assigned user fields
            $user_row = [];
            $assigned_user_id = "";
            if (self::$focus->column_fields["assigned_user_id"] != "") {
                $user_res = self::$db->pquery("SELECT * FROM vtiger_users WHERE id = ?", [self::$focus->column_fields["assigned_user_id"]]);
                $num_user_rows = self::$db->num_rows($user_res);
                if ($num_user_rows > 0) {
                    $user_row = self::$db->fetchByAssoc($user_res);
                    $assigned_user_id = self::$focus->column_fields["assigned_user_id"];
                }
            }

            self::$rep["$" . "s-user_crmid$"] = $assigned_user_id;

            $this->replaceContent();
            $this->replaceUserData($assigned_user_id, $user_row, "s");
            $focus_user = CRMEntity::getInstance("Users");

            if (!empty($assigned_user_id)) {
                $focus_user->id = $assigned_user_id;
                $this->retrieve_entity_infoCustom($focus_user, $focus_user->id, "Users");
            }
            $this->replaceFieldsToContent("Users", $focus_user, false);
        }

        $luserid = $this->get("luserid");
        if (!$luserid) {
            $luserid = $current_user->id;
        }
        self::$rep["$" . "l-user_crmid$"] = $luserid;
        if ($luserid == $current_user->id) {
            $this->replaceUserData($current_user->id, $current_user->column_fields, "l");
        }
        $curr_user_focus = CRMEntity::getInstance("Users");
        $curr_user_focus->id = $luserid;
        $this->retrieve_entity_infoCustom($curr_user_focus, $curr_user_focus->id, "Users");
        if ($luserid != $current_user->id) {
            $this->replaceUserData($current_user->id, $curr_user_focus->column_fields, "l");
        }
        $this->replaceFieldsToContent("Users", $curr_user_focus, true, false, false, "l-");
        self::$rep["$" . "l-users_crmid$"] = $curr_user_focus->id;

        $muserid = $this->get("muserid");
        if ($muserid) {
            $modifiedby_user_res_sql = "WHERE vtiger_users.id = ?";
            $modifiedby_user_res_data = [$muserid];
        } else {
            $modifiedby_user_res_sql = "INNER JOIN vtiger_crmentity ON vtiger_crmentity.modifiedby = vtiger_users.id WHERE vtiger_crmentity.crmid = ?";
            $modifiedby_user_res_data = [self::$focus->id];
        }
        $modifiedby_user_res = self::$db->pquery("SELECT vtiger_users.* FROM vtiger_users " . $modifiedby_user_res_sql, $modifiedby_user_res_data);
        $modifiedby_user_row = self::$db->fetchByAssoc($modifiedby_user_res);

        $this->replaceUserData($modifiedby_user_row["id"], $modifiedby_user_row, "m");
        $modifiedby_user_focus = CRMEntity::getInstance("Users");
        $modifiedby_user_focus->id = $modifiedby_user_row["id"];
        $this->retrieve_entity_infoCustom($modifiedby_user_focus, $modifiedby_user_focus->id, "Users");
        $this->replaceFieldsToContent("Users", $modifiedby_user_focus, true, false, false, 'm-');
        self::$rep["$" . "m-users_crmid$"] = $modifiedby_user_focus->id;

        $smcreatorid_user_res = self::$db->pquery(
            "SELECT vtiger_users.* FROM vtiger_users INNER JOIN vtiger_crmentity ON vtiger_crmentity.creator_user_id = vtiger_users.id  WHERE  vtiger_crmentity.crmid = ?",
            [self::$focus->id]
        );
        $smcreatorid_user_row = self::$db->fetchByAssoc($smcreatorid_user_res);
        $this->replaceUserData($smcreatorid_user_row["id"], $smcreatorid_user_row, "c");
        $smcreatorid_user_focus = CRMEntity::getInstance("Users");
        $smcreatorid_user_focus->id = $smcreatorid_user_row["id"];
        $this->retrieve_entity_infoCustom($smcreatorid_user_focus, $smcreatorid_user_focus->id, "Users");
        $this->replaceFieldsToContent("Users", $smcreatorid_user_focus, true, false, false, 'c-');
        self::$rep["$" . "c-users_crmid$"] = $smcreatorid_user_focus->id;

        $this->replaceContent();
    }

    private function replaceUserData($id, $data, $type)
    {
        $Fields = $this->getUserFieldsForPDF();
        foreach ($Fields as $n => $v) {
            $val = $this->getUserValue($v, $data);
            self::$rep["$" . $type . "-user_" . $n . "$"] = $val;
            self::$rep["$" . $type . "-users_" . $n . "$"] = $val;
        }
        $currency_id = $this->getUserValue("currency_id", $data);
        $currency_info = $this->getInventoryCurrencyInfoCustomArray('', '', $currency_id);
        self::$rep["$" . $type . "-users-currency_name$"] = $currency_info["currency_name"];
        self::$rep["$" . $type . "-users-currency_code$"] = $currency_info["currency_code"];
        self::$rep["$" . $type . "-users-currency_symbol$"] = $currency_info["currency_symbol"];
        $this->replaceContent();
    }

    private function replaceLabels()
    {
        $app_lang_array = Vtiger_Language_Handler::getModuleStringsFromFile(self::$language);
        $mod_lang_array = Vtiger_Language_Handler::getModuleStringsFromFile(self::$language, self::$module);
        $app_lang = $app_lang_array["languageStrings"];
        $mod_lang = $mod_lang_array["languageStrings"];

        [$custom_lang, $languages] = $this->EMAILMaker->GetCustomLabels();
        $currLangId = "";
        foreach ($languages as $langId => $langVal) {
            if ($langVal["prefix"] == self::$language) {
                $currLangId = $langId;
                break;
            }
        }

        self::$rep["%G_Qty%"] = $app_lang["Quantity"];
        self::$rep["%G_Subtotal%"] = $app_lang["Sub Total"];
        self::$rep["%M_LBL_VENDOR_NAME_TITLE%"] = $app_lang["Vendor Name"];
        $this->replaceContent();

        if (strpos(self::$content, "%G_") !== false) {
            foreach ($app_lang as $key => $value) {
                self::$rep["%G_" . $key . "%"] = $value;
            }
            $this->replaceContent();
        }
        if (strpos(self::$content, "%M_") !== false) {
            foreach ($mod_lang as $key => $value) {
                self::$rep["%M_" . $key . "%"] = $value;
            }
            $this->replaceContent();
            foreach ($app_lang as $key => $value) {
                self::$rep["%M_" . $key . "%"] = $value;
            }
            if (self::$module == "SalesOrder") {
                self::$rep["%G_SO Number%"] = $mod_lang["SalesOrder No"];
            }
            if (self::$module == "Invoice") {
                self::$rep["%G_Invoice No%"] = $mod_lang["Invoice No"];
            }
            self::$rep["%M_Grand Total%"] = vtranslate('Grand Total', self::$module);
            $this->replaceContent();
        }
        if (strpos(self::$content, "%C_") !== false) {
            foreach ($custom_lang as $key => $value) {
                self::$rep["%" . $value->GetKey() . "%"] = $value->GetLangValue($currLangId);
            }
            $this->replaceContent();
        }
        if (count(self::$relBlockModules) > 0) {
            $services_lang = return_specified_module_language(self::$language, "Services");
            $contacts_lang = return_specified_module_language(self::$language, "Contacts");
            foreach (self::$relBlockModules as $relBlockModule) {
                if ($relBlockModule != "") {
                    $relMod_lang = return_specified_module_language(self::$language, $relBlockModule);
                    $r_rbm_upper = "%r-" . strtolower($relBlockModule);
                    self::$rep[$r_rbm_upper . "_Service Name%"] = $services_lang["Service Name"];
                    self::$rep[$r_rbm_upper . "_Secondary Email%"] = $contacts_lang["Secondary Email"];

                    $LD = $this->getRelBlockLabels();
                    foreach ($LD as $lkey => $llabel) {
                        self::$rep[$r_rbm_upper . "_" . $lkey . "%"] = $app_lang[$llabel];
                    }
                    $rl_res = self::$db->pquery(
                        "SELECT vtiger_field.fieldlabel FROM vtiger_field INNER JOIN vtiger_tab ON vtiger_tab.tabid = vtiger_field.tabid WHERE vtiger_tab.name = ?",
                        [$relBlockModule]
                    );
                    while ($rl_row = self::$db->fetchByAssoc($rl_res)) {
                        $key = $rl_row["fieldlabel"];

                        if ($relMod_lang[$key]) {
                            $value = $relMod_lang[$key];
                        } elseif ($app_lang[$key]) {
                            $value = $app_lang[$key];
                        } else {
                            $value = $key;
                        }
                        self::$rep[$r_rbm_upper . "_" . htmlentities($key, ENT_QUOTES, self::$def_charset) . "%"] = $value;
                        self::$rep["%R_" . strtoupper($relBlockModule) . "_" . htmlentities($key, ENT_QUOTES, self::$def_charset) . "%"] = $value;
                    }
                    if ($relBlockModule == "Products") {
                        self::$rep[$r_rbm_upper . "_LBL_LIST_PRICE%"] = $app_lang["LBL_LIST_PRICE"];
                    }
                    $this->replaceContent();
                }
            }
        }
    }

    private function replaceCustomFunctions($after = "")
    {
        if (is_numeric(strpos(self::$content, '[CUSTOMFUNCTION' . strtoupper($after) . '|'))) {
            vglobal('its4you_main_focus', self::$focus);
            $focus = self::$focus;
            $customFunctions = new EMAILMaker_AllowedFunctions_Helper();
            $Allowed_Functions = $customFunctions->getAllowedFunctions();
            vglobal('PDFMaker_template_id', 'email');

            foreach (glob('modules/EMAILMaker/resources/functions/*.php') as $file) {
                include_once $file;
            }

            $startFunctions = explode('[CUSTOMFUNCTION' . strtoupper($after) . '|', self::$content);
            $content = $startFunctions[0];

            foreach ($startFunctions as $function) {
                $endFunction = explode('|CUSTOMFUNCTION' . strtoupper($after) . ']', $function);
                $html = $endFunction[0];

                if (!empty($html)) {
                    $Params = $this->getCustomfunctionParams($html);
                    $func = $Params[0];
                    unset($Params[0]);

                    if (in_array($func, $Allowed_Functions)) {
                        $content .= call_user_func_array($func, $Params);
                    }
                }

                $content .= $endFunction[1];
            }

            self::$content = $content;
        }
    }

    private function fixImg()
    {
        EMAILMaker_EMAILMaker_Model::getSimpleHtmlDomFile();
        $html = str_get_html(self::$content);
        $surl = self::$site_url;

        if ($surl[strlen($surl) - 1] != "/") {
            $surl = $surl . "/";
        }
        $i = 1;
        if (is_array($html->find("img"))) {
            foreach ($html->find("img") as $img) {
                if (strpos($img->src . "/", $surl) === 0) {
                    $newPath = str_replace($surl . "/", "", $img->src);
                } elseif (strpos($img->src, $surl) === 0) {
                    $newPath = str_replace($surl, "", $img->src);
                } else {
                    $newPath = $img->src;
                }
                if (file_exists($newPath)) {
                    $img->src = "cid:image" . $i;
                    $Parts = explode(".", $newPath);
                    $img_type = $Parts[count($Parts) - 1];
                    self::$Email_Images["image" . $i] = ["name" => "image" . $i . "." . $img_type, "path" => $newPath];
                    $i++;
                }
            }
        }
        if (is_array($html->find("[background]"))) {
            foreach ($html->find('[background]') as $img) {
                if (strpos($img->background, $surl) === 0) {
                    $newPath = str_replace($surl, "", $img->background);
                    if (strpos($img->src . "/", $surl) === 0) {
                        $newPath = str_replace($surl . "/", "", $img->background);
                    } elseif (strpos($img->src, $surl) === 0) {
                        $newPath = str_replace($surl, "", $img->background);
                    } else {
                        $newPath = $img->background;
                    }

                    if (file_exists($newPath)) {
                        $img->background = "cid:image" . $i;
                        $Parts = explode(".", $newPath);
                        $img_type = $Parts[count($Parts) - 1];
                        self::$Email_Images["image" . $i] = ["name" => "image" . $i . "." . $img_type, "path" => $newPath];
                        $i++;
                    }
                }
            }
        }
        if ($i > 1) {
            self::$content = $html->save();
        }
    }

    public function getSubject()
    {
        return self::$subject;
    }

    public function getBody()
    {
        return self::$body;
    }

    public function getBodyWithStyles()
    {
        $templateBody = $this->getBody();
        $templateId = self::$templateid;

        if (!empty($templateId) && vtlib_isModuleActive('ITS4YouStyles') && class_exists('ITS4YouStyles_Module_Model')) {
            $templateBody = (new ITS4YouStyles_Module_Model())->addStyles($templateBody, $templateId, 'EMAILMaker');
        }

        return $templateBody;
    }

    public function getPreview()
    {
        return self::$preview;
    }

    public function getAttachments()
    {
        $templateAttachments = $this->getAttachmentsForId(self::$templateid);
        $recordsAttachments = $this->getAttachmentsForRecord();
        $commentAttachments = $this->getAttachmentsForContent();

        return array_merge($templateAttachments, $recordsAttachments, $commentAttachments);
    }

    public function getAttachmentsForContent(): array
    {
        if (empty(self::$recordId)) {
            return [];
        }

        $body = $this->getBody();
        $variables = ModComments_Module_Model::$commentAttachmentVariables;
        $attachments = false;
        $limit = 0;

        foreach ($variables as $variable) {
            if (str_contains($body, $variable)) {
                $attachments = true;
                $limit = ModComments_Module_Model::$commentFieldsLimit[trim($variable, '$')];
                break;
            }
        }

        return $attachments ? ModComments_Record_Model::getCommentsAttachmentsByRecord(self::$recordId, $limit) : [];
    }

    public function getAttachmentsForRecord()
    {
        if (empty(self::$recordId) || !self::$load_related_documents || !class_exists('ITS4YouEmails_Attachment_Model')) {
            return [];
        }

        $folderIds = self::$folders_related_documents;
        $attachments = [];
        $documents = ITS4YouEmails_Attachment_Model::getParentRecords(self::$recordId);

        /** @var Documents_Record_Model $documentRecord */
        foreach ($documents as $document) {
            if (!empty($folderIds)) {
                if (in_array($document['folderid'], $folderIds)) {
                    $attachments[] = $document['crmid'];
                }
            } else {
                $attachments[] = $document['crmid'];
            }
        }

        return $attachments;
    }

    public function getEmailImages($convert_recipient = true)
    {
        return self::$Email_Images;
    }

    public static function getTranslate($label, $module = 'EMAILMaker')
    {
        return Vtiger_Language_Handler::getTranslatedString($label, $module, self::$language);
    }
}
