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
 * Webservice operation `template_variables`: variables of a module for PDF Maker or EMAIL Maker templates.
 *
 * @param string $maker  pdf|email
 * @param string $module module name
 * @param Users  $user   session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_template_variables($maker, $module, $user)
{
    return vtws_template_get_model((string)$maker)->getTemplateVariables((string)$module);
}

/**
 * Webservice operation `pdf_template_create`: creates a PDF Maker template (PDF Maker Pro only).
 *
 * @param mixed $element template data (JSON object)
 * @param Users $user    session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_pdf_template_create($element, $user)
{
    return vtws_template_get_model('pdf')->createTemplate(Core_TemplateWebservice_Helper::getElement($element));
}

/**
 * Webservice operation `email_template_create`: creates an EMAIL Maker template.
 *
 * @param mixed $element template data (JSON object)
 * @param Users $user    session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_email_template_create($element, $user)
{
    return vtws_template_get_model('email')->createTemplate(Core_TemplateWebservice_Helper::getElement($element));
}

/**
 * Webservice operation `template_get`: summary, content and backups of a template.
 *
 * @param string $maker pdf|email
 * @param string $id    template id
 * @param Users  $user  session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_template_get($maker, $id, $user)
{
    return vtws_template_get_model((string)$maker)->getTemplate(vtws_template_get_id($id));
}

/**
 * Webservice operation `template_update`: changes the given parts and settings of a template after a backup.
 *
 * @param string $maker   pdf|email
 * @param string $id      template id
 * @param mixed  $element changes (JSON object)
 * @param Users  $user    session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_template_update($maker, $id, $element, $user)
{
    return vtws_template_get_model((string)$maker)->updateTemplate(vtws_template_get_id($id), Core_TemplateWebservice_Helper::getElement($element));
}

/**
 * Webservice operation `template_restore`: restores a template from a backup after backing up its current state.
 *
 * @param string $maker     pdf|email
 * @param string $id        template id
 * @param string $backup_id backup id, empty for the newest backup made before a change
 * @param Users  $user      session user
 * @return array
 * @throws Exception on access or parameter errors
 */
function vtws_template_restore($maker, $id, $backup_id, $user)
{
    $backupId = '' === trim((string)$backup_id) ? 0 : vtws_template_get_id($backup_id, 'backup_id');

    return vtws_template_get_model((string)$maker)->restoreTemplate(vtws_template_get_id($id), $backupId);
}

/**
 * Returns the webservice model of the maker.
 *
 * @param string $maker pdf|email
 * @return PDFMaker_Webservice_Model|EMAILMaker_Webservice_Model
 * @throws WebServiceException INVALID_PARAMETER for an unknown maker, ACCESS_DENIED when the maker is not available
 */
function vtws_template_get_model($maker)
{
    switch (strtolower(trim($maker))) {
        case Core_TemplateVariables_Helper::MAKER_PDF:
            return vtws_pdf_template_get_model();
        case Core_TemplateVariables_Helper::MAKER_EMAIL:
            if (!vtlib_isModuleActive('EMAILMaker') || !class_exists('EMAILMaker_Webservice_Model')) {
                throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'EMAIL Maker is not available in this CRM.');
            }

            return EMAILMaker_Webservice_Model::getInstance();
    }

    throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'maker must be pdf or email.');
}

/**
 * Returns the PDF Maker webservice model of the installed edition when it supports templates.
 *
 * @return PDFMaker_Webservice_Model
 * @throws WebServiceException ACCESS_DENIED when PDF Maker is inactive or its edition has no template operations
 */
function vtws_pdf_template_get_model()
{
    if (!vtlib_isModuleActive('PDFMaker') || !class_exists('PDFMaker_Webservice_Model') || !method_exists('PDFMaker_Webservice_Model', 'getTemplateVariables')) {
        throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'PDF templates cannot be managed in this CRM. Update PDF Maker.');
    }

    return PDFMaker_Webservice_Model::getInstance();
}

/**
 * Validates a positive numeric id.
 *
 * @param mixed  $id   id
 * @param string $name parameter name for the message
 * @return int
 * @throws WebServiceException INVALID_PARAMETER for an invalid id
 */
function vtws_template_get_id($id, $name = 'id')
{
    $id = trim((string)$id);

    if (!ctype_digit($id) || 0 >= (int)$id) {
        throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, sprintf('%s must be a positive number.', $name));
    }

    return (int)$id;
}
