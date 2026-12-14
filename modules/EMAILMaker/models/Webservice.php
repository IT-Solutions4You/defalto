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
 * EMAIL Maker operations used by the core template webservice handlers (template_variables, email_template_create,
 * template_get, template_update, template_restore). Permissions come from the stored template and the EMAIL Maker
 * profile and sharing rules (returnTemplatePermissionsData()), never from request data.
 */
class EMAILMaker_Webservice_Model
{
    public const MAKER = 'email';

    /** Largest template name length (vtiger_emakertemplates.templatename). */
    public const MAX_NAME_LENGTH = 100;

    /** Keys template_update accepts. */
    public const UPDATE_KEYS = ['name', 'description', 'subject', 'body', 'category', 'sharing', 'members', 'is_default', 'is_active', 'accept_unknown', 'check_only'];

    /** Keys email_template_create accepts. */
    public const CREATE_KEYS = ['name', 'module', 'subject', 'body', 'description', 'category', 'sharing', 'members', 'is_default', 'is_active', 'accept_unknown', 'check_only'];

    /** Keys that only exist in PDF templates. */
    public const PDF_KEYS = ['header', 'footer', 'file_name', 'format', 'orientation', 'margins'];

    /** Template columns a restore writes back. */
    public const RESTORE_COLUMNS = ['templatename', 'description', 'subject', 'body', 'category'];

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
     * Returns the variables of a module for e-mail templates (template_variables).
     *
     * @param string $moduleName template module
     * @return array
     * @throws Exception
     */
    public function getTemplateVariables(string $moduleName): array
    {
        $this->checkTemplateAccess();
        $moduleName = Core_TemplateWebservice_Helper::getTargetModule($moduleName);

        return Core_TemplateVariables_Model::getInstance(self::MAKER)->getVariables(
            $moduleName,
            ['general' => $this->getGeneralVariables()],
            Core_TemplateWebservice_Helper::getSharingMembers('EMAILMaker')
        );
    }

    /**
     * Creates an e-mail template owned by the current user (email_template_create).
     *
     * @param array $element template data
     * @return array
     * @throws Exception
     */
    public function createTemplate(array $element): array
    {
        $this->checkTemplateAccess();
        $this->checkKeys($element, self::CREATE_KEYS);
        Core_TemplateWebservice_Helper::requireValues($element, ['name', 'module', 'body']);
        Core_TemplateWebservice_Helper::requireUserChoices($element, ['sharing', 'is_default', 'is_active']);
        $moduleName = Core_TemplateWebservice_Helper::getTargetModule((string)$element['module']);

        if (!$this->getEMAILMaker()->isTemplateCreatable($moduleName)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, sprintf('You are not allowed to create e-mail templates for %s.', $moduleName));
        }

        $removed = [];
        $parts = Core_TemplateWebservice_Helper::getCleanParts($element, ['body'], $removed);
        $subject = (string)Core_TemplateWebservice_Helper::getSubject($element);
        $sharing = Core_TemplateWebservice_Helper::getSharing($element, Core_TemplateWebservice_Helper::getSharingMembers('EMAILMaker'));
        $template = [
            'templatename' => Core_TemplateWebservice_Helper::getText($element, 'name', self::MAX_NAME_LENGTH, true),
            'module' => $moduleName,
            'description' => (string)Core_TemplateWebservice_Helper::getText($element, 'description', Core_TemplateWebservice_Helper::MAX_DESCRIPTION_BYTES),
            'subject' => $subject,
            'body' => $parts['body'],
            'owner' => (int)Users_Record_Model::getCurrentUserModel()->getId(),
            'sharingtype' => $sharing['sharing'],
            'category' => (string)Core_TemplateWebservice_Helper::getText($element, 'category', Core_TemplateWebservice_Helper::MAX_NAME_LENGTH),
            'is_listview' => 0,
            'is_theme' => 0,
            'load_related_documents' => 0,
            'folders_related_documents' => '',
        ];
        $isDefault = (bool)Core_TemplateWebservice_Helper::getBool($element, 'is_default');
        $isActive = (bool)Core_TemplateWebservice_Helper::getBool($element, 'is_active');
        $this->checkTemplateVariables($moduleName, ['subject' => $subject, 'body' => $parts['body']], (bool)Core_TemplateWebservice_Helper::getBool($element, 'accept_unknown'));

