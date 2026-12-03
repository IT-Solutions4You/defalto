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
 * Access policy of one customer portal contact: the only place that decides which modules, records and
 * fields a portal contact may see or change.
 *
 * - Modules: visible in Settings → Customer Portal and permitted to the technical user; create and edit
 *   only where the portal settings allow it.
 * - Records: Contacts only the contact itself, Accounts only its organization, FAQ only published articles,
 *   Products and Services all records in the mode "all", project tasks and milestones of accessible projects,
 *   other modules the records related to the contact (mode "mine") or to the contact and its organization
 *   (mode "all"). A record outside the scope is reported as NOT_FOUND.
 * - Fields: the fields selected in the portal settings and permitted to the technical user; writable only
 *   when the settings mark them editable, never ownership, portal access or relation fields.
 * CRM permissions of the technical user always apply on top of this policy.
 */
class Api_PortalPolicy_Model extends Core_RecordScope_Model
{
    /** Fields a portal contact may never change. */
    protected const PROTECTED_FIELDS = [
        'assigned_user_id', 'creator_user_id', 'modifiedby', 'createdtime', 'modifiedtime', 'source',
        'portal', 'support_start_date', 'support_end_date', 'user_name', 'last_login_time',
        'contact_id', 'account_id', 'parent_id', 'related_to', 'linktoaccountscontacts', 'projectid',
    ];
    /** Fields a portal contact may never change in one module: the e-mail of a contact is its portal user name. */
    protected const PROTECTED_MODULE_FIELDS = [
        'Contacts' => ['email'],
    ];
    /** Fields the portal could always change in the previous portal API (closing a ticket, accepting a quote). */
    protected const ALWAYS_WRITABLE_FIELDS = [
        'HelpDesk' => ['ticketstatus', 'ticketpriorities'],
        'Quotes' => ['quotestage'],
    ];
    /** Modules whose records belong to a project. */
    protected const PROJECT_CHILD_MODULES = ['ProjectTask', 'ProjectMilestone'];

    protected int $contactId;
    protected ?int $accountId = null;
    protected ?array $portalModules = null;
    protected array $recordIdsCache = [];
    protected array $fieldInfoCache = [];

    /**
     * Creates the policy of a portal contact.
     *
     * @param int $contactId Portal contact id
     * @return self
     */
    public static function getInstance(int $contactId): self
    {
        $instance = new self();
        $instance->contactId = $contactId;

        return $instance;
    }

    /**
     * Returns the portal contact id.
     *
     * @return int Contact id
     */
    public function getContactId(): int
    {
        return $this->contactId;
    }

    /**
     * Returns the organization of the portal contact.
     *
     * @return int Account id, 0 when the contact has none
     */
    public function getAccountId(): int
    {
        if ($this->accountId === null) {
            $this->accountId = (int)Vtiger_Record_Model::getInstanceById($this->contactId, 'Contacts')->get('account_id');
        }

        return $this->accountId;
    }

    /**
     * Returns the modules enabled for the portal, in the order of the portal settings.
     *
     * @return array Module name => ['create' => bool, 'edit' => bool, 'mode' => mine|all|published]
     */
    public function getPortalModules(): array
    {
        if ($this->portalModules === null) {
            $this->portalModules = [];
            $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');

            foreach ($settingsModel->getModulesList() as $tabId => $moduleModel) {
                $moduleName = $moduleModel->getName();

                if ((int)$moduleModel->get('visible') !== 1 || !$moduleModel->isEntityModule() || !vtlib_isModuleActive($moduleName)
                    || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView')) {
                    continue;
                }

                $this->portalModules[$moduleName] = [
                    'tabid' => (int)$tabId,
                    'create' => (int)$moduleModel->get('createrecord') === 1,
                    'edit' => (int)$moduleModel->get('editrecord') === 1,
                    'mode' => $this->getRecordMode($settingsModel, (int)$tabId),
                ];
            }
        }

        return $this->portalModules;
    }

    /**
     * {@inheritdoc}
     * Create and edit also need the portal setting of the module and the CRM permission of the technical user.
     *
     * @param string $moduleName Module name
     * @param string $action     ACTION_* constant
     * @return bool True when the action is allowed
     */
    public function isModuleAccessible(string $moduleName, string $action): bool
    {
        $module = $this->getPortalModules()[$moduleName] ?? null;

        if ($module === null) {
            return false;
        }

        return match ($action) {
            self::ACTION_VIEW => true,
            self::ACTION_CREATE => $module['create'] && Users_Privileges_Model::isPermitted($moduleName, 'CreateView'),
            self::ACTION_EDIT => $module['edit'] && Users_Privileges_Model::isPermitted($moduleName, 'EditView'),
            default => false,
        };
    }

