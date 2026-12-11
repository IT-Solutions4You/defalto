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
 * Sends the e-mails of the customer portal: a link to set the password (invitation, password reset) and the
 * confirmation of a card payment with the paid invoice.
 *
 * The content comes from the system template of EMAIL Maker with the same name (module Contacts), which customers can
 * edit; Api_Install_Model registers it with the built-in content. When EMAIL Maker is not active or the template was
 * deleted, the built-in content of modules/Api/resources/templates is used. Both are rendered in the requested
 * language: %API_LBL_...% tokens are Api translations, $...$ variables are filled in by getVariables().
 */
class Api_PortalMail_Helper
{
    /** E-mail inviting a contact to the portal. */
    public const INVITATION_TEMPLATE = 'Customer Portal Invitation';

    /** E-mail with the link to set a new password. */
    public const PASSWORD_RESET_TEMPLATE = 'Customer Portal Password Reset';

    /** E-mail confirming a card payment, with the paid invoice attached. */
    public const PAYMENT_RECEIPT_TEMPLATE = 'Customer Portal Payment Receipt';

    /** Built-in templates: name => [description, subject, file under modules/Api/resources/templates]. */
    public const TEMPLATES = [
        self::INVITATION_TEMPLATE => [
            'Customer portal: invitation with a link to set the password',
            '%API_LBL_INVITATION_EMAIL_SUBJECT%',
            'PortalInvitation.html',
        ],
        self::PASSWORD_RESET_TEMPLATE => [
            'Customer portal: link to set a new password',
            '%API_LBL_RESET_EMAIL_SUBJECT%',
            'PortalPasswordReset.html',
        ],
        self::PAYMENT_RECEIPT_TEMPLATE => [
            'Customer portal: confirmation of a card payment with the paid invoice',
            '%API_LBL_RECEIPT_EMAIL_SUBJECT%',
            'PortalPaymentReceipt.html',
        ],
    ];

    /**
     * Returns the link of the portal page that sets the password with a code.
     *
     * @param string $code Plain code of Api_PasswordReset_Model
     * @return string Link, empty when $PORTAL_URL is not configured
     */
    public static function getPasswordLink(string $code): string
    {
        $portalUrl = (string)vglobal('PORTAL_URL');

        return $portalUrl === '' ? '' : rtrim($portalUrl, '/') . '/index.php?module=Core&view=ResetPassword&code=' . $code;
    }

    /**
     * Returns the built-in HTML body of a template.
     *
     * @param string $templateName INVITATION_TEMPLATE or PASSWORD_RESET_TEMPLATE
     * @return string HTML with %API_...% tokens and $...$ variables
     */
    public static function getBuiltInBody(string $templateName): string
    {
        return (string)file_get_contents('modules/Api/resources/templates/' . self::TEMPLATES[$templateName][2]);
    }

    /**
     * Sends a portal e-mail with a link to set the password, rendered in the given language.
     *
     * @param string $templateName INVITATION_TEMPLATE or PASSWORD_RESET_TEMPLATE
     * @param int    $contactId    Contact of the portal sign-in
     * @param string $email        Recipient (the stored portal user name)
     * @param string $language     CRM language code such as sk_sk
     * @param string $link         Link to set the password
     * @param string $validity     Sentence about the validity of the link in the language
     * @return bool True when the e-mail was handed over to the mail server
     */
    public static function sendLinkEmail(string $templateName, int $contactId, string $email, string $language, string $link, string $validity): bool
    {
        return self::sendTemplateEmail($templateName, $contactId, $email, $language, self::getVariables($contactId, $email, $link, $validity));
    }