        if (Core_TemplateWebservice_Helper::getBool($element, 'check_only')) {
            return Core_TemplateWebservice_Helper::getCheckOnlyResult(['removed' => $removed]);
        }

        $templateId = (int)EMAILMaker_Record_Model::saveTemplate($template, null);

        if (0 >= $templateId) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'The e-mail template could not be saved.');
        }

        EMAILMaker_Record_Model::saveUserStatus($templateId, $moduleName, $isActive ? '1' : '0', '0', $isDefault ? '1' : '0', '1');
        EMAILMaker_Record_Model::saveSharing($templateId, $sharing['sharing'], $sharing['members']);
        $this->getEMAILMaker()->AddLinks($moduleName);

        return array_merge($this->getTemplateSummary($this->getTemplateRows($templateId)), ['removed' => $removed]);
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
        $moduleName = $this->getTemplateModule($rows);

        if (true !== $this->getEMAILMaker()->returnTemplatePermissionsData($moduleName, $templateId)['detail']) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to view this e-mail template.');
        }

        return array_merge($this->getTemplateSummary($rows), [
            'content' => [
                'subject' => (string)$rows['main']['subject'],
                'body' => (string)$rows['main']['body'],
            ],
            'backups' => (new Core_TemplateBackup_Model())->getBackups(self::MAKER, $templateId),
        ]);
    }

    /**
     * Changes the given parts and settings of a template after a backup (template_update).
     *
     * @param int   $templateId template id
     * @param array $element    changes
     * @return array
     * @throws Exception
     */
    public function updateTemplate(int $templateId, array $element): array
    {
        $rows = $this->getEditableTemplateRows($templateId);
        $this->checkKeys($element, self::UPDATE_KEYS);
        $moduleName = (string)$rows['main']['module'];
        $removed = [];
        $parts = Core_TemplateWebservice_Helper::getCleanParts($element, ['body'], $removed);
        $main = [];
        $subject = Core_TemplateWebservice_Helper::getSubject($element);
        $texts = [
            'templatename' => Core_TemplateWebservice_Helper::getText($element, 'name', self::MAX_NAME_LENGTH, true),
            'description' => Core_TemplateWebservice_Helper::getText($element, 'description', Core_TemplateWebservice_Helper::MAX_DESCRIPTION_BYTES),
            'category' => Core_TemplateWebservice_Helper::getText($element, 'category', Core_TemplateWebservice_Helper::MAX_NAME_LENGTH),
            'subject' => $subject,
            'body' => $parts['body'] ?? null,
        ];

        foreach ($texts as $column => $value) {
            if (null !== $value) {
                $main[$column] = $value;
            }
        }

        $sharing = Core_TemplateWebservice_Helper::getSharing($element, Core_TemplateWebservice_Helper::getSharingMembers('EMAILMaker'));
        $currentUser = Users_Record_Model::getCurrentUserModel();

        if (null !== $sharing && (int)$rows['main']['owner'] !== (int)$currentUser->getId() && !$currentUser->isAdminUser()) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'Only the owner of the template or an administrator can change its sharing.');
        }

        if (null !== $sharing) {
            Core_TemplateWebservice_Helper::checkSharingRowsSupported($rows['sharing']);
        }

        $isDefault = Core_TemplateWebservice_Helper::getBool($element, 'is_default');
        $isActive = Core_TemplateWebservice_Helper::getBool($element, 'is_active');

        if (empty($main) && null === $sharing && null === $isDefault && null === $isActive) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter('Nothing to change. Give at least one part or setting.');
        }

        $checkParts = array_filter(['subject' => $subject, 'body' => $parts['body'] ?? null], static fn($part) => null !== $part);
        $this->checkTemplateVariables($moduleName, $checkParts, (bool)Core_TemplateWebservice_Helper::getBool($element, 'accept_unknown'));

        if (Core_TemplateWebservice_Helper::getBool($element, 'check_only')) {
            return Core_TemplateWebservice_Helper::getCheckOnlyResult([
                'name' => (string)$rows['main']['templatename'],
                'module' => $moduleName,
                'used_by_others' => $this->getUsedByOthers($rows),
                'removed' => $removed,
            ]);
        }

        // The backup is written first; saveBackup() throws when it fails, so the template is not changed then.
        $backupId = (new Core_TemplateBackup_Model())->saveBackup(self::MAKER, $templateId, ['main' => $rows['main']], Core_TemplateBackup_Model::REASON_UPDATE);

        if (null !== $sharing) {
            $main['sharingtype'] = $sharing['sharing'];
        }

        $this->saveTemplateColumns($templateId, $main);

        if (null !== $sharing) {
            EMAILMaker_Record_Model::saveSharing($templateId, $sharing['sharing'], $sharing['members']);
        }

        if (null !== $isDefault || null !== $isActive) {
            $this->saveUserStatus($templateId, $moduleName, $rows['userstatus'], $isDefault, $isActive);
        }

        return array_merge($this->getTemplateSummary($this->getTemplateRows($templateId)), [
            'backup_id' => (string)$backupId,
            'removed' => $removed,
        ]);
    }

    /**
     * Restores name, description, category, subject and body of a template from a backup after backing up its
     * current state (template_restore). Module, owner and sharing are never changed.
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
        $main = array_intersect_key($backup['rows']['main'], array_flip(self::RESTORE_COLUMNS));

        if (empty($main)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter('The backup is empty or damaged. Nothing was changed.');
        }

        // Backups hold content saved earlier (also from the editor); it is cleaned like an update before it is written back.
        $removed = [];
        $parts = Core_TemplateWebservice_Helper::getCleanParts(['body' => $main['body'] ?? null], ['body'], $removed);

        if (isset($parts['body'])) {
            $main['body'] = $parts['body'];
        }

        if (isset($main['subject'])) {
            $main['subject'] = (string)Core_TemplateWebservice_Helper::getSubject(['subject' => $main['subject']]);
        }

        $newBackupId = $backupModel->saveBackup(self::MAKER, $templateId, ['main' => $rows['main']], Core_TemplateBackup_Model::REASON_RESTORE);
        $this->saveTemplateColumns($templateId, $main);

        return array_merge($this->getTemplateSummary($this->getTemplateRows($templateId)), [
            'restored_backup_id' => (string)$backup['id'],
            'backup_id' => (string)$newBackupId,
            'removed' => $removed,
        ]);
    }

    /**
     * Requires active EMAIL Maker, the module privilege and the EMAIL Maker profile permission DETAIL (as the list
     * and detail views); writing is checked by isTemplateCreatable() and isTemplateEditable().
     *
     * @return void
     * @throws WebServiceException ACCESS_DENIED
     */
    protected function checkTemplateAccess(): void
    {
        $userPrivileges = Users_Privileges_Model::getCurrentUserPrivilegesModel();
        $isPermitted = Users_Record_Model::getCurrentUserModel()->isAdminUser() || $this->getEMAILMaker()->checkPermissions('DETAIL');

        if (!vtlib_isModuleActive('EMAILMaker') || !$userPrivileges->hasModulePermission(getTabid('EMAILMaker')) || !$isPermitted) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to use EMAIL Maker templates.');
        }
    }

    /**
     * Refuses unknown keys and keys of PDF templates.
     *
     * @param array    $element element
     * @param string[] $allowed allowed keys
     * @return void
     * @throws WebServiceException INVALID_PARAMETER
     */
    protected function checkKeys(array $element, array $allowed): void
    {
        $pdfKeys = array_values(array_intersect(array_keys($element), self::PDF_KEYS));

        if (!empty($pdfKeys)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter(sprintf('%s only exist in PDF templates.', implode(', ', $pdfKeys)));
        }

        $unknownKeys = array_values(array_diff(array_keys($element), $allowed));

        if (!empty($unknownKeys)) {
            throw Core_TemplateWebservice_Helper::getInvalidParameter(sprintf('Unknown keys: %s.', implode(', ', $unknownKeys)));
        }
    }

    /**
     * Returns the rows of a template the current user may edit.
     *
     * @param int $templateId template id
     * @return array
     * @throws WebServiceException RECORD_NOT_FOUND, ACCESS_DENIED
     */
    protected function getEditableTemplateRows(int $templateId): array
    {
        $this->checkTemplateAccess();
        $rows = $this->getTemplateRows($templateId);

        if (!$this->getEMAILMaker()->isTemplateEditable($templateId)) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to change this e-mail template.');
        }

        $this->getTemplateModule($rows);

        return $rows;
    }

    /**
     * Returns the module of a stored template, checked like a new template module. EMAIL Maker templates may have
     * no module; they use only the general, company, user and recipient variables.
     *
     * @param array $rows template rows
     * @return string module name, empty for a template without a module
     * @throws WebServiceException
     */
    protected function getTemplateModule(array $rows): string
    {
        $moduleName = trim((string)$rows['main']['module']);

        return '' === $moduleName ? '' : Core_TemplateWebservice_Helper::getTargetModule($moduleName);
    }

    /**
     * Returns the stored template row, the current user's status row and the sharing rows, not HTML-encoded.
     * E-mail themes are not templates of a module and are reported as not found.
     *
     * @param int $templateId template id
     * @return array ['main' => array, 'userstatus' => array, 'sharing' => array]
     * @throws WebServiceException RECORD_NOT_FOUND
     */
    protected function getTemplateRows(int $templateId): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT * FROM vtiger_emakertemplates WHERE templateid = ? AND deleted = ? AND (is_theme IS NULL OR is_theme = ?)', [$templateId, 0, 0]);
        $main = $db->fetchByAssoc($result, -1, false);

        if (empty($main)) {
            throw new WebServiceException(WebServiceErrorCode::$RECORDNOTFOUND, 'E-mail template not found.');
        }

        $result = $db->pquery(
            'SELECT is_active, is_default, sequence FROM vtiger_emakertemplates_userstatus WHERE templateid = ? AND userid = ?',
            [$templateId, Users_Record_Model::getCurrentUserModel()->getId()]
        );
        $userStatus = $db->fetchByAssoc($result, -1, false);
        $result = $db->pquery('SELECT shareid, setype FROM vtiger_emakertemplates_sharing WHERE templateid = ?', [$templateId]);
        $sharing = [];

        while ($row = $db->fetchByAssoc($result, -1, false)) {
            $sharing[] = $row;
        }

        return ['main' => $main, 'userstatus' => is_array($userStatus) ? $userStatus : [], 'sharing' => $sharing];
    }

    /**
     * Writes changed template columns.
     *
     * @param int   $templateId template id
     * @param array $columns    column => value
     * @return void
     */
    protected function saveTemplateColumns(int $templateId, array $columns): void
    {
        if (empty($columns)) {
            return;
        }

        $assignments = implode(', ', array_map(static fn($column) => '`' . $column . '` = ?', array_keys($columns)));
        PearDatabase::getInstance()->pquery(
            'UPDATE vtiger_emakertemplates SET ' . $assignments . ' WHERE templateid = ?',
            array_merge(array_values($columns), [$templateId])
        );
    }

    /**
     * Saves the current user's active and detail-view default status, keeping the list-view default and the order.
     *
     * @param int       $templateId template id
     * @param string    $moduleName template module
     * @param array     $userStatus current status row of the user
     * @param bool|null $isDefault  detail-view default, null to keep
     * @param bool|null $isActive   active, null to keep
     * @return void
     */
    protected function saveUserStatus(int $templateId, string $moduleName, array $userStatus, ?bool $isDefault, ?bool $isActive): void
    {
        $default = (int)($userStatus['is_default'] ?? 0);
        $listViewDefault = 2 <= $default ? '1' : '0';
        $detailViewDefault = null === $isDefault ? (1 === $default % 2 ? '1' : '0') : ($isDefault ? '1' : '0');
        $active = null === $isActive ? (string)($userStatus['is_active'] ?? '1') : ($isActive ? '1' : '0');
        $order = (string)($userStatus['sequence'] ?? '1');

        EMAILMaker_Record_Model::saveUserStatus($templateId, $moduleName, $active, $listViewDefault, $detailViewDefault, $order);
    }

    /**
     * Checks the variables of the changed parts against the variables of the template module.
     *
     * @param string $moduleName    template module
     * @param array  $parts         part name => text
     * @param bool   $acceptUnknown true when the user confirmed unknown variables
     * @return void
     * @throws Exception
     */
    protected function checkTemplateVariables(string $moduleName, array $parts, bool $acceptUnknown): void
    {
        if (empty($parts)) {
            return;
        }

        $variables = Core_TemplateVariables_Model::getInstance(self::MAKER)->getVariables($moduleName, ['general' => $this->getGeneralVariables()]);
        Core_TemplateVariables_Helper::checkVariables(self::MAKER, $moduleName, $parts, Core_TemplateVariables_Model::getKnownVariables($variables), $acceptUnknown);
    }

    /**
     * Returns the general variables of EMAIL Maker (CRM and portal URLs, support contacts).
     *
     * @return array variable => label
     */
    protected function getGeneralVariables(): array
    {
        $variables = [];

        foreach (EMAILMaker_Fields_Model::getGeneralFieldsOptions() as $name => $label) {
            $variables['$' . $name . '$'] = $label;
        }

        return $variables;
    }

    /**
     * Describes who else uses the template.
     *
     * @param array $rows template rows
     * @return string[]
     */
    protected function getUsedByOthers(array $rows): array
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT COUNT(*) AS count FROM vtiger_emakertemplates_userstatus WHERE templateid = ? AND userid <> ? AND is_default > ?',
            [$rows['main']['templateid'], Users_Record_Model::getCurrentUserModel()->getId(), 0]
        );
        $otherDefaults = (int)$db->query_result($result, 0, 'count');

        return Core_TemplateWebservice_Helper::getUsedByOthers(
            (int)$rows['main']['owner'],
            (string)$rows['main']['sharingtype'],
            Core_TemplateWebservice_Helper::getMembersFromRows($rows['sharing']),
            $otherDefaults
        );
    }

    /**
     * Returns the template summary shared by create, get, update and restore.
     *
     * @param array $rows template rows
     * @return array
     */
    protected function getTemplateSummary(array $rows): array
    {
        $main = $rows['main'];
        $userStatus = $rows['userstatus'];
        $default = (int)($userStatus['is_default'] ?? 0);

        return [
            'maker' => self::MAKER,
            'id' => (string)$main['templateid'],
            'name' => (string)$main['templatename'],
            'module' => (string)$main['module'],
            'description' => (string)$main['description'],
            'subject' => (string)$main['subject'],
            'category' => (string)$main['category'],
            'sharing' => (string)$main['sharingtype'],
            'members' => Core_TemplateWebservice_Helper::getMembersFromRows($rows['sharing']),
            'owner' => Core_TemplateWebservice_Helper::getUserName((int)$main['owner']),
            'is_active' => '0' !== (string)($userStatus['is_active'] ?? '1'),
            'is_default' => 1 === $default % 2,
            'used_by_others' => $this->getUsedByOthers($rows),
            'url' => Core_TemplateWebservice_Helper::getUrl('module=EMAILMaker&view=Detail&record=' . (int)$main['templateid']),
        ];
    }

    /**
     * Returns the EMAIL Maker model.
     *
     * @return EMAILMaker_EMAILMaker_Model
     */
    protected function getEMAILMaker(): EMAILMaker_EMAILMaker_Model
    {
        return EMAILMaker_EMAILMaker_Model::getInstance();
    }
}