    /**
     * {@inheritdoc}
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName Module of the record
     * @param string $action     ACTION_VIEW or ACTION_EDIT
     * @return void
     * @throws Exception ACCESS_DENIED for a module or action not allowed, NOT_FOUND for a record outside the scope
     */
    public function checkRecordAccess(int $recordId, string $moduleName, string $action): void
    {
        if (!$this->isModuleAccessible($moduleName, $action)) {
            throw new Exception('Action not allowed in module ' . $moduleName, Core_OperationError_Helper::ACCESS_DENIED);
        }

        $crmAction = $action === self::ACTION_VIEW ? 'DetailView' : 'EditView';

        if ($recordId < 1 || !isRecordExists($recordId) || Vtiger_Functions::getCRMRecordType($recordId) !== $moduleName
            || !$this->isRecordInScope($recordId, $moduleName)
            || !Users_Privileges_Model::isPermitted($moduleName, $crmAction, $recordId)) {
            throw new Exception('Record not found', Core_OperationError_Helper::NOT_FOUND);
        }
    }

    /**
     * Tells whether comments of the module may be read and written by the contact. Records shared by all
     * customers (FAQ, products and services in the mode "all") are excluded, otherwise customers would see
     * each other's comments.
     *
     * @param string $moduleName Module name
     * @return bool True when the records of the module belong to the contact or its organization
     */
    public function isCommentModule(string $moduleName): bool
    {
        return $moduleName !== 'Faq' && !$this->isWholeModuleInScope($moduleName);
    }

    /**
     * Tells whether records of the module can be downloaded as PDF in the portal: PDF Maker is active and the
     * module has at least one template marked for the customer portal.
     *
     * @param string $moduleName Module name
     * @return bool True when the portal may offer a PDF
     */
    public function isPdfModule(string $moduleName): bool
    {
        return vtlib_isModuleActive('PDFMaker') && !empty($this->getPdfTemplateIds($moduleName));
    }

    /**
     * Returns the PDF Maker templates of the module marked for the customer portal. Other templates are never
     * used for the portal.
     *
     * @param string $moduleName Module name
     * @return int[] Template ids
     */
    public function getPdfTemplateIds(string $moduleName): array
    {
        return PDFMaker_PDFMaker_Model::getPortalTemplateIds($moduleName);
    }

