<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Webservice operation `pdf_templates`: PDF Maker templates the session user may use for a record.
 * PDF Maker free and Pro ship PDFMaker_Webservice_Model with the same API.
 *
 * @param string $record Webservice record id, e.g. "13x5".
 * @param Users $user Session user.
 * @return array{record: string, module: string, templates: array, languages: array, default_language: string, can_save_document: bool}
 * @throws Exception On access or parameter errors.
 */
function vtws_pdf_templates($record, $user)
{
    [$recordId, $moduleName] = Core_Webservice_Helper::getRecordInfo((string)$record);
    $pdfMaker = vtws_pdf_get_model();

    return [
        'record' => (string)$record,
        'module' => $moduleName,
        'templates' => $pdfMaker->getTemplates($recordId),
        'languages' => $pdfMaker->getLanguages(),
        'default_language' => Core_Webservice_Helper::getDefaultLanguage(),
        'can_save_document' => $pdfMaker->canSaveDocument(),
    ];
}

/**
 * Webservice operation `pdf_generate`: generates a PDF from a template and saves it as a Document related to the record.
 *
 * @param string $record Webservice record id.
 * @param string $template_id PDF Maker template id from pdf_templates.
 * @param string $language Language prefix; empty for the user's language.
 * @param string $title Document title; empty for the file name.
 * @param Users $user Session user.
 * @return array{record: string, template_id: string, language: string, document_id: string, file_name: string, url: string}
 * @throws Exception On access or parameter errors.
 */
function vtws_pdf_generate($record, $template_id, $language, $title, $user)
{
    [$recordId] = Core_Webservice_Helper::getRecordInfo((string)$record);
    $language = Core_Webservice_Helper::getLanguage((string)$language);
    $document = vtws_pdf_get_model()->generateDocument($recordId, (int)$template_id, $language, (string)$title);

    return [
        'record' => (string)$record,
        'template_id' => (string)(int)$template_id,
        'language' => $language,
        'document_id' => Core_Webservice_Helper::getWebserviceId('Documents', (int)$document['document_id']),
        'file_name' => $document['file_name'],
        'url' => Core_Webservice_Helper::getDetailUrl('Documents', (int)$document['document_id']),
    ];
}

/**
 * Returns the PDF Maker webservice model of the installed edition.
 *
 * @return PDFMaker_Webservice_Model
 * @throws WebServiceException ACCESS_DENIED when PDF Maker is inactive or does not provide the model.
 */
function vtws_pdf_get_model()
{
    if (!vtlib_isModuleActive('PDFMaker') || !class_exists('PDFMaker_Webservice_Model')) {
        throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'PDF Maker is not available in this CRM.');
    }

    return PDFMaker_Webservice_Model::getInstance();
}