    /**
     * Sends the confirmation of a card payment to the customer, rendered in the given language.
     *
     * @param int        $contactId  Paying contact
     * @param string     $email      Recipient
     * @param string     $language   CRM language code such as sk_sk
     * @param string     $number     Number of the paid invoice
     * @param string     $amount     Formatted paid amount with the currency
     * @param array|null $attachment PDF of the invoice ['name' => file name, 'content' => bytes], null without it
     * @return bool True when the e-mail was handed over to the mail server
     */
    public static function sendPaymentReceipt(int $contactId, string $email, string $language, string $number, string $amount, ?array $attachment): bool
    {
        global $HELPDESK_SUPPORT_NAME;

        $variables = [
            'contact_name' => decode_html(trim((string)Vtiger_Functions::getCRMRecordLabel($contactId))),
            'document_number' => $number,
            'amount' => $amount,
            'invoice_attached' => null === $attachment ? '' : (string)Api_Response_Model::getTranslation('LBL_RECEIPT_EMAIL_ATTACHED', $language),
            'portal_url' => (string)vglobal('PORTAL_URL'),
            'support_team' => (string)$HELPDESK_SUPPORT_NAME,
        ];

        return self::sendTemplateEmail(self::PAYMENT_RECEIPT_TEMPLATE, $contactId, $email, $language, $variables, null === $attachment ? [] : [$attachment]);
    }

    /**
     * Sends a portal e-mail from its template, rendered in the given language.
     *
     * @param string $templateName Key of TEMPLATES
     * @param int    $contactId    Contact of the e-mail
     * @param string $email        Recipient
     * @param string $language     CRM language code such as sk_sk
     * @param array  $variables    Variable without dollars => plain text value
     * @param array  $attachments  Files as ['name' => file name, 'content' => bytes]
     * @return bool True when the e-mail was handed over to the mail server
     */
    protected static function sendTemplateEmail(string $templateName, int $contactId, string $email, string $language, array $variables, array $attachments = []): bool
    {
        global $HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME;

        [$subject, $body] = self::getContent($templateName, $contactId, $language);
        $subject = html_entity_decode(strip_tags(self::replaceTokens($subject, $language, $variables, false)), ENT_QUOTES, 'UTF-8');
        $body = self::replaceTokens($body, $language, $variables, true);

        $mailer = ITS4YouEmails_Mailer_Model::getCleanInstance();
        $mailer->retrieveSMTPVtiger();

        // Keep the sender of the outgoing server settings (the relay and SPF accept it); the support address is
        // the sender only when the server settings have none, otherwise it receives the replies.
        if ($mailer->From === '' || $mailer->From === 'root@localhost') {
            $mailer->setFrom($HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME);
        } else {
            $mailer->FromName = (string)$HELPDESK_SUPPORT_NAME;
            $mailer->addReplyTo($HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME);
        }

        $mailer->addAddress($email);
        $mailer->CharSet = 'UTF-8';
        $mailer->Subject = $subject;
        $mailer->isHTML();
        $mailer->Body = $body;
        // A plain text part next to the HTML one; mail filters rate HTML-only messages worse.
        $mailer->AltBody = self::convertToText($mailer, $body);

        foreach ($attachments as $attachment) {
            $mailer->addStringAttachment($attachment['content'], $attachment['name'], 'base64', 'application/pdf');
        }

        if (!$mailer->send()) {
            Core_Logger_Helper::getLogger('api')->error('Portal e-mail "' . $templateName . '" not sent: ' . $mailer->ErrorInfo);

            return false;
        }

        return true;
    }

    /**
     * Sends an internal notification e-mail to a CRM user, from the sender of the outgoing server settings.
     *
     * @param string $email   Recipient
     * @param string $subject Subject
     * @param string $body    HTML body
     * @return bool True when the e-mail was handed over to the mail server
     */
    public static function sendNotification(string $email, string $subject, string $body): bool
    {
        global $HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME;

        $mailer = ITS4YouEmails_Mailer_Model::getCleanInstance();
        $mailer->retrieveSMTPVtiger();

        if ($mailer->From === '' || $mailer->From === 'root@localhost') {
            $mailer->setFrom($HELPDESK_SUPPORT_EMAIL_ID, $HELPDESK_SUPPORT_NAME);
        }

        $mailer->addAddress($email);
        $mailer->CharSet = 'UTF-8';
        $mailer->Subject = $subject;
        $mailer->isHTML();
        $mailer->Body = $body;
        $mailer->AltBody = self::convertToText($mailer, $body);

        if (!$mailer->send()) {
            Core_Logger_Helper::getLogger('api')->error('Portal notification not sent: ' . $mailer->ErrorInfo);

            return false;
        }

        return true;
    }

