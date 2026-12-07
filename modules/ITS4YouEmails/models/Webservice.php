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
 * E-mail operations used by the core webservice handlers (email_options, email_prepare, email_send) for external
 * assistants such as the ITS4You AI Connector (MCP). E-mails are saved as ITS4YouEmails records and delivered
 * through the same flow as the compose dialog (MassSaveAjax): one e-mail per To recipient, EMAIL Maker templates
 * and PDF Maker attachments are optional. Every step follows the session user's permissions.
 */
class ITS4YouEmails_Webservice_Model
{
    public const MODULE_NAME = 'ITS4YouEmails';

    /** Modules of referenced records whose e-mail addresses are offered as recipients. */
    public const RECIPIENT_MODULES = ['Contacts', 'Accounts', 'Leads', 'Vendors'];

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
     * Returns what the session user can send for the record: permission, sender, recipients, languages,
     * EMAIL Maker templates and PDF Maker templates that can be attached.
     *
     * @param int $recordId CRM record id the user may view.
     * @param string $moduleName Module of the record.
     * @return array ['can_send', 'from', 'recipients', 'languages', 'default_language', 'email_maker', 'pdf_maker']
     * @throws Exception
     */
    public function getOptions(int $recordId, string $moduleName): array
    {
        $emailMaker = ['available' => $this->isEmailMakerAvailable(), 'templates' => []];

        if ($emailMaker['available']) {
            $defaultTemplateId = (string)EMAILMaker_EMAILMaker_Model::getInstance()->GetDefaultTemplateId($moduleName);

            foreach ($this->getEmailTemplates($moduleName, $recordId) as $templateId => $template) {
                $emailMaker['templates'][] = [
                    'id' => (string)$templateId,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'category' => $template['category'],
                    'default' => (string)$templateId === $defaultTemplateId,
                ];
            }
        }

        $pdfMaker = ['available' => $this->isPdfMakerAvailable($recordId), 'templates' => []];

        if ($pdfMaker['available']) {
            foreach (PDFMaker_Webservice_Model::getInstance()->getTemplates($recordId) as $template) {
                $pdfMaker['templates'][] = ['id' => $template['id'], 'name' => $template['name']];
            }
        }

        return [
            'can_send' => null === $this->getSendDenyMessage($recordId),
            'from' => $this->getSenderLabel(),
            'recipients' => array_values($this->getRecipients($recordId, $moduleName)),
            'languages' => Core_Webservice_Helper::getLanguages(),
            'default_language' => Core_Webservice_Helper::getDefaultLanguage(),
            'email_maker' => $emailMaker,
            'pdf_maker' => $pdfMaker,
        ];
    }

    /**
     * Renders the subject and body of an EMAIL Maker template for the record, optionally for one recipient, without sending.
     *
     * @param int $recordId CRM record id the user may view.
     * @param string $moduleName Module of the record.
     * @param string $templateId EMAIL Maker template id from getOptions().
     * @param string $language Language prefix; empty for the user's language.
     * @param string $recipient Recipient id from getOptions(); empty to keep recipient placeholders.
     * @return array ['template_id', 'language', 'subject', 'body_html', 'body_text', 'attachments']
     * @throws Exception
     */
    public function getPreparedContent(int $recordId, string $moduleName, string $templateId, string $language, string $recipient): array
    {
        $emailTemplateId = $this->getEmailTemplateId($moduleName, $recordId, $templateId);
        $language = Core_Webservice_Helper::getLanguage($language);
        $recipientId = null;
        $recipientModule = null;
        $recipient = trim($recipient);

        if ('' !== $recipient) {
            $recipients = $this->getRecipients($recordId, $moduleName);

            if (!isset($recipients[$recipient])) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Unknown recipient ' . $recipient . '. Use a recipient id from email_options.');
            }

            $recipientId = $recipients[$recipient]['crmid'];
            $recipientModule = $recipients[$recipient]['module'];
        }

