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
 * PDF Maker (free edition) operations used by the core webservice handlers (pdf_templates, pdf_generate).
 * PDF Maker Pro ships its own class with the same public API and return shapes; keep both editions aligned.
 * The free edition has one template per inventory module: a template id from getTemplates() is required,
 * and generation renders that module template.
 */
class PDFMaker_Webservice_Model
{
    public const ERROR_INVALID_PARAMETER = 'INVALID_PARAMETER';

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
}