    /**
     * Converts the HTML body to the plain text part: line breaks and paragraphs become new lines.
     *
     * @param ITS4YouEmails_Mailer_Model $mailer Mailer (PHPMailer::html2text())
     * @param string                     $html   HTML body
     * @return string Plain text
     */
    public static function convertToText(ITS4YouEmails_Mailer_Model $mailer, string $html): string
    {
        $html = preg_replace(['/\r?\n/', '/<br\s*\/?>/i', '/<\/(p|div|h[1-6]|li|tr)>/i'], [' ', "\n", "\n\n"], $html);
        $text = preg_replace('/[ \t]*\n[ \t]*/', "\n", $mailer->html2text($html));

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * Returns the subject and body of the EMAIL Maker template with merged fields of the contact, or the built-in
     * content when EMAIL Maker is not active or the template does not exist.
     *
     * @param string $templateName Template name
     * @param int    $contactId    Contact
     * @param string $language     CRM language code
     * @return array [subject, body]
     */
    protected static function getContent(string $templateName, int $contactId, string $language): array
    {
        $templateId = vtlib_isModuleActive('EMAILMaker')
            ? (int)EMAILMaker_Record_Model::getTemplateId(['templatename' => $templateName, 'module' => 'Contacts', 'deleted' => 0])
            : 0;

        if ($templateId < 1) {
            return [self::TEMPLATES[$templateName][1], self::getBuiltInBody($templateName)];
        }

        $content = EMAILMaker_EMAILContent_Model::getInstanceById($templateId, $language, 'Contacts', $contactId, $contactId, 'Contacts');
        $content->getContent();

        return [decode_html((string)$content->getSubject()), decode_html((string)$content->getBody())];
    }

    /**
     * Returns the values of the $...$ variables of the portal e-mails.
     *
     * @param int    $contactId Contact
     * @param string $email     Portal user name
     * @param string $link      Link to set the password
     * @param string $validity  Sentence about the validity of the link
     * @return array Variable without dollars => plain text value
     */
    protected static function getVariables(int $contactId, string $email, string $link, string $validity): array
    {
        global $HELPDESK_SUPPORT_NAME;

        return [
            'contact_name' => decode_html(trim((string)Vtiger_Functions::getCRMRecordLabel($contactId))),
            'login_name' => $email,
            'portal_link' => $link,
            'portal_link_validity' => $validity,
            'portal_url' => (string)vglobal('PORTAL_URL'),
            'support_team' => (string)$HELPDESK_SUPPORT_NAME,
        ];
    }

    /**
     * Replaces the %API_LBL_...% tokens with Api translations in the language and the $...$ variables with values.
     *
     * @param string $text      Subject or body
     * @param string $language  CRM language code
     * @param array  $variables Variable => plain text value
     * @param bool   $isHtml    Escape the values for HTML
     * @return string
     */
    protected static function replaceTokens(string $text, string $language, array $variables, bool $isHtml): string
    {
        $escape = static fn(string $value): string => $isHtml ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $value;
        $text = preg_replace_callback(
            '/%API_(LBL_[A-Z0-9_]+)%/',
            static fn(array $match): string => $escape(Api_Response_Model::getTranslation($match[1], $language) ?? $match[1]),
            $text
        );

        foreach ($variables as $name => $value) {
            $text = str_replace('$' . $name . '$', $escape($value), $text);
        }

        return $text;
    }
}
