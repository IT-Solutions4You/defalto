<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

// The ModTracker module class (tracking settings of modules) is not autoloaded.
include_once 'modules/ModTracker/ModTracker.php';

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
    /** Modules of the profile: the contact itself and its organization. */
    public const PROFILE_MODULES = ['Contacts', 'Accounts'];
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

                $sources = $this->getAccessibleSourceModules($moduleName);
                $isView = isset(Settings_CustomerPortal_Module_Model::VIEW_MODULES[$moduleName]);

                if ((int)$moduleModel->get('visible') !== 1 || !vtlib_isModuleActive($moduleName)
                    || ($isView ? !$sources : !$moduleModel->isEntityModule() || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView'))) {
                    continue;
                }

                // A view module only shows records of its source modules: never created or edited from the portal.
                $this->portalModules[$moduleName] = [
                    'tabid' => (int)$tabId,
                    'create' => !$isView && (int)$moduleModel->get('createrecord') === 1,
                    'edit' => !$isView && (int)$moduleModel->get('editrecord') === 1,
                    'mode' => $this->getRecordMode($settingsModel, (int)$tabId),
                    'sources' => $sources,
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
        if ($this->isViewModule($moduleName)) {
            $this->checkViewRecordAccess($recordId, $moduleName, $action);

            return;
        }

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
        return $moduleName !== 'Faq' && !$this->isViewModule($moduleName) && !$this->isWholeModuleInScope($moduleName);
    }

    /**
     * Tells whether the contact may read and add comments on records of the module: comments are allowed for the
     * module (isCommentModule()), ModComments is active and permitted to the technical user.
     *
     * @param string $moduleName Module name
     * @return bool True when the portal may show comments
     */
    public function hasComments(string $moduleName): bool
    {
        return $this->isCommentModule($moduleName)
            && vtlib_isModuleActive('ModComments')
            && Users_Privileges_Model::isPermitted('ModComments', 'DetailView');
    }

    /**
     * Returns the portal modules shown as related records of a module: the related modules selected in
     * Settings → Customer Portal, or every portal module with a relation to the module when nothing is selected.
     *
     * @param string $moduleName Module of the parent record
     * @return array Related module names
     */
    public function getRelatedModuleNames(string $moduleName): array
    {
        $portalModules = $this->getPortalModules();
        $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
        $selected = $settingsModel->getRelatedModules($moduleName)[$moduleName] ?? null;
        $moduleNames = [];

        if (is_array($selected)) {
            foreach ($selected as $item) {
                if ((int)($item['value'] ?? 0) === 1) {
                    $moduleNames[] = (string)($item['name'] ?? '');
                }
            }
        } else {
            foreach (Vtiger_Relation_Model::getAllRelations(Vtiger_Module_Model::getInstance($moduleName)) as $relationModel) {
                $moduleNames[] = $relationModel->getRelationModuleName();
            }
        }

        return array_values(array_unique(array_filter($moduleNames, fn(string $name) => isset($portalModules[$name]) && $name !== $moduleName)));
    }

    /**
     * Returns the records related to a record that the contact may see.
     *
     * @param int    $parentId      Parent record, already checked with checkRecordAccess()
     * @param string $parentModule  Module of the parent record
     * @param string $relatedModule Related portal module
     * @return array Record ids
     */
    public function getRelatedRecordIdsOf(int $parentId, string $parentModule, string $relatedModule): array
    {
        if (!$this->isModuleAccessible($relatedModule, self::ACTION_VIEW)) {
            return [];
        }

        return array_values(array_filter(
            $this->fetchRelatedIds($parentId, $parentModule, $relatedModule),
            fn(int $recordId) => $this->isRecordAccessible($recordId, $relatedModule)
        ));
    }

    /**
     * Tells whether the contact may download a stored file: the file of a document visible to the contact, or an
     * attachment of a public comment on a record whose comments the contact may read.
     *
     * @param int    $ownerId     Record owning the file
     * @param string $ownerModule Module of the owner: Documents or ModComments
     * @return bool True when the file may be downloaded
     */
    public function isFileAccessible(int $ownerId, string $ownerModule): bool
    {
        if ($ownerModule === 'Documents') {
            return $this->isRecordAccessible($ownerId, 'Documents');
        }

        if ($ownerModule !== 'ModComments' || !vtlib_isModuleActive('ModComments')) {
            return false;
        }

        $commentModel = Vtiger_Record_Model::getInstanceById($ownerId, 'ModComments');
        $relatedId = (int)$commentModel->get('related_to');
        $relatedModule = $relatedId > 0 ? (string)Vtiger_Functions::getCRMRecordType($relatedId) : '';

        return (int)$commentModel->get('is_private') === 0
            && $relatedModule !== ''
            && $this->hasComments($relatedModule)
            && $this->isRecordAccessible($relatedId, $relatedModule);
    }

    /**
     * Tells whether records of the module can be downloaded as PDF in the portal: PDF Maker is active, supports
     * portal templates (the free PDF Maker of Defalto; the PDF Maker extension installed by the Installer replaces
     * it with its own classes without them) and the module's template is marked for the customer portal.
     *
     * @param string $moduleName Module name
     * @return bool True when the portal may offer a PDF
     */
    public function isPdfModule(string $moduleName): bool
    {
        // The PDF is generated from the only template of the module; never offer it when that could be an internal one.
        return !$this->isViewModule($moduleName)
            && vtlib_isModuleActive('PDFMaker')
            && $this->isPortalPdfSupported()
            && !empty($this->getPdfTemplateIds($moduleName))
            && PDFMaker_PDFMaker_Model::isPortalTemplateGenerated($moduleName);
    }

    /**
     * Tells whether the installed PDF Maker can generate portal PDFs.
     *
     * @return bool True when PDF Maker has the portal template methods
     */
    protected function isPortalPdfSupported(): bool
    {
        return class_exists('PDFMaker_PDFMaker_Model')
            && method_exists('PDFMaker_PDFMaker_Model', 'getPortalTemplateIds')
            && method_exists('PDFMaker_PDFMaker_Model', 'isPortalTemplateGenerated')
            && method_exists('PDFMaker_PDFMaker_Model', 'getPdfDocument');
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
     * @return array|null Null when all files are allowed, otherwise the Api translation key of the first problem
     *                    followed by its placeholder values, e.g. ['LBL_FILE_TOO_LARGE', 'scan.pdf', 10]
     */
    public function getUploadedFilesError(array $uploadedFiles): ?array
    {
        if (empty($uploadedFiles)) {
            return null;
        }

        $limits = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getUploadLimits();

        if (count($uploadedFiles) > $limits['max_files']) {
            return ['LBL_FILES_TOO_MANY', $limits['max_files']];
        }

        foreach ($uploadedFiles as $file) {
            $name = (string)$file['name'];

            if (!$this->isCompleteUpload($file)) {
                return ['LBL_FILE_NOT_UPLOADED', $name];
            }

            if ($file['size'] > $limits['max_size_mb'] * 1048576) {
                return ['LBL_FILE_TOO_LARGE', $name, $limits['max_size_mb']];
            }

            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $limits['extensions'], true)) {
                return ['LBL_FILE_TYPE_NOT_ALLOWED', $name];
            }
        }

        return null;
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
     * Tells whether a referenced record may be shown with its name in a field value: a record of a portal module
     * in the contact scope, or a product or service (catalog records). Anything else (other customers' contacts or
     * organizations, internal records) is returned as an empty value.
     *
     * @param int    $recordId   Referenced record id
     * @param string $moduleName Module of the referenced record
     * @return bool True when the name may be shown
     */
    public function isReferenceVisible(int $recordId, string $moduleName): bool
    {
        if (in_array($moduleName, ['Products', 'Services'], true)) {
            return true;
        }

        return isset($this->getPortalModules()[$moduleName]) && $this->isRecordInScope($recordId, $moduleName);
    }

    /**
     * Returns the modules of a reference field whose records the contact may choose: the referenced modules shown
     * in the portal. portal.records.save accepts only records of these modules in the contact scope.
     *
     * @param Vtiger_Field_Model $fieldModel Reference field
     * @return array Module names
     */
    public function getReferenceModuleNames(Vtiger_Field_Model $fieldModel): array
    {
        return array_values(array_filter(
            (array)$fieldModel->getReferenceList(),
            fn(string $moduleName) => $this->isModuleAccessible($moduleName, self::ACTION_VIEW)
        ));
    }

    /**
     * Tells whether the contact may fill in a reference field of a portal module: the field is writable on create or
     * edit (where the module allows it) and refers to at least one module shown in the portal.
     *
     * @param string             $moduleName Portal module of the form
     * @param Vtiger_Field_Model $fieldModel Field of the module
     * @return bool True when the contact may choose a record in the field
     */
    public function isReferenceFieldWritable(string $moduleName, Vtiger_Field_Model $fieldModel): bool
    {
        if ($fieldModel->getFieldDataType() !== 'reference' || empty($this->getReferenceModuleNames($fieldModel))) {
            return false;
        }

        foreach ([self::ACTION_CREATE, self::ACTION_EDIT] as $action) {
            if ($this->isModuleAccessible($moduleName, $action) && in_array($fieldModel->getName(), $this->getFieldNames($moduleName, $action), true)) {
                return true;
            }
        }

        return false;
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
     * Returns the visible fields shown as columns of the record list: the columns of the module filter "All"
     * that the contact may see, in the order of the filter, or the first five visible fields when the filter has
     * none of them. The record number (for example the order number) is always the first column when it is visible.
     * References to the organization or contact are never columns: the contact sees only its own records.
     *
     * @param string $moduleName Module name
     * @return array Field names
     */
    public function getListFieldNames(string $moduleName): array
    {
        $visibleFields = array_values(array_filter(
            $this->getFieldNames($moduleName, self::ACTION_VIEW),
            fn(string $fieldName) => !$this->isProfileReferenceField($moduleName, $fieldName)
        ));
        $filterFields = [];

        foreach (CustomView_Record_Model::getAllFilterByModule($moduleName)->getSelectedFields() as $column) {
            $filterFields[] = explode(':', (string)$column)[2] ?? '';
        }

        $listFields = array_values(array_intersect($filterFields, $visibleFields)) ?: array_slice($visibleFields, 0, 5);
        $numberFields = array_values(array_filter($visibleFields, fn(string $fieldName) => $this->isRecordNumberField($moduleName, $fieldName)));

        return array_values(array_unique([...$numberFields, ...$listFields]));
    }

    /**
     * Tells whether a field references only the organization or contact of the customer (Accounts, Contacts), whose
     * records the portal shows only in the profile.
     *
     * @param string $moduleName Module name
     * @param string $fieldName  Field name
     * @return bool True for such a reference field
     */
    protected function isProfileReferenceField(string $moduleName, string $fieldName): bool
    {
        $fieldModel = Vtiger_Module_Model::getInstance($moduleName)->getField($fieldName);
        $referenceModules = $fieldModel && 'reference' === $fieldModel->getFieldDataType() ? (array)$fieldModel->getReferenceList() : [];

        return [] !== $referenceModules && [] === array_diff($referenceModules, self::PROFILE_MODULES);
    }

    /**
     * Tells whether a field is the automatic record number of the module (for example salesorder_no).
     *
     * @param string $moduleName Module name
     * @param string $fieldName  Field name
     * @return bool True for the record number field
     */
    protected function isRecordNumberField(string $moduleName, string $fieldName): bool
    {
        $fieldModel = Vtiger_Module_Model::getInstance($moduleName)->getField($fieldName);

        return $fieldModel && 4 === (int)$fieldModel->get('uitype');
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

        return $this->getSettingsFieldNames($moduleName, $this->getFieldInfo($moduleName), $action);
    }

    /**
     * Returns the profile fields of the contact (Contacts) or of its organization (Accounts) selected in
     * Settings → Customer Portal. Both modules are never listed as portal modules (the settings refuse to enable
     * them), so their fields are read from the settings directly. The organization is always read only; the
     * contact may change its fields only when the settings allow editing Contacts.
     *
     * @param string $moduleName Contacts or Accounts
     * @param string $action     ACTION_VIEW for readable fields, ACTION_EDIT for changeable fields
     * @return array Field names
     */
    public function getProfileFieldNames(string $moduleName, string $action): array
    {
        if (!in_array($moduleName, self::PROFILE_MODULES, true) || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView')) {
            return [];
        }

        if ($action !== self::ACTION_VIEW && !$this->isProfileEditable($moduleName)) {
            return [];
        }

        $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
        $fieldInfo = json_decode(decode_html((string)$settingsModel->getSelectedFields(getTabid($moduleName))), true);

        return $this->getSettingsFieldNames($moduleName, is_array($fieldInfo) ? $fieldInfo : [], $action);
    }

    /**
     * Tells whether the contact may change profile fields of the module: only its own contact record, and only
     * when Settings → Customer Portal allows editing Contacts.
     *
     * @param string $moduleName Contacts or Accounts
     * @return bool True when the profile fields of the module are changeable
     */
    public function isProfileEditable(string $moduleName): bool
    {
        if ($moduleName !== 'Contacts' || !Users_Privileges_Model::isPermitted($moduleName, 'EditView')) {
            return false;
        }

        $moduleModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getModulesList()[getTabid($moduleName)] ?? null;

        return $moduleModel !== null && (int)$moduleModel->get('editrecord') === 1;
    }

    /**
     * Returns the active, viewable fields of the portal field settings; for writing only the writable ones. The fields
     * follow the layout of the CRM: by the order of their blocks, then by their order within the block.
     *
     * @param string $moduleName Module name
     * @param array  $fieldInfo  Field name => 1 when the portal settings mark it editable
     * @param string $action     ACTION_VIEW, ACTION_CREATE or ACTION_EDIT
     * @return array Field names
     */
    protected function getSettingsFieldNames(string $moduleName, array $fieldInfo, string $action): array
    {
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

            $fieldNames[$fieldName] = [(int)($fieldModel->block->sequence ?? 0), (int)$fieldModel->get('sequence'), count($fieldNames)];
        }

        asort($fieldNames);

        return array_keys($fieldNames);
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
     * Tells whether a portal module is a view of the records of other modules (Settings_CustomerPortal_Module_Model::
     * VIEW_MODULES, for example Payments of incoming and outgoing payments).
     *
     * @param string $moduleName Module name
     * @return bool True for a view module
     */
    public function isViewModule(string $moduleName): bool
    {
        return isset(Settings_CustomerPortal_Module_Model::VIEW_MODULES[$moduleName]);
    }

    /**
     * Returns the source modules of a view module the technical user may read, empty for other modules.
     *
     * @param string $moduleName View module
     * @return array Source module names
     */
    public function getViewSourceModules(string $moduleName): array
    {
        return $this->getPortalModules()[$moduleName]['sources'] ?? [];
    }

    /**
     * Returns the active source modules of a view module that the technical user may read.
     *
     * @param string $moduleName Module name
     * @return array Source module names, empty for a module that is not a view
     */
    protected function getAccessibleSourceModules(string $moduleName): array
    {
        $sources = [];

        foreach (Settings_CustomerPortal_Module_Model::VIEW_MODULES[$moduleName] ?? [] as $sourceModule) {
            if (vtlib_isModuleActive($sourceModule) && Users_Privileges_Model::isPermitted($sourceModule, 'DetailView')) {
                $sources[] = $sourceModule;
            }
        }

        return $sources;
    }

    /**
     * Returns the payments of a payment module (a source of a view module) applied to documents the contact sees in
     * the portal, for example the payments of its invoices. Payments are usually linked to the document, not to the
     * contact, so without them the contact would miss the payments of its own invoices.
     *
     * @param string $moduleName Payment module
     * @return int[] Payment ids, empty for other modules
     */
    protected function getDocumentPaymentIds(string $moduleName): array
    {
        $isViewSource = false;

        foreach ($this->getPortalModules() as $module) {
            $isViewSource = $isViewSource || in_array($moduleName, $module['sources'], true);
        }

        if (!$isViewSource) {
            return [];
        }

        $config = Core_PaymentConfig_Helper::getInstance($moduleName);
        $documentIds = [];

        foreach ($config->getIntegrationModel()->retrieveAll() as $documentModule => $integration) {
            if ((int)$integration['active'] === 1 && isset($this->getPortalModules()[$documentModule]) && !$this->isViewModule($documentModule)) {
                array_push($documentIds, ...$this->getScopeRecordIds($documentModule));
            }
        }

        return $config->getAssociatedModel()->fetchPaymentIdsForDocuments(array_values(array_unique($documentIds)));
    }

    /**
     * Returns the record mode of a module: its own portal setting, or the setting of the view module that shows it.
     *
     * @param string $moduleName Module name
     * @return string mine, all or published
     */
    protected function getRecordModeOf(string $moduleName): string
    {
        $portalModules = $this->getPortalModules();

        if (isset($portalModules[$moduleName])) {
            return $portalModules[$moduleName]['mode'];
        }

        foreach ($portalModules as $module) {
            if (in_array($moduleName, $module['sources'], true)) {
                return $module['mode'];
            }
        }

        return 'mine';
    }

    /**
     * Checks a record shown through a view module: it must be a record of one of its source modules, in the
     * scope of that module and readable by the technical user. View modules are read only.
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName View module
     * @param string $action     ACTION_VIEW
     * @return void
     * @throws Exception ACCESS_DENIED for another action or a module not in the portal, NOT_FOUND for a record outside the scope
     */
    protected function checkViewRecordAccess(int $recordId, string $moduleName, string $action): void
    {
        if ($action !== self::ACTION_VIEW || !$this->isModuleAccessible($moduleName, $action)) {
            throw new Exception('Action not allowed in module ' . $moduleName, Core_OperationError_Helper::ACCESS_DENIED);
        }

        $sourceModule = $recordId > 0 && isRecordExists($recordId) ? (string)Vtiger_Functions::getCRMRecordType($recordId) : '';

        if (!in_array($sourceModule, $this->getViewSourceModules($moduleName), true)
            || !$this->isRecordInScope($recordId, $sourceModule)
            || !Users_Privileges_Model::isPermitted($sourceModule, 'DetailView', $recordId)) {
            throw new Exception('Record not found', Core_OperationError_Helper::NOT_FOUND);
        }
    }

    /**
     * Tells whether the module is a catalog shared by all contacts (published FAQ articles, or Products and
     * Services in the mode "all") rather than records of the contact.
     *
     * @param string $moduleName Module name
     * @return bool True for a shared catalog module
     */
    public function isSharedCatalogModule(string $moduleName): bool
    {
        return $moduleName === 'Faq' || $this->isWholeModuleInScope($moduleName);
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
                default => $this->removeHiddenStatusIds($moduleName, $this->getRelatedRecordIds($moduleName)),
            };
        }

        return $this->recordIdsCache[$moduleName];
    }

    /**
     * Leaves out the records in the statuses hidden in the portal (Settings → Customer Portal, Hide by status), so
     * lists, details, related records, counters and the payments of the documents follow the setting.
     *
     * @param string $moduleName Module name
     * @param int[]  $recordIds  Record ids of the contact
     * @return int[] Record ids without the hidden ones
     */
    protected function removeHiddenStatusIds(string $moduleName, array $recordIds): array
    {
        $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
        $hiddenStatuses = $settingsModel->getHiddenStatuses($moduleName);

        if (!$hiddenStatuses || !$recordIds) {
            return $recordIds;
        }

        // The status field (STATUS_FIELDS) is a column of the base table of its module, which every query contains;
        // the setting applies also when the field is not visible to the portal user.
        $fieldModel = $settingsModel->getStatusField($moduleName);
        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->addRecordIdsCondition($recordIds);
        $queryGenerator->addColumnValuesCondition($fieldModel->get('table'), $fieldModel->get('column'), $hiddenStatuses);
        $hiddenIds = array_map('intval', array_keys($queryGenerator->getProjectedRows()));

        return array_values(array_diff($recordIds, $hiddenIds));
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

        if ($this->getAccountId() > 0 && $this->getRecordModeOf($moduleName) === 'all') {
            $parents[] = [$this->getAccountId(), 'Accounts'];
        }

        $recordIds = [];

        foreach ($parents as [$parentId, $parentModule]) {
            array_push($recordIds, ...$this->fetchRelatedIds($parentId, $parentModule, $moduleName));
        }

        array_push($recordIds, ...$this->getDocumentPaymentIds($moduleName));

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

        if (!$relationModel || !$this->hasRelationQuery($relationModel, $moduleName, $parentModule)) {
            return [];
        }

        global $currentModule;

        $parentRecordModel = Vtiger_Record_Model::getInstanceById($parentId, $parentModule);
        $relationListView = Vtiger_RelationListView_Model::getInstance($parentRecordModel, $moduleName, $relationModel->get('label'));
        // CRMEntity::get_dependents_list() finds the relation field of a relation without relationfieldid through the
        // global $currentModule, which the web UI sets from the request; the API sets it to the parent module.
        $previousModule = $currentModule;
        $currentModule = $parentModule;
        $query = preg_replace('/[ \t\n\r]+/', ' ', (string)$relationListView->getRelationQuery());
        $currentModule = $previousModule;
        $fromPosition = $this->getMainFromPosition($query);

        if ($fromPosition === null) {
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

    /**
     * Tells whether the related list of a relation can build its query. A dependent list (get_dependents_list)
     * needs a relation field (uitype 10) of the related module registered for the parent module; without it the core
     * throws "Invalid Dependent List missing UIType 10 fields" (e.g. a module whose reference field was registered
     * for another module in vtiger_fieldmodulerel). Such a relation simply has no records in the scope.
     *
     * @param Vtiger_Relation_Model $relationModel Relation from the parent module
     * @param string                $moduleName    Related module
     * @param string                $parentModule  Parent module
     * @return bool True when the relation query can be built
     */
    protected function hasRelationQuery(Vtiger_Relation_Model $relationModel, string $moduleName, string $parentModule): bool
    {
        if ($relationModel->get('name') !== 'get_dependents_list') {
            return true;
        }

        $relationFieldId = (int)$relationModel->get('relationfieldid');

        if ($relationFieldId > 0) {
            $fieldModel = Vtiger_Field_Model::getInstance($relationFieldId);

            return $fieldModel && (int)$fieldModel->get('uitype') === 10;
        }

        // The same lookup as CRMEntity::get_dependents_list(): a uitype 10 field registered in vtiger_fieldmodulerel
        // for exactly this module and parent module.
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT 1 FROM vtiger_field WHERE uitype = 10 AND fieldid IN (SELECT fieldid FROM vtiger_fieldmodulerel WHERE relmodule = ? AND module = ?) LIMIT 1',
            [$parentModule, $moduleName]
        );

        return (int)$db->num_rows($result) > 0;
    }

    /**
     * Returns the position of the FROM keyword of the main query: the first " FROM " outside parentheses and quoted
     * strings, so a sub-select in the select list of a relation query does not cut the query in the wrong place.
     *
     * @param string $query SQL query with single spaces
     * @return int|null Position of " FROM ", or null when there is none
     */
    protected function getMainFromPosition(string $query): ?int
    {
        $depth = 0;
        $quote = '';
        $length = strlen($query);

        for ($position = 0; $position < $length; $position++) {
            $character = $query[$position];

            if ($quote !== '') {
                if ($character === '\\') {
                    $position++;
                } elseif ($character === $quote) {
                    $quote = '';
                }

                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
            } elseif ($character === '(') {
                $depth++;
            } elseif ($character === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($depth === 0 && $character === ' ' && strcasecmp(substr($query, $position, 6), ' FROM ') === 0) {
                return $position;
            }
        }

        return null;
    }
}
