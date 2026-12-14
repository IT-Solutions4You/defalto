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
 * Shared input validation and output helpers of the template webservice operations (template_variables,
 * pdf_template_create, email_template_create, template_get, template_update, template_restore). Used by
 * PDFMaker_Webservice_Model (free and Pro) and EMAILMaker_Webservice_Model, so that every edition returns the same
 * shapes, error codes and English messages.
 */
class Core_TemplateWebservice_Helper
{
    public const SHARING_TYPES = ['private', 'public', 'share'];
    public const PDF_FORMATS = ['A3', 'A4', 'A5', 'A6', 'Letter', 'Legal'];
    public const PDF_ORIENTATIONS = ['portrait', 'landscape'];
    public const MARGIN_SIDES = ['top', 'bottom', 'left', 'right'];
    public const MAX_MARGIN_CM = 10;
    public const MAX_NAME_LENGTH = 255;
    public const MAX_SUBJECT_LENGTH = 255;
    public const MAX_DESCRIPTION_BYTES = 65535;

    /** Modules that cannot be the module of a template. */
    public const EXCLUDED_MODULES = ['Users', 'PDFMaker', 'EMAILMaker'];

    /** Sharing member types => setype stored in the sharing tables of the makers. */
    public const MEMBER_TYPES = [
        'Users' => 'users',
        'Groups' => 'groups',
        'Roles' => 'roles',
        'RoleAndSubordinates' => 'rs',
    ];

    /**
     * Returns the element of a create or update operation as an array.
     *
     * @param mixed $element decoded element or JSON text
     * @return array
     * @throws WebServiceException INVALID_PARAMETER when the element is not a JSON object
     */
    public static function getElement(mixed $element): array
    {
        if (is_string($element)) {
            $element = json_decode($element, true);
        }

        if (!is_array($element) || (!empty($element) && array_is_list($element))) {
            throw self::getInvalidParameter('element must be a JSON object.');
        }

        return $element;
    }

    /**
     * Requires keys the AI must ask the user about.
     *
     * @param array    $element element
     * @param string[] $keys    required keys
     * @return void
     * @throws WebServiceException INVALID_PARAMETER listing the missing keys
     */
    public static function requireUserChoices(array $element, array $keys): void
    {
        $missing = array_values(array_filter($keys, static fn($key) => !array_key_exists($key, $element) || null === $element[$key] || '' === $element[$key]));

        if (!empty($missing)) {
            throw self::getInvalidParameter(sprintf('Ask the user and give: %s.', implode(', ', $missing)));
        }
    }

    /**
     * Requires non-empty values.
     *
     * @param array    $element element
     * @param string[] $keys    required keys
     * @return void
     * @throws WebServiceException INVALID_PARAMETER listing the missing keys
     */
    public static function requireValues(array $element, array $keys): void
    {
        $missing = array_values(array_filter($keys, static fn($key) => !isset($element[$key]) || '' === trim((string)(is_scalar($element[$key]) ? $element[$key] : ''))));

        if (!empty($missing)) {
            throw self::getInvalidParameter(sprintf('Missing required values: %s.', implode(', ', $missing)));
        }
    }