        $content = EMAILMaker_EMAILContent_Model::getInstanceById($emailTemplateId, $language, $moduleName, $recordId, $recipientId, $recipientModule);
        $content->getContent(null !== $recipientId);
        $body = (string)$content->getBody();

        return [
            'template_id' => (string)$emailTemplateId,
            'language' => $language,
            'subject' => decode_html((string)$content->getSubject()),
            'body_html' => $body,
            'body_text' => Core_Webservice_Helper::convertHtmlToText($body),
            'attachments' => array_values($this->getDocumentNames((array)$content->getAttachments())),
        ];
    }

    /**
     * Sends an e-mail for the record: one ITS4YouEmails record per To recipient, related to the record and its recipients.
     * With a template id the EMAIL Maker template is used (subject and body override it when given); without it
     * a plain e-mail needs a subject and a body. Recipient placeholders are filled per recipient while sending.
     *
     * @param int $recordId CRM record id the user may view.
     * @param string $moduleName Module of the record.
     * @param string $templateId EMAIL Maker template id from getOptions(); empty for a plain e-mail.
     * @param string $language Language prefix; empty for the user's language.
     * @param string $to Comma-separated recipient ids from getOptions() and/or e-mail addresses.
     * @param string $cc Comma-separated copy recipients in the same format.
     * @param string $pdfTemplateIds Comma-separated PDF Maker template ids to attach as generated PDFs.
     * @param string $subject Subject; optional with a template.
     * @param string $body Plain text or HTML body; optional with a template.
     * @return array ['type', 'template_id'?, 'language', 'subject', 'emails', 'attachments']
     * @throws Exception
     */
    public function sendEmail(
        int $recordId,
        string $moduleName,
        string $templateId,
        string $language,
        string $to,
        string $cc,
        string $pdfTemplateIds,
        string $subject,
        string $body
    ): array {
        $this->checkSendPermission($recordId);

        $language = Core_Webservice_Helper::getLanguage($language);
        $recipients = $this->getRecipients($recordId, $moduleName);
        $toRecipients = $this->getPickedRecipients($recipients, $to);
        $ccRecipients = $this->getPickedRecipients($recipients, $cc);

        if (empty($toRecipients)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'At least one recipient is required.');
        }

        $pdfIds = $this->getPdfTemplateIds($recordId, $pdfTemplateIds);
        $emailTemplateId = 0;
        $documentIds = [];

        if ('' === trim($templateId)) {
            if ('' === trim($subject) || '' === trim($body)) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'A plain e-mail needs a subject and a body.');
            }

            $finalSubject = $subject;
            $finalBody = Core_Webservice_Helper::convertTextToHtml($body);
        } else {
            $emailTemplateId = $this->getEmailTemplateId($moduleName, $recordId, $templateId);
            // Recipient placeholders stay in the text; they are filled per recipient while sending.
            $content = EMAILMaker_EMAILContent_Model::getInstanceById($emailTemplateId, $language, $moduleName, $recordId);
            $content->getContent(false);
            $finalSubject = '' !== trim($subject) ? $subject : (string)$content->getSubject();
            $finalBody = '' !== trim($body) ? Core_Webservice_Helper::convertTextToHtml($body) : (string)$content->getBody();
            $documentIds = array_keys($this->getDocumentNames((array)$content->getAttachments()));
        }

        $currentUser = Users_Record_Model::getCurrentUserModel();
        $userLanguage = $currentUser->get('language');
        $sendingId = (int)ITS4YouEmails_Utils_Helper::getSendingId();
        $emails = [];

        foreach ($toRecipients as $toRecipient) {
            $emails[] = $this->saveEmail(
                $sendingId,
                $recordId,
                $toRecipient,
                $ccRecipients,
                $finalSubject,
                $finalBody,
                $emailTemplateId,
                $language,
                $pdfIds,
                $documentIds
            );
        }

        // PDFMaker_PDFContent_Model changes the current user language while rendering attached PDFs.
        $currentUser->set('language', $userLanguage);
        ITS4YouEmails_Utils_Helper::sendEmails($sendingId);
        // Installations that predate the registration in Core_Install_Model::postInstall() get the webservice entity
        // needed for the returned e-mail ids (idempotent).
        vtws_addDefaultModuleTypeEntity(self::MODULE_NAME);

        $result = ['type' => $emailTemplateId ? 'email_maker' : 'plain'];

        if ($emailTemplateId) {
            $result['template_id'] = (string)$emailTemplateId;
        }

        return $result + [
            'language' => $language,
            'subject' => decode_html($finalSubject),
            'emails' => $this->getSendResults($emails),
            'attachments' => $this->getAttachmentNames((int)$emails[0]['id']),
        ];
    }

    /**
     * Returns the reason why the session user may not send e-mails for the record.
     *
     * @param int $recordId CRM record id.
     * @return string|null plain-text reason, null when sending is permitted
     * @throws Exception
     */
    protected function getSendDenyMessage(int $recordId): ?string
    {
        if (!vtlib_isModuleActive(self::MODULE_NAME) || 'yes' !== isPermitted(self::MODULE_NAME, 'CreateView')) {
            return 'You are not allowed to send e-mails.';
        }

        $reason = Core_RecordActionPermission_Model::getInstance()->getDenyReason($recordId, Core_RecordActionPermission_Model::ACTION_EMAIL_SEND);

        return null === $reason ? null : trim(strip_tags(decode_html($reason)));
    }

    /**
     * Checks that the session user may send e-mails for the record.
     *
     * @param int $recordId CRM record id.
     * @return void
     * @throws Exception ACCESS_DENIED with the reason otherwise.
     */
    protected function checkSendPermission(int $recordId): void
    {
        $message = $this->getSendDenyMessage($recordId);

        if (null !== $message) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, $message);
        }
    }

    /**
     * Tells whether EMAIL Maker is active and the session user's profile may use its templates.
     *
     * @return bool
     */
    protected function isEmailMakerAvailable(): bool
    {
        return vtlib_isModuleActive('EMAILMaker') && EMAILMaker_EMAILMaker_Model::getInstance()->checkPermissions('DETAIL');
    }

    /**
     * Tells whether PDF Maker templates can be attached for the record: PDF Maker active with its webservice model,
     * the profile permission DETAIL and no record rule denying the PDF export.
     *
     * @param int $recordId CRM record id.
     * @return bool
     * @throws Exception
     */
    protected function isPdfMakerAvailable(int $recordId): bool
    {
        if (!vtlib_isModuleActive('PDFMaker') || !class_exists('PDFMaker_Webservice_Model')) {
            return false;
        }

        if (!PDFMaker_PDFMaker_Model::getInstance()->checkPermissions('DETAIL')) {
            return false;
        }

        /** @var PDFMaker_Module_Model $pdfModule */
        $pdfModule = Vtiger_Module_Model::getInstance('PDFMaker');

        return empty($pdfModule->getPdfExportDenyReason($recordId));
    }

    /**
     * Returns the EMAIL Maker templates available for the record, keyed by template id.
     *
     * @param string $moduleName Module of the record.
     * @param int $recordId CRM record id.
     * @return array [template id => ['name' => string, 'description' => string, 'category' => string]]
     */
    protected function getEmailTemplates(string $moduleName, int $recordId): array
    {
        $groups = (array)EMAILMaker_EMAILMaker_Model::getInstance()->getAvailableTemplatesArray($moduleName, false, $recordId, false, true);
        $templates = [];

        foreach ((array)($groups[0] ?? []) as $templateId => $option) {
            $templates[(int)$templateId] = $this->getEmailTemplateInfo($option, '');
        }

        foreach ((array)($groups[1] ?? []) as $category => $options) {
            foreach ((array)$options as $templateId => $option) {
                $templates[(int)$templateId] = $this->getEmailTemplateInfo($option, (string)$category);
            }
        }

        return $templates;
    }

    /**
     * Converts an EMAIL Maker template option to the webservice template information.
     *
     * @param array $option Option with 'label' and 'title'.
     * @param string $category Translated category, empty for none.
     * @return array ['name' => string, 'description' => string, 'category' => string]
     */
    protected function getEmailTemplateInfo(array $option, string $category): array
    {
        return [
            'name' => decode_html((string)$option['label']),
            'description' => decode_html((string)$option['title']),
            'category' => decode_html($category),
        ];
    }

    /**
     * Validates an EMAIL Maker template id for the record.
     *
     * @param string $moduleName Module of the record.
     * @param int $recordId CRM record id.
     * @param string $templateId Requested template id.
     * @return int
     * @throws WebServiceException ACCESS_DENIED when EMAIL Maker or the template is not available.
     */
    protected function getEmailTemplateId(string $moduleName, int $recordId, string $templateId): int
    {
        if (!$this->isEmailMakerAvailable()) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to use EMAIL Maker.');
        }

        $emailTemplateId = (int)$templateId;

        if (0 >= $emailTemplateId || !isset($this->getEmailTemplates($moduleName, $recordId)[$emailTemplateId])) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'This e-mail template is not available for the record.');
        }

        return $emailTemplateId;
    }

    /**
     * Validates the PDF Maker template ids to attach for the record.
     *
     * @param int $recordId CRM record id.
     * @param string $pdfTemplateIds Comma-separated template ids.
     * @return int[]
     * @throws Exception ACCESS_DENIED when PDF Maker or a template is not available.
     */
    protected function getPdfTemplateIds(int $recordId, string $pdfTemplateIds): array
    {
        $pdfIds = array_values(array_unique(array_map('intval', Core_Webservice_Helper::getListItems($pdfTemplateIds))));

        if (empty($pdfIds)) {
            return [];
        }

        if (!vtlib_isModuleActive('PDFMaker') || !class_exists('PDFMaker_Webservice_Model')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'PDF Maker is not available in this CRM.');
        }

        $availableIds = array_map('intval', array_column(PDFMaker_Webservice_Model::getInstance()->getTemplates($recordId), 'id'));

        foreach ($pdfIds as $pdfId) {
            if (!in_array($pdfId, $availableIds, true)) {
                throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'A PDF template is not available for the record.');
            }
        }

        return $pdfIds;
    }

    /**
     * Returns the sender shown to the user: the user's name and primary e-mail, or the system sender address
     * when the outgoing server enforces one (replies then go to the user).
     *
     * @return string
     */
    protected function getSenderLabel(): string
    {
        $sender = $this->getSender();
        $systemEmail = Settings_Vtiger_Systems_Model::getFromEmailField();

        if (!empty($systemEmail)) {
            return $sender['name'] . ' <' . $systemEmail . '> (reply to ' . $sender['email'] . ')';
        }

        return $sender['name'] . ' <' . $sender['email'] . '>';
    }

    /**
     * Returns the sender of the e-mails: the session user and the user's primary e-mail, as in the compose dialog.
     *
     * @return array ['user_id' => int, 'email' => string, 'name' => string]
     */
    protected function getSender(): array
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        return [
            'user_id' => (int)$currentUser->getId(),
            'email' => (string)$currentUser->get('email1'),
            'name' => trim(decode_html($currentUser->get('first_name') . ' ' . $currentUser->get('last_name'))),
        ];
    }

    /**
     * Returns the e-mail addresses of the record and of the Contacts, Organizations, Leads and Vendors it refers to,
     * limited to records and fields the user may view and to records without the e-mail opt-out.
     *
     * @param int $recordId CRM record id.
     * @param string $moduleName Module of the record.
     * @return array [recipient id "crmid|address|module" => ['id', 'name', 'module', 'field', 'email', 'crmid']]
     * @throws Exception
     */
    protected function getRecipients(int $recordId, string $moduleName): array
    {
        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
        $recipients = $this->getRecordRecipients($recordModel);

        foreach ($recordModel->getModule()->getFieldsByType('reference') as $fieldName => $fieldModel) {
            $referenceId = (int)$recordModel->get($fieldName);

            if (!$referenceId || $referenceId === $recordId || !$fieldModel->isViewable() || !isRecordExists($referenceId)) {
                continue;
            }

            $referenceModule = (string)getSalesEntityType($referenceId);

            if (!in_array($referenceModule, self::RECIPIENT_MODULES, true) || 'yes' !== isPermitted($referenceModule, 'DetailView', $referenceId)) {
                continue;
            }

            $recipients += $this->getRecordRecipients(Vtiger_Record_Model::getInstanceById($referenceId, $referenceModule));
        }

        return $recipients;
    }

    /**
     * Returns the valid e-mail addresses in the viewable e-mail fields of a record; none when the record opted out.
     *
     * @param Vtiger_Record_Model $recordModel Record the user may view.
     * @return array [recipient id => recipient]
     */
    protected function getRecordRecipients(Vtiger_Record_Model $recordModel): array
    {
        if (!empty($recordModel->get('emailoptout'))) {
            return [];
        }

        $moduleName = $recordModel->getModuleName();
        $recipients = [];

        foreach ($recordModel->getModule()->getFieldsByType('email') as $fieldName => $fieldModel) {
            $address = trim(decode_html((string)$recordModel->get($fieldName)));

            if ('' === $address || !$fieldModel->isViewable() || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $id = $recordModel->getId() . '|' . $address . '|' . $moduleName;
            $recipients[$id] = [
                'id' => $id,
                'name' => decode_html($recordModel->getName()),
                'module' => $moduleName,
                'field' => vtranslate($fieldModel->get('label'), $moduleName),
                'email' => $address,
                'crmid' => (int)$recordModel->getId(),
            ];
        }

        return $recipients;
    }

    /**
     * Resolves recipient ids from getRecipients() and e-mail addresses typed by the user.
     *
     * @param array $recipients Recipients of the record from getRecipients().
     * @param string $ids Comma-separated recipient ids and/or e-mail addresses.
     * @return array [recipient id => recipient]; a typed address gets the id "email|address|"
     * @throws WebServiceException INVALID_PARAMETER for an unknown recipient.
     */
    protected function getPickedRecipients(array $recipients, string $ids): array
    {
        $picked = [];

        foreach (Core_Webservice_Helper::getListItems($ids) as $id) {
            if (isset($recipients[$id])) {
                $picked[$id] = $recipients[$id];
            } elseif (filter_var($id, FILTER_VALIDATE_EMAIL)) {
                $key = 'email|' . $id . '|';
                $picked[$key] = ['id' => $key, 'name' => $id, 'module' => '', 'field' => '', 'email' => $id, 'crmid' => 0];
            } else {
                throw new WebServiceException(
                    WebServiceErrorCode::$INVALIDPARAMETER,
                    'Unknown recipient ' . $id . '. Use a recipient id from email_options or a valid e-mail address.'
                );
            }
        }

        return $picked;
    }

    /**
     * Returns the file names of the Documents the user may view; ids of other records are skipped.
     *
     * @param array $documentIds Document record ids.
     * @return array [document id => file name]
     * @throws Exception
     */
    protected function getDocumentNames(array $documentIds): array
    {
        $documents = [];

        foreach (array_unique(array_map('intval', $documentIds)) as $documentId) {
            if (!$documentId || !isRecordExists($documentId) || 'Documents' !== getSalesEntityType($documentId)) {
                continue;
            }

            if ('yes' === isPermitted('Documents', 'DetailView', $documentId)) {
                $documents[$documentId] = decode_html((string)Vtiger_Record_Model::getInstanceById($documentId, 'Documents')->get('filename'));
            }
        }

        return $documents;
    }

    /**
     * Saves one e-mail for a To recipient with its copies, PDF attachments, documents and relations.
     *
     * @param int $sendingId Sending batch id.
     * @param int $recordId Source record id.
     * @param array $toRecipient Recipient from getPickedRecipients().
     * @param array $ccRecipients Copy recipients from getPickedRecipients().
     * @param string $subject Subject.
     * @param string $body HTML body.
     * @param int $emailTemplateId EMAIL Maker template id, 0 for a plain e-mail.
     * @param string $language Language of the templates.
     * @param int[] $pdfIds PDF Maker template ids to attach.
     * @param int[] $documentIds Documents to attach.
     * @return array ['id' => int, 'to' => string, 'cc' => string]
     * @throws Exception
     */
    protected function saveEmail(
        int $sendingId,
        int $recordId,
        array $toRecipient,
        array $ccRecipients,
        string $subject,
        string $body,
        int $emailTemplateId,
        string $language,
        array $pdfIds,
        array $documentIds
    ): array {
        $sender = $this->getSender();
        $senderId = $sender['user_id'] . '|' . $sender['email'] . '|Users';

        /** @var ITS4YouEmails_Record_Model $email */
        $email = ITS4YouEmails_Record_Model::getCleanInstance(self::MODULE_NAME);
        $email->set('sending_id', $sendingId);
        $email->set('assigned_user_id', $sender['user_id']);
        $email->set('from_email', $sender['email']);
        $email->set('from_email_ids', $senderId);
        $email->set('from_name', $sender['name']);
        $email->set('reply_email', $sender['email']);
        $email->set('reply_email_ids', $senderId);
        $email->set('subject', $subject);
        $email->set('body', $body);
        $email->set('email_flag', ITS4YouEmails_Record_Model::$FLAG_SAVED);
        $email->set('related_to', $recordId);
        $email->set('email_template_ids', $emailTemplateId ? (string)$emailTemplateId : '');
        $email->set('email_template_language', $language);
        $email->set('pdf_template_ids', implode(';', $pdfIds));
        $email->set('pdf_template_language', $language);
        $email->set('is_merge_templates', '');
        $email->set('to_email', $toRecipient['email']);
        $email->set('to_email_ids', $toRecipient['id']);
        $email->setCopyRecipients(['cc' => array_keys($ccRecipients)]);
        $copies = (string)$email->get('cc_email');
        $email->save();
        $email->savePDF();

        foreach ($documentIds as $documentId) {
            $email->saveDocumentRelation($documentId);
        }

        $relatedIds = array_merge([$recordId, (int)$toRecipient['crmid']], array_column($ccRecipients, 'crmid'));

        foreach (array_unique(array_filter(array_map('intval', $relatedIds))) as $relatedId) {
            $email->setEmailRelation($relatedId);
        }

        return [
            'id' => (int)$email->getId(),
            'to' => $toRecipient['email'],
            'cc' => str_replace(',', ', ', $copies),
        ];
    }

    /**
     * Returns the delivery result of the sent e-mails.
     *
     * @param array $emails E-mails from saveEmail().
     * @return array list of ['to', 'cc', 'sent', 'error', 'email_id']
     * @throws Exception
     */
    protected function getSendResults(array $emails): array
    {
        $results = [];

        foreach ($emails as $email) {
            $emailRecord = Vtiger_Record_Model::getInstanceById($email['id'], self::MODULE_NAME);
            $isSent = ITS4YouEmails_Record_Model::$FLAG_SENT === $emailRecord->get('email_flag');
            $results[] = [
                'to' => $email['to'],
                'cc' => $email['cc'],
                'sent' => $isSent,
                'error' => $isSent ? '' : Core_Webservice_Helper::convertHtmlToText(decode_html((string)$emailRecord->get('result'))),
                'email_id' => Core_Webservice_Helper::getWebserviceId(self::MODULE_NAME, $email['id']),
            ];
        }

        return $results;
    }

    /**
     * Returns the file names attached to an e-mail (generated PDFs and documents).
     *
     * @param int $emailId ITS4YouEmails record id.
     * @return string[]
     * @throws Exception
     */
    protected function getAttachmentNames(int $emailId): array
    {
        /** @var ITS4YouEmails_Record_Model $email */
        $email = Vtiger_Record_Model::getInstanceById($emailId, self::MODULE_NAME);

        return array_values(array_unique(array_map('decode_html', array_column($email->getAttachments(), 'attachment'))));
    }
}
