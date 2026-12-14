<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

require_once 'include/Webservices/WebServiceError.php';
require_once 'include/Webservices/WebServiceErrorCode.php';

/**
 * PDF Maker (free edition) operations used by the core webservice handlers (pdf_templates, pdf_generate and the
 * template operations template_variables, pdf_template_create, template_get, template_update, template_restore).
 * PDF Maker Pro ships its own class with the same public API and return shapes; keep both editions aligned.
 * The free edition has one template per inventory module: a template id from getTemplates() is required,
 * and generation renders that module template.
 */
class PDFMaker_Webservice_Model
{
    public const ERROR_INVALID_PARAMETER = 'INVALID_PARAMETER';
    public const MAKER = 'pdf';

    /** Keys template_update accepts in the free edition. */
    public const UPDATE_KEYS = ['description', 'body', 'header', 'footer', 'format', 'orientation', 'margins', 'accept_unknown', 'check_only'];

    /** Keys only PDF Maker Pro can change. */
    public const PRO_KEYS = ['name', 'file_name', 'sharing', 'members', 'is_default', 'is_active'];

    /** Settings columns a restore never changes. */
    public const RESTORE_SKIP_SETTINGS = ['templateid', 'owner', 'sharingtype', 'is_portal', 'is_listview'];

    /** Largest size in bytes of the header and footer columns (TEXT). */
    public const MAX_HEADER_FOOTER_BYTES = 65535;

    /**
     * Returns a new instance of the webservice model.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return new self();
    }

    /**
     * Returns the templates the current user may use for the record.
     *
     * @param int $recordId CRM record id
     * @return array list of ['id' => string, 'name' => string, 'description' => string, 'default' => bool]
     * @throws Exception
     */
    public function getTemplates(int $recordId): array
    {
        $moduleName = $this->getAuthorizedRecordModule($recordId);
        $templates = [];

        foreach ($this->getAvailableTemplates($moduleName, $recordId) as $templateId => $template) {
            $templates[] = [
                'id' => (string)$templateId,
                'name' => decode_html((string)$template['templatename']),
                'description' => decode_html((string)$template['title']),
                'default' => in_array((string)$template['is_default'], ['1', '3'], true),
            ];
        }

        return $templates;
    }

    /**
     * Returns the active CRM languages, read without the PDF Maker session cache.
     *
     * @return array list of ['code' => string, 'label' => string]
     */
    public function getLanguages(): array
    {
        $languages = [];

        foreach ((array)Vtiger_Language_Handler::getAllLanguages() as $code => $label) {
            $languages[] = [
                'code' => (string)$code,
                'label' => decode_html((string)$label),
            ];
        }

        return $languages;
    }

    /**
     * Tells whether the Documents module is active and the current user may create documents.
     *
     * @return bool
     */
    public function canSaveDocument(): bool
    {
        return vtlib_isModuleActive('Documents') && 'yes' === isPermitted('Documents', 'CreateView');
    }