    /**
     * Reads a boolean value.
     *
     * @param array  $element element
     * @param string $key     key
     * @return bool|null null when the key is not given
     * @throws WebServiceException INVALID_PARAMETER for a value that is not a boolean
     */
    public static function getBool(array $element, string $key): ?bool
    {
        if (!array_key_exists($key, $element) || null === $element[$key]) {
            return null;
        }

        $value = $element[$key];

        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [1, '1', 'true', 'yes'], true)) {
            return true;
        }

        if (in_array($value, [0, '0', 'false', 'no', ''], true)) {
            return false;
        }

        throw self::getInvalidParameter(sprintf('%s must be true or false.', $key));
    }

    /**
     * Reads a plain text value (name, description, file name, category).
     *
     * @param array  $element   element
     * @param string $key       key
     * @param int    $maxLength largest length in characters
     * @param bool   $required  true when the value must not be empty
     * @return string|null null when the key is not given
     * @throws WebServiceException INVALID_PARAMETER for a value that is too long, empty or not text
     */
    public static function getText(array $element, string $key, int $maxLength, bool $required = false): ?string
    {
        if (!array_key_exists($key, $element) || null === $element[$key]) {
            return null;
        }

        if (!is_scalar($element[$key])) {
            throw self::getInvalidParameter(sprintf('%s must be text.', $key));
        }

        $value = trim((string)$element[$key]);

        if ($required && '' === $value) {
            throw self::getInvalidParameter(sprintf('%s must not be empty.', $key));
        }

        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            throw self::getInvalidParameter(sprintf('%s is longer than %d characters.', $key, $maxLength));
        }

        if (self::MAX_DESCRIPTION_BYTES === $maxLength && strlen($value) > $maxLength) {
            throw self::getInvalidParameter(sprintf('%s is larger than %d bytes.', $key, $maxLength));
        }

        return $value;
    }

    /**
     * Reads the e-mail subject as plain text.
     *
     * @param array $element element
     * @return string|null null when the subject is not given
     * @throws WebServiceException INVALID_PARAMETER for a subject that is too long
     */
    public static function getSubject(array $element): ?string
    {
        if (!array_key_exists('subject', $element) || null === $element['subject']) {
            return null;
        }

        $element['subject'] = trim(strip_tags(is_scalar($element['subject']) ? (string)$element['subject'] : ''));

        return self::getText($element, 'subject', self::MAX_SUBJECT_LENGTH);
    }

    /**
     * Reads and cleans HTML parts.
     *
     * @param array    $element  element
     * @param string[] $keys     HTML part keys (body, header, footer)
     * @param array    $removed  list the descriptions of removed content are appended to
     * @param array    $maxBytes part key => largest size in bytes of the stored column, default 1 000 000
     * @return array part key => cleaned HTML, only the given parts
     * @throws WebServiceException INVALID_PARAMETER for a part that is not text or too large
     */
    public static function getCleanParts(array $element, array $keys, array &$removed, array $maxBytes = []): array
    {
        $parts = [];

        foreach ($keys as $key) {
            if (!array_key_exists($key, $element) || null === $element[$key]) {
                continue;
            }

            if (!is_scalar($element[$key])) {
                throw self::getInvalidParameter(sprintf('%s must be HTML text.', $key));
            }

            $limit = min($maxBytes[$key] ?? Core_TemplateHtml_Helper::MAX_BYTES, Core_TemplateHtml_Helper::MAX_BYTES);
            $html = (string)$element[$key];

            if (strlen($html) > $limit) {
                throw self::getInvalidParameter(sprintf('%s is larger than %d bytes.', $key, $limit));
            }

            $html = Core_TemplateHtml_Helper::clean($html, $key, $removed);

            if (strlen($html) > $limit) {
                throw self::getInvalidParameter(sprintf('%s is larger than %d bytes.', $key, $limit));
            }

            $problems = Core_TemplateHtml_Helper::getRenderProblems($html, $key);

            if (!empty($problems)) {
                throw self::getInvalidParameter(sprintf(
                    'The template would contain active content after the CRM decodes HTML entities: %s. Remove the encoded markup (&lt; … &gt;) and try again. Nothing was saved.',
                    implode('; ', $problems)
                ));
            }

            $parts[$key] = $html;
        }

        return $parts;
    }

    /**
     * Reads the sharing and its members.
     *
     * @param array $element          element
     * @param array $availableMembers qualified member id => name, from getSharingMembers()
     * @return array|null ['sharing' => string, 'members' => string[]], null when sharing is not given
     * @throws WebServiceException INVALID_PARAMETER for an unknown sharing type or member
     */
    public static function getSharing(array $element, array $availableMembers): ?array
    {
        $hasMembers = array_key_exists('members', $element) && null !== $element['members'];

        if (!array_key_exists('sharing', $element) || null === $element['sharing'] || '' === $element['sharing']) {
            if ($hasMembers) {
                throw self::getInvalidParameter('members can only be given together with sharing.');
            }

            return null;
        }

        $sharing = is_string($element['sharing']) ? strtolower(trim($element['sharing'])) : '';

        if (!in_array($sharing, self::SHARING_TYPES, true)) {
            throw self::getInvalidParameter('sharing must be private, public or share (draft templates can only be shared in the CRM).');
        }

        $members = $hasMembers ? $element['members'] : [];

        if (!is_array($members)) {
            throw self::getInvalidParameter('members must be a list like ["Users:5", "Groups:3"].');
        }

        $members = array_values(array_unique(array_map(static fn($member) => is_scalar($member) ? trim((string)$member) : '', $members)));

        if ('share' !== $sharing) {
            if (!empty($members)) {
                throw self::getInvalidParameter('members can only be given for sharing "share".');
            }

            return ['sharing' => $sharing, 'members' => []];
        }

        if (empty($members)) {
            throw self::getInvalidParameter('sharing "share" needs members, e.g. ["Users:5", "Groups:3"] from sharing_members of template_variables.');
        }

        $unknown = array_values(array_filter($members, static fn($member) => !isset($availableMembers[$member])));

        if (!empty($unknown)) {
            throw self::getInvalidParameter(sprintf('Unknown sharing members: %s. Use sharing_members of template_variables.', implode(', ', $unknown)));
        }

        return ['sharing' => $sharing, 'members' => $members];
    }

    /**
     * Returns the users, groups, roles and roles with subordinates the current user may share a template with.
     *
     * @param string $makerModule PDFMaker|EMAILMaker, used for the accessible users and groups
     * @return array qualified member id ("Users:5") => name
     */
    public static function getSharingMembers(string $makerModule): array
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $accessible = [
            'Users' => (array)$currentUser->getAccessibleUsers('', $makerModule),
            'Groups' => (array)$currentUser->getAccessibleGroups('', $makerModule),
        ];
        $members = [];

        foreach (Settings_Groups_Member_Model::getAll() as $type => $typeMembers) {
            foreach ((array)$typeMembers as $qualifiedId => $member) {
                [, $memberId] = explode(':', (string)$qualifiedId, 2);

                if (isset($accessible[$type]) && empty($accessible[$type][$memberId])) {
                    continue;
                }

                $name = trim(decode_html((string)$member->getName()));
                $members[(string)$qualifiedId] = 'RoleAndSubordinates' === $type ? $name . ' (with subordinates)' : $name;
            }
        }

        return $members;
    }

    /**
     * Converts members to sharing rows of the makers.
     *
     * @param string[] $members qualified member ids
     * @return array list of ['setype' => string, 'shareid' => string]
     */
    public static function getSharingRows(array $members): array
    {
        $rows = [];

        foreach ($members as $member) {
            [$type, $memberId] = explode(':', $member, 2);
            $rows[] = ['setype' => self::MEMBER_TYPES[$type], 'shareid' => $memberId];
        }

        return $rows;
    }

    /**
     * Refuses a sharing change when the template is also shared with members the operations cannot write
     * (for example ITS4YouMultiCompany companies), so those sharing rows are not lost.
     *
     * @param array $rows sharing rows of the template, list of ['setype' => string, 'shareid' => string]
     * @return void
     * @throws WebServiceException INVALID_PARAMETER
     */
    public static function checkSharingRowsSupported(array $rows): void
    {
        foreach ($rows as $row) {
            if (!in_array(strtolower((string)$row['setype']), self::MEMBER_TYPES, true)) {
                throw self::getInvalidParameter('This template is also shared with members that cannot be changed here (for example companies). Change its sharing in the CRM. Nothing was saved.');
            }
        }
    }

    /**
     * Converts sharing rows of the makers to qualified member ids.
     *
     * @param array $rows list of ['setype' => string, 'shareid' => string]
     * @return string[]
     */
    public static function getMembersFromRows(array $rows): array
    {
        $types = array_flip(self::MEMBER_TYPES);
        $members = [];

        foreach ($rows as $row) {
            $setype = strtolower((string)$row['setype']);
            $type = $types[$setype] ?? ucfirst($setype);

            if ('' !== $type) {
                $members[] = $type . ':' . $row['shareid'];
            }
        }

        return $members;
    }

    /**
     * Reads the PDF page format.
     *
     * @param array $element element
     * @return string|null null when not given
     * @throws WebServiceException INVALID_PARAMETER for an unknown format
     */
    public static function getPdfFormat(array $element): ?string
    {
        if (!array_key_exists('format', $element) || null === $element['format']) {
            return null;
        }

        foreach (self::PDF_FORMATS as $format) {
            if (is_string($element['format']) && 0 === strcasecmp($format, trim($element['format']))) {
                return $format;
            }
        }

        throw self::getInvalidParameter(sprintf('format must be one of %s.', implode(', ', self::PDF_FORMATS)));
    }

    /**
     * Reads the PDF page orientation.
     *
     * @param array $element element
     * @return string|null null when not given
     * @throws WebServiceException INVALID_PARAMETER for an unknown orientation
     */
    public static function getPdfOrientation(array $element): ?string
    {
        if (!array_key_exists('orientation', $element) || null === $element['orientation']) {
            return null;
        }

        $orientation = is_string($element['orientation']) ? strtolower(trim($element['orientation'])) : '';

        if (!in_array($orientation, self::PDF_ORIENTATIONS, true)) {
            throw self::getInvalidParameter('orientation must be portrait or landscape.');
        }

        return $orientation;
    }

    /**
     * Reads PDF margins in centimetres. On update only the given sides are returned.
     *
     * @param array $element  element
     * @param bool  $allSides true when every side is required (create)
     * @return array|null side => centimetres, null when not given
     * @throws WebServiceException INVALID_PARAMETER for a missing side or a value outside 0–10
     */
    public static function getPdfMargins(array $element, bool $allSides): ?array
    {
        if (!array_key_exists('margins', $element) || null === $element['margins']) {
            return null;
        }

        if (!is_array($element['margins'])) {
            throw self::getInvalidParameter('margins must be {"top": 2, "bottom": 2, "left": 2, "right": 2} in centimetres.');
        }

        $margins = [];

        foreach (self::MARGIN_SIDES as $side) {
            if (!array_key_exists($side, $element['margins'])) {
                if ($allSides) {
                    throw self::getInvalidParameter(sprintf('margins.%s is missing (centimetres 0–%d).', $side, self::MAX_MARGIN_CM));
                }

                continue;
            }

            $value = $element['margins'][$side];

            if (!is_numeric($value) || 0 > (float)$value || self::MAX_MARGIN_CM < (float)$value) {
                throw self::getInvalidParameter(sprintf('margins.%s must be a number of centimetres from 0 to %d.', $side, self::MAX_MARGIN_CM));
            }

            $margins[$side] = round((float)$value, 1);
        }

        if (empty($margins)) {
            throw self::getInvalidParameter('margins must give at least one of top, bottom, left, right.');
        }

        return $margins;
    }

    /**
     * Validates the module of a template: an active entity module the user may view.
     *
     * @param string $moduleName module name
     * @return string module name
     * @throws WebServiceException INVALID_PARAMETER for an unknown module, ACCESS_DENIED without view permission
     */
    public static function getTargetModule(string $moduleName): string
    {
        $moduleName = trim($moduleName);
        $moduleModel = '' !== $moduleName && !in_array($moduleName, self::EXCLUDED_MODULES, true) ? Vtiger_Module_Model::getInstance($moduleName) : false;

        if (!$moduleModel || !$moduleModel->isEntityModule() || !$moduleModel->isActive()) {
            throw self::getInvalidParameter(sprintf('Module "%s" cannot have templates. Use an active CRM module with records, e.g. Invoice or Contacts.', $moduleName));
        }

        if ('yes' !== isPermitted($moduleModel->getName(), 'DetailView')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, sprintf('You are not allowed to view %s.', $moduleModel->getName()));
        }

        return $moduleModel->getName();
    }

    /**
     * Describes who else uses a template, for the confirmation of a change.
     *
     * @param int      $ownerId        owner user id
     * @param string   $sharing        private|public|share
     * @param string[] $members        qualified member ids
     * @param int      $otherDefaults  number of other users that use the template as their default
     * @return string[]
     */
    public static function getUsedByOthers(int $ownerId, string $sharing, array $members, int $otherDefaults): array
    {
        $currentUserId = (int)Users_Record_Model::getCurrentUserModel()->getId();
        $usedBy = [];

        if ('public' === $sharing) {
            $usedBy[] = 'public template (all users)';
        } elseif ('share' === $sharing && !empty(array_diff($members, ['Users:' . $currentUserId]))) {
            $usedBy[] = 'shared with other users';
        }

        if ($ownerId !== $currentUserId) {
            $usedBy[] = 'owned by another user';
        }

        if (0 < $otherDefaults) {
            $usedBy[] = sprintf('default template for %d other user(s)', $otherDefaults);
        }

        return $usedBy;
    }

    /**
     * Returns the absolute CRM URL of a page.
     *
     * @param string $query query string, e.g. module=PDFMaker&view=Detail&templateid=12
     * @return string
     */
    public static function getUrl(string $query): string
    {
        return Core_Utils_Helper::getSiteUrl('index.php?' . $query);
    }

    /**
     * Returns the user name for the output.
     *
     * @param int $userId user id
     * @return string
     */
    public static function getUserName(int $userId): string
    {
        return trim(decode_html((string)getUserFullName($userId)));
    }

    /**
     * Returns the check_only answer.
     *
     * @param array $extra additional keys
     * @return array
     */
    public static function getCheckOnlyResult(array $extra = []): array
    {
        return array_merge(['ok' => true, 'check_only' => true], $extra);
    }

    /**
     * Returns an INVALID_PARAMETER exception.
     *
     * @param string $message English message for the AI
     * @return WebServiceException
     */
    public static function getInvalidParameter(string $message): WebServiceException
    {
        return new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, $message);
    }
}