    /**
     * Checks files uploaded by the contact against the portal upload limits of Settings → Customer Portal
     * (number of files, size of each file, allowed extensions). The limits never exceed the CRM limits, and the
     * portal client is not trusted, so the check always runs here.
     *
     * @param array $uploadedFiles List of uploaded files [['name', 'type', 'tmp_name', 'error', 'size'], ...]
     * @return void
     * @throws Exception VALIDATION_FAILED when a file breaks a limit or was not uploaded completely
     */
    public function checkUploadedFiles(array $uploadedFiles): void
    {
        if (empty($uploadedFiles)) {
            return;
        }

        $limits = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getUploadLimits();

        if (count($uploadedFiles) > $limits['max_files']) {
            throw new Exception(sprintf('At most %d files can be uploaded at once', $limits['max_files']), Core_OperationError_Helper::VALIDATION_FAILED);
        }

        foreach ($uploadedFiles as $file) {
            $name = (string)$file['name'];

            if (!$this->isCompleteUpload($file)) {
                throw new Exception(sprintf('The file %s was not uploaded', $name), Core_OperationError_Helper::VALIDATION_FAILED);
            }

            if ($file['size'] > $limits['max_size_mb'] * 1048576) {
                throw new Exception(sprintf('The file %s is larger than %d MB', $name, $limits['max_size_mb']), Core_OperationError_Helper::VALIDATION_FAILED);
            }

            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $limits['extensions'], true)) {
                throw new Exception(sprintf('The file type of %s is not allowed', $name), Core_OperationError_Helper::VALIDATION_FAILED);
            }
        }
    }

    /**
     * Tells whether a file was uploaded completely through HTTP POST and is not empty.
     *
     * @param array $file Uploaded file ['name', 'type', 'tmp_name', 'error', 'size']
     * @return bool True for a complete, non-empty upload
     */
    protected function isCompleteUpload(array $file): bool
    {
        return $file['error'] === UPLOAD_ERR_OK
            && $file['size'] > 0
            && trim((string)$file['name']) !== ''
            && is_uploaded_file((string)$file['tmp_name']);
    }

    /**
     * Tells whether the contact may see a record, without throwing.
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName Module of the record
     * @return bool True when the record is visible to the contact
     */
    public function isRecordAccessible(int $recordId, string $moduleName): bool
    {
        return $this->isModuleAccessible($moduleName, self::ACTION_VIEW)
            && $recordId > 0
            && isRecordExists($recordId)
            && Vtiger_Functions::getCRMRecordType($recordId) === $moduleName
            && $this->isRecordInScope($recordId, $moduleName)
            && Users_Privileges_Model::isPermitted($moduleName, 'DetailView', $recordId);
    }

    /**
     * Relates a record created by the contact to the contact when the record is not yet in the scope
     * (e.g. a document), so the contact can see it afterwards.
     *
     * @param int    $recordId   New record id
     * @param string $moduleName Module of the record
     * @return void
     */
    public function saveContactRelation(int $recordId, string $moduleName): void
    {
        unset($this->recordIdsCache[$moduleName]);

        if ($this->isRecordInScope($recordId, $moduleName)) {
            return;
        }

        $relationModel = Vtiger_Relation_Model::getInstance(
            Vtiger_Module_Model::getInstance('Contacts'),
            Vtiger_Module_Model::getInstance($moduleName)
        );

        if ($relationModel) {
            $relationModel->addRelation($this->contactId, $recordId);
            unset($this->recordIdsCache[$moduleName]);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @param Core_QueryGenerator_Model $queryGenerator Query of the module records
     * @param string                    $moduleName     Module name
     * @return void
     */
    public function addQueryConditions(Core_QueryGenerator_Model $queryGenerator, string $moduleName): void
    {
        if ($moduleName === 'Faq') {
            $queryGenerator->addFieldColumnCondition('faqstatus', '=', 'Published');

            return;
        }

        if ($this->isWholeModuleInScope($moduleName)) {
            return;
        }

        $queryGenerator->addRecordIdsCondition($this->getScopeRecordIds($moduleName));
    }

    /**
     * {@inheritdoc}
     *
     * @param string $moduleName Module name
     * @param string $action     ACTION_VIEW for readable fields, ACTION_CREATE or ACTION_EDIT for writable fields
     * @return array Field names
     */
    public function getFieldNames(string $moduleName, string $action): array
    {
        if (!isset($this->getPortalModules()[$moduleName])) {
            return [];
        }

        $fieldInfo = $this->getFieldInfo($moduleName);
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $fieldNames = [];

        if ($action !== self::ACTION_VIEW) {
            foreach (self::ALWAYS_WRITABLE_FIELDS[$moduleName] ?? [] as $fieldName) {
                $fieldInfo[$fieldName] ??= 1;
            }
        }

        foreach ($fieldInfo as $fieldName => $isWritable) {
            $fieldModel = $moduleModel->getField($fieldName);

            if (!$fieldModel || !$fieldModel->isActiveField() || !$fieldModel->isViewable()) {
                continue;
            }

            if ($action !== self::ACTION_VIEW && !$this->isWritableField($fieldModel, (int)$isWritable === 1)) {
                continue;
            }

            $fieldNames[] = $fieldName;
        }

        return $fieldNames;
    }

    /**
     * Tells whether a field selected in the portal settings may be written by the contact.
     *
     * @param Vtiger_Field_Model $fieldModel   Field
     * @param bool               $isPortalEdit The portal settings mark the field editable
     * @return bool True when the contact may write the field
     */
    protected function isWritableField(Vtiger_Field_Model $fieldModel, bool $isPortalEdit): bool
    {
        return $isPortalEdit
            && $fieldModel->isEditable()
            && !$fieldModel->isReadOnly()
            && !in_array($fieldModel->getName(), self::PROTECTED_FIELDS, true)
            && !in_array($fieldModel->getName(), self::PROTECTED_MODULE_FIELDS[$fieldModel->getModuleName()] ?? [], true);
    }

    /**
     * Returns the fields selected in the portal settings with their editable flag.
     *
     * @param string $moduleName Module name
     * @return array Field name => 1 for editable, 0 for read-only
     */
    protected function getFieldInfo(string $moduleName): array
    {
        if (!isset($this->fieldInfoCache[$moduleName])) {
            $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
            $fieldInfo = json_decode(decode_html((string)$settingsModel->getSelectedFields($this->getPortalModules()[$moduleName]['tabid'])), true);
            $this->fieldInfoCache[$moduleName] = is_array($fieldInfo) ? $fieldInfo : [];
        }

        return $this->fieldInfoCache[$moduleName];
    }

    /**
     * Returns the record visibility mode of a module from the portal settings.
     *
     * @param Settings_CustomerPortal_Module_Model $settingsModel Portal settings
     * @param int                                  $tabId         Module tab id
     * @return string mine, all or published
     */
    protected function getRecordMode(Settings_CustomerPortal_Module_Model $settingsModel, int $tabId): string
    {
        $visibility = (array)$settingsModel->getRecordVisiblity($tabId);

        if (!empty($visibility['all'])) {
            return 'all';
        }

        if (!empty($visibility['onlypublished'])) {
            return 'published';
        }

        return 'mine';
    }

    /**
     * Tells whether all records of the module (within CRM permissions) are in the scope.
     *
     * @param string $moduleName Module name
     * @return bool True for Products and Services in the mode "all"
     */
    protected function isWholeModuleInScope(string $moduleName): bool
    {
        return in_array($moduleName, ['Products', 'Services'], true)
            && ($this->getPortalModules()[$moduleName]['mode'] ?? '') === 'all';
    }

    /**
     * Tells whether a record of the module belongs to the scope.
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName Module of the record
     * @return bool True when the record is in the scope
     */
    protected function isRecordInScope(int $recordId, string $moduleName): bool
    {
        if ($moduleName === 'Faq') {
            return Vtiger_Record_Model::getInstanceById($recordId, 'Faq')->get('faqstatus') === 'Published';
        }

        if ($this->isWholeModuleInScope($moduleName)) {
            return true;
        }

        return in_array($recordId, $this->getScopeRecordIds($moduleName), true);
    }

    /**
     * Returns the ids of the module records in the scope.
     *
     * @param string $moduleName Module name
     * @return array Record ids
     */
    protected function getScopeRecordIds(string $moduleName): array
    {
        if (!isset($this->recordIdsCache[$moduleName])) {
            $this->recordIdsCache[$moduleName] = match (true) {
                $moduleName === 'Contacts' => [$this->contactId],
                $moduleName === 'Accounts' => $this->getAccountId() > 0 ? [$this->getAccountId()] : [],
                in_array($moduleName, self::PROJECT_CHILD_MODULES, true) => $this->getProjectChildIds($moduleName),
                default => $this->getRelatedRecordIds($moduleName),
            };
        }

        return $this->recordIdsCache[$moduleName];
    }

    /**
     * Returns the records of the module related to the contact, and in the mode "all" also to its organization.
     *
     * @param string $moduleName Module name
     * @return array Record ids
     */
    protected function getRelatedRecordIds(string $moduleName): array
    {
        $parents = [[$this->contactId, 'Contacts']];

        if ($this->getAccountId() > 0 && ($this->getPortalModules()[$moduleName]['mode'] ?? 'mine') === 'all') {
            $parents[] = [$this->getAccountId(), 'Accounts'];
        }

        $recordIds = [];

        foreach ($parents as [$parentId, $parentModule]) {
            array_push($recordIds, ...$this->fetchRelatedIds($parentId, $parentModule, $moduleName));
        }

        return array_values(array_unique($recordIds));
    }

    /**
     * Returns the project tasks or milestones of the accessible projects.
     *
     * @param string $moduleName ProjectTask or ProjectMilestone
     * @return array Record ids
     */
    protected function getProjectChildIds(string $moduleName): array
    {
        if (!isset($this->getPortalModules()['Project'])) {
            return [];
        }

        $projectIds = $this->getScopeRecordIds('Project');

        if (empty($projectIds)) {
            return [];
        }

        $fieldModel = Vtiger_Module_Model::getInstance($moduleName)->getField('projectid');
        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->addColumnValuesCondition($fieldModel->get('table'), $fieldModel->get('column'), $projectIds);

        return array_keys($queryGenerator->getProjectedRows());
    }

    /**
     * Returns the records of a module in the related list of a parent record.
     *
     * The related list query is built by the relation model with the permissions of the technical user;
     * only its select list is replaced by the record id, as Vtiger_RelationListView_Model does for counts.
     *
     * @param int    $parentId     Parent record id
     * @param string $parentModule Parent module, Contacts or Accounts
     * @param string $moduleName   Related module
     * @return array Record ids
     */
    protected function fetchRelatedIds(int $parentId, string $parentModule, string $moduleName): array
    {
        $parentModuleModel = Vtiger_Module_Model::getInstance($parentModule);
        $relationModel = Vtiger_Relation_Model::getInstance($parentModuleModel, Vtiger_Module_Model::getInstance($moduleName));

        if (!$relationModel) {
            return [];
        }

        $parentRecordModel = Vtiger_Record_Model::getInstanceById($parentId, $parentModule);
        $relationListView = Vtiger_RelationListView_Model::getInstance($parentRecordModel, $moduleName, $relationModel->get('label'));
        $query = preg_replace('/[ \t\n\r]+/', ' ', (string)$relationListView->getRelationQuery());
        $fromPosition = stripos($query, ' FROM ');

        if ($fromPosition === false) {
            return [];
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT DISTINCT vtiger_crmentity.crmid' . substr($query, $fromPosition), []);
        $recordIds = [];

        while ($row = $db->fetchByAssoc($result)) {
            $recordIds[] = (int)$row['crmid'];
        }

        return $recordIds;
    }
}