    /**
     * Generates the PDF from the template and saves it as a Document related to the record.
     * PDF Maker switches the current user language while rendering; it is restored afterwards.
     *
     * @param int    $recordId   CRM record id
     * @param int    $templateId PDF Maker template id from getTemplates()
     * @param string $language   language prefix, empty for the current user's language
     * @param string $title      document title, empty for the file name
     * @return array ['document_id' => int, 'file_name' => string]
     * @throws Exception
     */
    public function generateDocument(int $recordId, int $templateId, string $language = '', string $title = ''): array
    {
        $moduleName = $this->getAuthorizedRecordModule($recordId);
        $templates = $this->getAvailableTemplates($moduleName, $recordId);

        if (!isset($templates[$templateId])) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'This PDF template is not available for the record.');
        }

        if (!$this->canSaveDocument()) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to create documents.');
        }

        $language = $this->getValidLanguage($language);
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $userLanguage = $currentUser->get('language');
        $document = $this->saveDocument($recordId, $moduleName, $templateId, $language, trim($title));
        // PDFMaker_PDFContent_Model changes the current user language while rendering.
        $currentUser->set('language', $userLanguage);

        return $document;
    }

    /**
     * Validates the record and the user's access to it and to PDF Maker.
     *
     * @param int $recordId CRM record id
     * @return string module name of the record
     * @throws Exception
     */
    protected function getAuthorizedRecordModule(int $recordId): string
    {
        if (0 >= $recordId || !isRecordExists($recordId)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'Record not found.');
        }

        $moduleName = (string)getSalesEntityType($recordId);

        if (empty($moduleName) || 'yes' !== isPermitted($moduleName, 'DetailView', $recordId)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to view this record.');
        }

        if (!vtlib_isModuleActive('PDFMaker') || !PDFMaker_PDFMaker_Model::getInstance()->checkPermissions('DETAIL')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to use PDF Maker.');
        }

        $denyReason = $this->getPDFMakerModule()->getPdfExportDenyReason($recordId);

        if (!empty($denyReason)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, trim(strip_tags(decode_html($denyReason))));
        }

        return $moduleName;
    }

    /**
     * Returns the templates of the record module, keyed by template id (the free edition has one per module).
     *
     * @param string $moduleName module of the record
     * @param int    $recordId   CRM record id
     * @return array
     */
    protected function getAvailableTemplates(string $moduleName, int $recordId): array
    {
        return PDFMaker_PDFMaker_Model::getInstance()->getAvailableTemplates($moduleName, false, $recordId);
    }

    /**
     * Returns the requested language or the current user's language when none is given.
     *
     * @param string $language language prefix
     * @return string
     * @throws WebServiceException when the language is not active
     */
    protected function getValidLanguage(string $language): string
    {
        $language = trim($language);

        if ('' === $language) {
            return (string)Vtiger_Language_Handler::getLanguage();
        }

        if (!in_array($language, array_column($this->getLanguages(), 'code'), true)) {
            throw new WebServiceException(self::ERROR_INVALID_PARAMETER, sprintf('Language "%s" is not active in the CRM.', $language));
        }

        return $language;
    }

    /**
     * Creates the Document related to the record and generates the PDF file into it.
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName module of the record
     * @param int    $templateId PDF Maker template id
     * @param string $language   language prefix
     * @param string $title      document title, empty for the file name
     * @return array ['document_id' => int, 'file_name' => string]
     * @throws Exception
     */
    protected function saveDocument(int $recordId, string $moduleName, int $templateId, string $language, string $title): array
    {
        $pdfMaker = new PDFMaker_PDFMaker_Model();
        $records = [$recordId];
        $fileName = $this->getDocumentFileName($pdfMaker, $recordId, $moduleName);
        $documentModuleName = 'Documents';
        $request = new Vtiger_Request([
            'module' => 'PDFMaker',
            'pmodule' => $moduleName,
            'pid' => $recordId,
            'language' => $language,
            'template_ids' => [$templateId],
        ], []);

        $document = Vtiger_Record_Model::getCleanInstance($documentModuleName);

        foreach (Vtiger_Module_Model::getInstance($documentModuleName)->getFields() as $fieldName => $fieldModel) {
            $fieldValue = $fieldModel->getDefaultFieldValue();

            if ('time' === $fieldModel->getFieldDataType()) {
                $fieldValue = Vtiger_Time_UIType::getTimeValueWithSeconds($fieldValue);
            }

            if ($fieldValue) {
                $document->set($fieldName, is_array($fieldValue) ? $fieldValue : trim($fieldValue));
            }
        }

        $document->set('notes_title', '' !== $title ? $title : substr($fileName, 0, -4));
        $document->set('filename', $fileName);
        $document->set('filetype', 'application/pdf');
        $document->set('fileversion', 'I');
        $document->set('filestatus', 'on');
        $document->set('filelocationtype', 'I');
        $document->set('assigned_user_id', Users_Record_Model::getCurrentUserModel()->getId());
        $document->save();
        $documentId = (int)$document->getId();

        $focus = CRMEntity::getInstance($documentModuleName);
        $focus->retrieve_entity_info($documentId, $documentModuleName);
        $focus->id = $documentId;
        $focus->parentid = $recordId;
        $focus->insertintonotesrel($recordId, $documentId);

        $pdfMaker->createPDFAndSaveFile($request, [$templateId], $focus, $records, $fileName, $moduleName, $language);

        // PDF Maker names the file from the record number; read the stored name back.
        $savedDocument = Vtiger_Record_Model::getInstanceById($documentId, $documentModuleName);
        $savedFileName = decode_html((string)$savedDocument->get('filename'));

        return [
            'document_id' => $documentId,
            'file_name' => '' !== $savedFileName ? $savedFileName : $fileName,
        ];
    }

    /**
     * Returns the default PDF file name from the record number field (uitype 4) or a generated name.
     *
     * @param PDFMaker_PDFMaker_Model $pdfMaker
     * @param int                     $recordId   CRM record id
     * @param string                  $moduleName module of the record
     * @return string
     * @throws Exception
     */
    protected function getDocumentFileName(PDFMaker_PDFMaker_Model $pdfMaker, int $recordId, string $moduleName): string
    {
        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);

        foreach ($recordModel->getModule()->getFields() as $fieldName => $fieldModel) {
            if (4 === (int)$fieldModel->get('uitype') && !empty($recordModel->get($fieldName))) {
                return $pdfMaker->generate_cool_uri($recordModel->get($fieldName)) . '.pdf';
            }
        }

        return sprintf('doc_%s%s.pdf', $recordId, date('ymdHi'));
    }

    /**
     * Returns the PDF Maker module model.
     *
     * @return PDFMaker_Module_Model
     */
    protected function getPDFMakerModule(): PDFMaker_Module_Model
    {
        /** @var PDFMaker_Module_Model $moduleModel */
        $moduleModel = Vtiger_Module_Model::getInstance('PDFMaker');

        return $moduleModel;
    }

    /**
     * Returns the variables of a module for PDF templates (template_variables).
     *
     * @param string $moduleName template module
     * @return array
     * @throws Exception
     */
    public function getTemplateVariables(string $moduleName): array
    {
        $this->checkTemplateAccess();
        $moduleName = Core_TemplateWebservice_Helper::getTargetModule($moduleName);

        return Core_TemplateVariables_Model::getInstance(self::MAKER)->getVariables($moduleName);
    }

    /**
     * Creating templates is a PDF Maker Pro feature; the free edition has one template per inventory module.
     *
     * @param array $element template data
     * @return array
     * @throws WebServiceException ACCESS_DENIED
     */
    public function createTemplate(array $element): array
    {
        $this->checkTemplateAccess();

        throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'Creating PDF templates needs PDF Maker Pro.');
    }

    /**
     * Returns the summary, content and backups of a template (template_get).
     *
     * @param int $templateId template id
     * @return array
     * @throws Exception
     */
    public function getTemplate(int $templateId): array
    {
        $this->checkTemplateAccess();
        $rows = $this->getTemplateRows($templateId);
        Core_TemplateWebservice_Helper::getTargetModule((string)$rows['main']['module']);

        return array_merge($this->getTemplateSummary($rows), [
            'content' => [
                'body' => (string)$rows['main']['body'],
                'header' => (string)($rows['settings']['header'] ?? ''),
                'footer' => (string)($rows['settings']['footer'] ?? ''),
            ],
            'backups' => (new Core_TemplateBackup_Model())->getBackups(self::MAKER, $templateId),
        ]);
    }

    /**
     * Changes the given parts and settings of a template after a backup (template_update).
     * The free edition changes description, body, header, footer, format, orientation and margins.
     *
     * @param int   $templateId template id
     * @param array $element    changes
     * @return array
     * @throws Exception
     */
    public function updateTemplate(int $templateId, array $element): array
    {
        $rows = $this->getEditableTemplateRows($templateId);
        $proKeys = array_values(array_filter(self::PRO_KEYS, static fn($key) => array_key_exists($key, $element) && null !== $element[$key]));

        if (!empty($proKeys)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter(sprintf('Changing %s needs PDF Maker Pro.', implode(', ', $proKeys)));
        }

        $unknownKeys = array_values(array_diff(array_keys($element), self::UPDATE_KEYS, self::PRO_KEYS));

        if (!empty($unknownKeys)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter(sprintf('Unknown keys: %s.', implode(', ', $unknownKeys)));
        }

        $moduleName = (string)$rows['main']['module'];
        $removed = [];
        $parts = Core_TemplateWebservice_Helper::getCleanParts($element, ['body', 'header', 'footer'], $removed, [
            'header' => self::MAX_HEADER_FOOTER_BYTES,
            'footer' => self::MAX_HEADER_FOOTER_BYTES,
        ]);
        $main = [];
        $settings = [];
        $description = Core_TemplateWebservice_Helper::getText($element, 'description', Core_TemplateWebservice_Helper::MAX_DESCRIPTION_BYTES);

        if (null !== $description) {
            $main['description'] = $description;
        }

        if (isset($parts['body'])) {
            $main['body'] = $parts['body'];
        }

        foreach (['header', 'footer'] as $part) {
            if (isset($parts[$part])) {
                $settings[$part] = $parts[$part];
            }
        }

        $format = Core_TemplateWebservice_Helper::getPdfFormat($element);
        $orientation = Core_TemplateWebservice_Helper::getPdfOrientation($element);

        if (null !== $format) {
            $settings['format'] = $format;
        }

        if (null !== $orientation) {
            $settings['orientation'] = $orientation;
        }

        foreach ((array)Core_TemplateWebservice_Helper::getPdfMargins($element, false) as $side => $centimetres) {
            $settings['margin_' . $side] = $centimetres;
        }

        if (empty($main) && empty($settings)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter('Nothing to change. Give at least one part or setting.');
        }

        if (!empty($settings) && empty($rows['settings'])) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter('The template has no page settings yet. Open and save it once in PDF Maker, then try again.');
        }

        $this->checkTemplateVariables($moduleName, $parts, (bool)Core_TemplateWebservice_Helper::getBool($element, 'accept_unknown'));

        if (Core_TemplateWebservice_Helper::getBool($element, 'check_only')) {
            return Core_TemplateWebservice_Helper::getCheckOnlyResult([
                'name' => (string)$rows['main']['filename'],
                'module' => $moduleName,
                'used_by_others' => $this->getUsedByOthers($rows),
                'removed' => $removed,
            ]);
        }

        // The backup is written first; saveBackup() throws when it fails, so the template is not changed then.
        $backupId = (new Core_TemplateBackup_Model())->saveBackup(self::MAKER, $templateId, ['main' => $rows['main'], 'settings' => $rows['settings']], Core_TemplateBackup_Model::REASON_UPDATE);
        $this->saveTemplateRows($templateId, $main, $settings);

        return array_merge($this->getTemplateSummary($this->getTemplateRows($templateId)), [
            'backup_id' => (string)$backupId,
            'removed' => $removed,
        ]);
    }

    /**
     * Restores the content and page settings of a template from a backup after backing up its current state
     * (template_restore). Module, owner, sharing and portal flags are never changed.
     *
     * @param int $templateId template id
     * @param int $backupId   backup id, 0 for the newest backup made before a change
     * @return array
     * @throws Exception
     */
    public function restoreTemplate(int $templateId, int $backupId): array
    {
        $rows = $this->getEditableTemplateRows($templateId);
        $backupModel = new Core_TemplateBackup_Model();
        $backup = $backupModel->getBackup(self::MAKER, $templateId, $backupId);
        $main = array_intersect_key($backup['rows']['main'], array_flip(['description', 'body']));
        $settings = array_diff_key((array)($backup['rows']['settings'] ?? []), array_flip(self::RESTORE_SKIP_SETTINGS));
        $settings = array_intersect_key($settings, (array)$rows['settings']);

        if (empty($main) && empty($settings)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter('The backup is empty or damaged. Nothing was changed.');
        }

        // Backups hold HTML saved earlier (also from the editor); it is cleaned like an update before it is written back.
        $removed = [];
        $parts = Core_TemplateWebservice_Helper::getCleanParts([
            'body' => $main['body'] ?? null,
            'header' => $settings['header'] ?? null,
            'footer' => $settings['footer'] ?? null,
        ], ['body', 'header', 'footer'], $removed, [
            'header' => self::MAX_HEADER_FOOTER_BYTES,
            'footer' => self::MAX_HEADER_FOOTER_BYTES,
        ]);

        if (isset($parts['body'])) {
            $main['body'] = $parts['body'];
        }

        foreach (['header', 'footer'] as $part) {
            if (isset($parts[$part])) {
                $settings[$part] = $parts[$part];
            }
        }

        $newBackupId = $backupModel->saveBackup(self::MAKER, $templateId, ['main' => $rows['main'], 'settings' => $rows['settings']], Core_TemplateBackup_Model::REASON_RESTORE);
        $this->saveTemplateRows($templateId, $main, $settings);

        return array_merge($this->getTemplateSummary($this->getTemplateRows($templateId)), [
            'restored_backup_id' => (string)$backup['id'],
            'backup_id' => (string)$newBackupId,
            'removed' => $removed,
        ]);
    }

    /**
     * Requires active PDF Maker, the module privilege and the PDF Maker profile permission.
     *
     * @param string $action PDF Maker profile action: DETAIL or EDIT
     * @return void
     * @throws WebServiceException ACCESS_DENIED
     */
    protected function checkTemplateAccess(string $action = 'DETAIL'): void
    {
        $pdfMaker = PDFMaker_PDFMaker_Model::getInstance();
        $userPrivileges = Users_Privileges_Model::getCurrentUserPrivilegesModel();

        if (!vtlib_isModuleActive('PDFMaker') || !$userPrivileges->hasModulePermission(getTabid('PDFMaker')) || !$pdfMaker->checkPermissions($action)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to use PDF Maker templates.');
        }
    }

    /**
     * Returns the rows of a template the current user may edit.
     *
     * @param int $templateId template id
     * @return array ['main' => array, 'settings' => array]
     * @throws WebServiceException RECORD_NOT_FOUND, ACCESS_DENIED
     */
    protected function getEditableTemplateRows(int $templateId): array
    {
        $this->checkTemplateAccess('EDIT');
        $rows = $this->getTemplateRows($templateId);

        if (!PDFMaker_PDFMaker_Model::getInstance()->isTemplateEditable($templateId)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to change this PDF template.');
        }

        Core_TemplateWebservice_Helper::getTargetModule((string)$rows['main']['module']);

        return $rows;
    }

    /**
     * Returns the stored rows of a template, not HTML-encoded.
     *
     * @param int $templateId template id
     * @return array ['main' => array, 'settings' => array]
     * @throws WebServiceException RECORD_NOT_FOUND for a missing or deleted template
     */
    protected function getTemplateRows(int $templateId): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT * FROM vtiger_pdfmaker WHERE templateid = ? AND deleted = ?', [$templateId, 0]);
        $main = $db->fetchByAssoc($result, -1, false);

        if (empty($main)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'PDF template not found.');
        }

        $result = $db->pquery('SELECT * FROM vtiger_pdfmaker_settings WHERE templateid = ?', [$templateId]);
        $settings = $db->fetchByAssoc($result, -1, false);

        return ['main' => $main, 'settings' => is_array($settings) ? $settings : []];
    }

    /**
     * Writes changed columns of the template and its settings.
     *
     * @param int   $templateId template id
     * @param array $main       vtiger_pdfmaker column => value
     * @param array $settings   vtiger_pdfmaker_settings column => value
     * @return void
     */
    protected function saveTemplateRows(int $templateId, array $main, array $settings): void
    {
        $db = PearDatabase::getInstance();

        foreach (['vtiger_pdfmaker' => $main, 'vtiger_pdfmaker_settings' => $settings] as $table => $data) {
            if (empty($data)) {
                continue;
            }

            $columns = implode(', ', array_map(static fn($column) => '`' . $column . '` = ?', array_keys($data)));
            $db->pquery('UPDATE ' . $table . ' SET ' . $columns . ' WHERE templateid = ?', array_merge(array_values($data), [$templateId]));
        }
    }

    /**
     * Checks the variables of the changed parts against the variables of the template module.
     *
     * @param string $moduleName    template module
     * @param array  $parts         part name => HTML
     * @param bool   $acceptUnknown true when the user confirmed unknown variables
     * @return void
     * @throws Exception
     */
    protected function checkTemplateVariables(string $moduleName, array $parts, bool $acceptUnknown): void
    {
        if (empty($parts)) {
            return;
        }

        $known = Core_TemplateVariables_Model::getKnownVariables(Core_TemplateVariables_Model::getInstance(self::MAKER)->getVariables($moduleName));
        Core_TemplateVariables_Helper::checkVariables(self::MAKER, $moduleName, $parts, $known, $acceptUnknown);
    }

    /**
     * The bundled templates of the free edition are used by every user.
     *
     * @param array $rows template rows
     * @return string[]
     */
    protected function getUsedByOthers(array $rows): array
    {
        return ['template used by all users'];
    }

    /**
     * Returns the template summary shared by get, update and restore.
     *
     * @param array $rows template rows
     * @return array
     */
    protected function getTemplateSummary(array $rows): array
    {
        $main = $rows['main'];
        $settings = $rows['settings'];
        $margins = [];

        foreach (Core_TemplateWebservice_Helper::MARGIN_SIDES as $side) {
            $margins[$side] = (float)($settings['margin_' . $side] ?? 0);
        }

        return [
            'maker' => self::MAKER,
            'id' => (string)$main['templateid'],
            'name' => (string)$main['filename'],
            'module' => (string)$main['module'],
            'description' => (string)$main['description'],
            'sharing' => 'public',
            'members' => [],
            'owner' => Core_TemplateWebservice_Helper::getUserName((int)($settings['owner'] ?? 1)),
            'is_active' => true,
            'is_default' => true,
            'used_by_others' => $this->getUsedByOthers($rows),
            'url' => Core_TemplateWebservice_Helper::getUrl('module=PDFMaker&view=DetailFree&templateid=' . (int)$main['templateid']),
            'format' => (string)($settings['format'] ?? 'A4'),
            'orientation' => (string)($settings['orientation'] ?? 'portrait'),
            'margins_cm' => $margins,
            'file_name' => (string)($settings['file_name'] ?? ''),
        ];
    }
}
