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
 * Webservice operation `email_options`: what the session user can send for a record (recipients, sender,
 * languages, EMAIL Maker templates and PDF Maker templates that can be attached).
 *
 * @param string $record Webservice record id, e.g. "12x5".
 * @param Users $user Session user.
 * @return array
 * @throws Exception On access or parameter errors.
 */
function vtws_email_options($record, $user)
{
    [$recordId, $moduleName] = Core_Webservice_Helper::getRecordInfo((string)$record);

    return ['record' => (string)$record, 'module' => $moduleName]
        + ITS4YouEmails_Webservice_Model::getInstance()->getOptions($recordId, $moduleName);
}

/**
 * Webservice operation `email_prepare`: renders an EMAIL Maker template for a record (and a recipient) without sending.
 *
 * @param string $record Webservice record id.
 * @param string $template_id EMAIL Maker template id from email_options.
 * @param string $language Language prefix; empty for the user's language.
 * @param string $recipient Recipient id from email_options; empty to keep recipient placeholders.
 * @param Users $user Session user.
 * @return array
 * @throws Exception On access or parameter errors.
 */
function vtws_email_prepare($record, $template_id, $language, $recipient, $user)
{
    [$recordId, $moduleName] = Core_Webservice_Helper::getRecordInfo((string)$record);

    return ['record' => (string)$record]
        + ITS4YouEmails_Webservice_Model::getInstance()->getPreparedContent($recordId, $moduleName, (string)$template_id, (string)$language, (string)$recipient);
}

/**
 * Webservice operation `email_send`: sends an e-mail for a record and saves it as an e-mail related to the record.
 *
 * @param string $record Webservice record id.
 * @param string $template_id EMAIL Maker template id; empty for a plain e-mail.
 * @param string $language Language prefix; empty for the user's language.
 * @param string $to Comma-separated recipient ids from email_options and/or e-mail addresses.
 * @param string $cc Comma-separated copy recipients.
 * @param string $pdf_template_ids Comma-separated PDF Maker template ids to attach.
 * @param string $subject Subject; optional with a template.
 * @param string $body Body; optional with a template.
 * @param Users $user Session user.
 * @return array
 * @throws Exception On access or parameter errors.
 */
function vtws_email_send($record, $template_id, $language, $to, $cc, $pdf_template_ids, $subject, $body, $user)
{
    [$recordId, $moduleName] = Core_Webservice_Helper::getRecordInfo((string)$record);

    return ['record' => (string)$record]
        + ITS4YouEmails_Webservice_Model::getInstance()->sendEmail(
            $recordId,
            $moduleName,
            (string)$template_id,
            (string)$language,
            (string)$to,
            (string)$cc,
            (string)$pdf_template_ids,
            (string)$subject,
            (string)$body
        );
}
