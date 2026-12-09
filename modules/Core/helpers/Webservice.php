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
 * Shared input and output conversions of the session webservice operations used by external assistants
 * such as the ITS4You AI Connector (MCP): record ids, languages, links and plain text.
 */
class Core_Webservice_Helper
{
    /**
     * Resolves a webservice record id ("13x5") of an existing record the session user may view.
     *
     * @param string $webserviceId Webservice record id.
     * @return array{0: int, 1: string} CRM record id and module name.
     * @throws WebServiceException INVALID_PARAMETER for a malformed id, RECORD_NOT_FOUND, ACCESS_DENIED without DetailView.
     */
    public static function getRecordInfo(string $webserviceId): array
    {
        if (!preg_match('/^\d+x\d+$/', $webserviceId)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Invalid record ID.');
        }

        $recordId = (int)vtws_getIdComponents($webserviceId)[1];

        if (0 >= $recordId || !isRecordExists($recordId)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'Record not found.');
        }

        $moduleName = (string)getSalesEntityType($recordId);

        if (empty($moduleName) || 'yes' !== isPermitted($moduleName, 'DetailView', $recordId)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to view this record.');
        }

        return [$recordId, $moduleName];
    }

    /**
     * Returns the active CRM languages.
     *
     * @return array list of ['code' => string, 'label' => string]
     */
    public static function getLanguages(): array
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
     * Returns the session user's language.
     *
     * @return string
     */
    public static function getDefaultLanguage(): string
    {
        return (string)Vtiger_Language_Handler::getLanguage();
    }

    /**
     * Returns the requested language when it is active, or the session user's language when none is given.
     *
     * @param string $language Language prefix, e.g. "sk_sk".
     * @return string
     * @throws WebServiceException INVALID_PARAMETER when the language is not active.
     */
    public static function getLanguage(string $language): string
    {
        $language = trim($language);

        if ('' === $language) {
            return self::getDefaultLanguage();
        }

        if (!in_array($language, array_column(self::getLanguages(), 'code'), true)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, sprintf('Language "%s" is not active in the CRM.', $language));
        }

        return $language;
    }

    /**
     * Returns the webservice id ("13x5") of a CRM record.
     *
     * @param string $moduleName Module of the record.
     * @param int $recordId CRM record id.
     * @return string
     * @throws WebServiceException When the module is not a webservice entity.
     */
    public static function getWebserviceId(string $moduleName, int $recordId): string
    {
        return vtws_getWebserviceEntityId($moduleName, $recordId);
    }

    /**
     * Returns the absolute detail view URL of a record.
     *
     * @param string $moduleName Module of the record.
     * @param int $recordId CRM record id.
     * @return string
     */
    public static function getDetailUrl(string $moduleName, int $recordId): string
    {
        return Core_Utils_Helper::getSiteUrl('index.php?module=' . rawurlencode($moduleName) . '&view=Detail&record=' . $recordId);
    }

    /**
     * Splits a comma-separated parameter into its trimmed, non-empty items.
     *
     * @param string $value Comma-separated values.
     * @return string[]
     */
    public static function getListItems(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
    }

    /**
     * Converts HTML to readable plain text: removes styles and tags, keeps line breaks, decodes entities
     * and replaces non-breaking spaces.
     *
     * @param string $html HTML or plain text.
     * @return string
     */
    public static function convertHtmlToText(string $html): string
    {
        $text = preg_replace(['/<style.*?<\/style>/is', '/<(br|\/p|\/div|\/tr|\/h\d)[^>]*>/i'], ['', "\n"], $html);
        $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim((string)preg_replace("/\n\s*\n+/", "\n\n", $text));
    }

    /**
     * Converts text written by the user to HTML; text that already contains HTML is kept.
     *
     * @param string $text Plain text or HTML.
     * @return string
     */
    public static function convertTextToHtml(string $text): string
    {
        if ($text !== strip_tags($text)) {
            return $text;
        }

        return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
    }
}
