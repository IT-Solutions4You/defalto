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
 * Technical CRM user of the customer portal: every portal call of the Api module runs as this user, so the portal
 * is limited by a normal CRM profile on top of the portal policy. It must be an active user who is not an
 * administrator (profiles and sharing do not apply to administrators). The choice is stored in
 * vtiger_customerportal_prefs (tabid 0, prefkey userid).
 *
 * createPortalUser() creates the user with its own role and profile; repeated calls reuse what exists and bring the
 * profile of the portal-api user in line with the current portal settings (modules, create and edit).
 */
class Settings_CustomerPortal_PortalUser_Model
{
    public const USER_NAME = 'portal-api';
    public const ROLE_NAME = 'Customer Portal API';
    public const PROFILE_NAME = 'Customer Portal';

    /** Modules the portal always needs besides the visible portal modules: profile, organization, comments. */
    protected const ALWAYS_VIEWED_MODULES = ['Contacts', 'Accounts', 'ModComments', 'Documents'];
    /** Modules the portal always writes: comments of customers and the profile of the contact. */
    protected const ALWAYS_CREATED_MODULES = ['ModComments'];
    protected const ALWAYS_EDITED_MODULES = ['Contacts'];

    /**
     * Returns the users that may be the portal user: active and not administrators.
     *
     * @return array user id => full name, sorted by name
     */
    public static function getCandidates(): array
    {
        $candidates = [];

        foreach (Users_Record_Model::getAll(true) as $userId => $userModel) {
            if ($userModel->get('is_admin') !== 'on') {
                $candidates[(int)$userId] = decode_html(trim($userModel->get('first_name') . ' ' . $userModel->get('last_name')));
            }
        }

        asort($candidates, SORT_NATURAL | SORT_FLAG_CASE);

        return $candidates;
    }

    /**
     * Returns the stored portal user when it is still usable.
     *
     * @return int User id, or 0 when no valid user is selected
     */
    public static function getValidUserId(): int
    {
        $userId = (int)Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getCurrentPortalUser();

        return isset(self::getCandidates()[$userId]) ? $userId : 0;
    }

    /**
     * Stores the portal user.
     *
     * @param int $userId Active non-administrator user
     * @return void
     * @throws Exception When the user cannot be the portal user
     */
    public static function savePortalUser(int $userId): void
    {
        if (!isset(self::getCandidates()[$userId])) {
            throw new Exception(vtranslate('LBL_PORTAL_USER_INVALID', 'Settings:CustomerPortal'));
        }

        self::getSettingsModel()->savePortalUserId($userId);
    }

    /**
     * Clears the selected portal user.
     *
     * @return void
     */
    public static function clearPortalUser(): void
    {
        self::getSettingsModel()->deletePortalUserId();
    }

    /**
     * Returns the portal modules whose records are private by default (Settings → Sharing Access). The portal user
     * sees only its own records there, so customers would not see their tickets or invoices until sharing rules
     * share them with the role of the portal user.
     *
     * @return array Translated module labels
     */
    public static function getPrivateSharingModules(): array
    {
        $labels = [];

        foreach (self::getSettingsModel()->getModulesList() as $moduleModel) {
            $moduleName = $moduleModel->getName();

            if ((int)$moduleModel->get('visible') !== 1) {
                continue;
            }

            // A view module (Payments) is checked through its source modules.
            $checkedModules = Settings_CustomerPortal_Module_Model::VIEW_MODULES[$moduleName] ?? ($moduleModel->isEntityModule() ? [$moduleName] : []);

            foreach ($checkedModules as $checkedModule) {
                $sharingModel = vtlib_isModuleActive($checkedModule) ? Settings_SharingAccess_Module_Model::getInstance($checkedModule) : null;

                if ($sharingModel && $sharingModel->isPrivate()) {
                    $labels[] = vtranslate($checkedModule, $checkedModule);
                }
            }
        }

        return $labels;
    }

    /**
     * Returns the model of the customer portal settings, which owns vtiger_customerportal_prefs.
     *
     * @return Settings_CustomerPortal_Module_Model
     */
    protected static function getSettingsModel(): Settings_CustomerPortal_Module_Model
    {
        return Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
    }

    /**
     * Creates the portal user with the role "Customer Portal API" and the profile "Customer Portal" and selects it.
     * A valid saved selection is preserved; when it is the portal-api user, its profile is updated to the current
     * portal settings. Named objects created by somebody else can only be reused after their permissions match.
     * The profile allows viewing shared records of the portal modules (the portal policy limits
     * them to the contact), creating and editing only where the portal settings allow it, and never deleting.
     *
     * @return int Id of the portal user
     * @throws Exception When the user cannot be created
     */
    public static function createPortalUser(): int
    {
        $db = PearDatabase::getInstance();
        $lockName = "CONCAT('portal-user-', MD5(DATABASE()))";
        $lock = $db->pquery("SELECT GET_LOCK($lockName, 5) AS acquired", []);

        if ((int)$db->query_result($lock, 0, 'acquired') !== 1) {
            throw new Exception(vtranslate('LBL_PORTAL_USER_NOT_CREATED', 'Settings:CustomerPortal'));
        }

        $userId = self::getValidUserId();

        if (!$userId) {
            $userId = self::createOrSelectPortalUser();
        } elseif ($userId === (int)getUserId_Ol(self::USER_NAME)) {
            self::updatePortalProfile($userId);
        }

        $db->pquery("SELECT RELEASE_LOCK($lockName)", []);

        return $userId;
    }

    /**
     * Updates the profile of the portal-api user to the current portal settings, e.g. after a module was enabled
     * for the portal. Only a profile used by no other user is changed; otherwise the conflict is reported.
     *
     * @param int $userId Id of the portal-api user
     * @return void
     * @throws Exception When the profile is shared with other users (also inactive ones) or the user has another profile
     */
    protected static function updatePortalProfile(int $userId): void
    {
        $profile = Settings_Profiles_Record_Model::getInstanceByName(self::PROFILE_NAME);

        if (!$profile || !self::hasOnlyProfile(getUserProfile($userId), $profile)) {
            self::reportConflict(self::USER_NAME, self::PROFILE_NAME);
        }

        if (!self::isProfileOnlyFor($profile, $userId)) {
            throw new Exception(vtranslate('LBL_PORTAL_PROFILE_SHARED', 'Settings:CustomerPortal', self::PROFILE_NAME));
        }

        $profile->set('viewall', 'off');
        $profile->set('editall', 'off');
        $profile->set('profile_permissions', self::getProfilePermissions());
        $profile->save();
    }

    /**
     * Tells whether only the given user has the profile (through any role).
     *
     * @param Settings_Profiles_Record_Model $profile Profile
     * @param int                            $userId  User id
     * @return bool True when the profile belongs to this user alone
     */
    protected static function isProfileOnlyFor(Settings_Profiles_Record_Model $profile, int $userId): bool
    {
        return array_map('intval', array_unique($profile->getUsersList())) === [$userId];
    }

    /**
     * Creates the role, profile and user that do not exist yet and selects the user. Existing objects with the
     * same names must match: the role reports to the base role and has only the portal profile, the user has the
     * role and the profile. The profile of an existing portal-api user is updated, any other existing profile must
     * already have the expected permissions.
     *
     * @return int Id of the portal user
     * @throws Exception When an existing object does not match
     */
    protected static function createOrSelectPortalUser(): int
    {
        $profile = Settings_Profiles_Record_Model::getInstanceByName(self::PROFILE_NAME);
        $role = Settings_Roles_Record_Model::getInstanceByName(self::ROLE_NAME);
        $userId = (int)getUserId_Ol(self::USER_NAME);
        $baseRole = Settings_Roles_Record_Model::getBaseRole();
        $permissions = self::getProfilePermissions();

        if (!$baseRole) {
            self::reportConflict(self::ROLE_NAME, vtranslate('LBL_REPORTS_TO', 'Settings:Roles'));
        }

        if ($profile && !($userId > 0 && self::isProfileOnlyFor($profile, $userId))) {
            self::validateProfile($profile, $permissions);
        }

        if ($role) {
            if ($role->getParent()?->getId() !== $baseRole->getId()) {
                self::reportConflict(self::ROLE_NAME, vtranslate('LBL_REPORTS_TO', 'Settings:Roles'));
            }

            if (!self::hasOnlyProfile($role->getProfileIdList(), $profile)) {
                self::reportConflict(self::ROLE_NAME, self::PROFILE_NAME);
            }
        }

        if ($userId > 0) {
            if (!isset(self::getCandidates()[$userId])) {
                throw new Exception(vtranslate('LBL_PORTAL_USER_NAME_TAKEN', 'Settings:CustomerPortal', self::USER_NAME));
            }

            if (!$role || fetchUserRole($userId) !== $role->getId()) {
                self::reportConflict(self::USER_NAME, self::ROLE_NAME);
            }

            if (!self::hasOnlyProfile(getUserProfile($userId), $profile)) {
                self::reportConflict(self::USER_NAME, self::PROFILE_NAME);
            }

            if (self::isProfileOnlyFor($profile, $userId)) {
                self::updatePortalProfile($userId);
            }
        } else {
            $profileId = $profile ? (int)$profile->getId() : self::createProfile($permissions);
            $roleId = $role ? $role->getId() : self::createRole($profileId, $baseRole);
            $userId = self::createUser($roleId, $profileId);
        }

        self::savePortalUser($userId);

        return $userId;
    }

    /**
     * Tells whether a list of profile ids is exactly the given profile.
     *
     * @param array                               $ids     Profile ids of a role or user
     * @param Settings_Profiles_Record_Model|null $profile Expected profile
     * @return bool True for exactly this profile
     */
    protected static function hasOnlyProfile(array $ids, ?Settings_Profiles_Record_Model $profile): bool
    {
        return $profile && array_map('intval', array_values($ids)) === [(int)$profile->getId()];
    }

    /**
     * Throws the translated message that an existing object does not match the expected setting.
     *
     * @param string $object  Name of the user, role or profile
     * @param string $setting Setting that does not match
     * @return never
     * @throws Exception Always
     */
    protected static function reportConflict(string $object, string $setting): never
    {
        throw new Exception(vtranslate('LBL_PORTAL_PERMISSION_CONFLICT', 'Settings:CustomerPortal', $object, $setting));
    }

    /**
     * Checks that an existing profile created by somebody else has exactly the expected permissions: no view all or
     * edit all, only the portal modules with the expected actions and field permissions, no utilities.
     *
     * @param Settings_Profiles_Record_Model $profile     Existing profile
     * @param array                          $permissions Expected permissions from getProfilePermissions()
     * @return void
     * @throws Exception When a permission differs
     */
    protected static function validateProfile(Settings_Profiles_Record_Model $profile, array $permissions): void
    {
        $globals = $profile->getGlobalPermissions();

        foreach ([1 => 'LBL_VIEW_ALL', 2 => 'LBL_EDIT_ALL'] as $id => $label) {
            if ((int)$globals[$id] !== Settings_Profiles_Module_Model::NOT_PERMITTED_VALUE) {
                self::reportConflict(self::PROFILE_NAME, vtranslate($label, 'Settings:Profiles'));
            }
        }

        $tabs = $profile->getProfileTabPermissions();
        $actions = $profile->getProfileActionPermissions();
        $utilities = $profile->getProfileUtilityPermissions();

        foreach ($tabs as $tabId => $permission) {
            if ((int)$permission === 0 && !isset($permissions[$tabId]) && vtlib_isModuleActive(getTabname($tabId))) {
                self::reportConflict(self::PROFILE_NAME, getTabname($tabId));
            }
        }

        foreach ($permissions as $tabId => $expected) {
            $module = getTabname($tabId);
            $enabled = $expected['is_permitted'] === 'on';

            if (!isset($tabs[$tabId]) || ((int)$tabs[$tabId] === 0) !== $enabled) {
                self::reportConflict(self::PROFILE_NAME, $module);
            }

            if (!$enabled) {
                continue;
            }

            $expectedActions = $expected['actions'];
            $expectedActions[0] = $expectedActions[1] || $expectedActions[7];

            foreach ($expectedActions as $id => $allowed) {
                if (!isset($actions[$tabId][$id]) || ((int)$actions[$tabId][$id] === 0) !== (bool)$allowed) {
                    self::reportConflict(self::PROFILE_NAME, $module . ' / ' . getActionname($id));
                }
            }

            foreach ($utilities[$tabId] ?? [] as $id => $permission) {
                if ((int)$permission === 0) {
                    self::reportConflict(self::PROFILE_NAME, $module . ' / ' . getActionname($id));
                }
            }

            $fields = $profile->getProfileTabFieldPermissions($tabId);

            foreach ($expected['fields'] as $id => $state) {
                $field = $fields[$id] ?? [];
                $actual = match (true) {
                    !isset($field['visible'], $field['readonly']) => null,
                    (int)$field['visible'] !== 0 => Settings_Profiles_Record_Model::PROFILE_FIELD_INACTIVE,
                    (int)$field['readonly'] !== 0 => Settings_Profiles_Record_Model::PROFILE_FIELD_READONLY,
                    default => Settings_Profiles_Record_Model::PROFILE_FIELD_READWRITE,
                };

                if ($actual !== $state) {
                    self::reportConflict(self::PROFILE_NAME, $module . ' / ' . (Vtiger_Field_Model::getInstance($id)?->getName() ?? $id));
                }
            }
        }
    }

    /**
     * Creates the portal profile without view all and edit all.
     *
     * @param array $permissions Module permissions from getProfilePermissions()
     * @return int Profile id
     */
    protected static function createProfile(array $permissions): int
    {
        $profileModel = new Settings_Profiles_Record_Model();
        $profileModel->set('profilename', self::PROFILE_NAME);
        $profileModel->set('description', vtranslate('LBL_PORTAL_PROFILE_DESCRIPTION', 'Settings:CustomerPortal'));
        $profileModel->set('viewall', 'off');
        $profileModel->set('editall', 'off');
        $profileModel->set('profile_permissions', $permissions);

        return (int)$profileModel->save();
    }

    /**
     * Tells whether the records of a portal module have inventory items.
     *
     * @param string $moduleName Portal module
     * @return bool
     */
    protected static function hasInventoryItems(string $moduleName): bool
    {
        return vtlib_isModuleActive('InventoryItem') && InventoryItem_Utils_Helper::isInventoryModule($moduleName);
    }

    /**
     * Returns the module permissions of the portal profile from the current portal settings.
     *
     * @return array tab id => ['is_permitted', 'actions' => [action id => 1|0], 'fields' => [field id => state]]
     */
    protected static function getProfilePermissions(): array
    {
        $viewModules = self::ALWAYS_VIEWED_MODULES;
        $createModules = self::ALWAYS_CREATED_MODULES;
        $editModules = self::ALWAYS_EDITED_MODULES;

        foreach (Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getModulesList() as $moduleModel) {
            if ((int)$moduleModel->get('visible') !== 1) {
                continue;
            }

            $viewModules[] = $moduleModel->getName();
            // A view module (Payments) reads the records of its source modules, read only.
            array_push($viewModules, ...(Settings_CustomerPortal_Module_Model::VIEW_MODULES[$moduleModel->getName()] ?? []));

            // The items of a document (PDF rows and VAT summary) are records of InventoryItem, read only.
            if (self::hasInventoryItems($moduleModel->getName())) {
                $viewModules[] = 'InventoryItem';
            }

            if ((int)$moduleModel->get('createrecord') === 1) {
                $createModules[] = $moduleModel->getName();
            }

            if ((int)$moduleModel->get('editrecord') === 1) {
                $editModules[] = $moduleModel->getName();
            }
        }

        $permissions = [];

        foreach (Vtiger_Module_Model::getAll([0], Settings_Profiles_Module_Model::getNonVisibleModulesList()) as $moduleModel) {
            if (!$moduleModel->isActive()) {
                continue;
            }

            $moduleName = $moduleModel->getName();
            $isPortalModule = in_array($moduleName, $viewModules, true);
            $canCreate = $isPortalModule && in_array($moduleName, $createModules, true);
            $canEdit = $isPortalModule && in_array($moduleName, $editModules, true);
            $permissions[$moduleModel->getId()] = [
                'is_permitted' => $isPortalModule ? 'on' : 'off',
                'actions' => [1 => (int)$canEdit, 2 => 0, 4 => (int)$isPortalModule, 7 => (int)$canCreate],
                'fields' => $isPortalModule ? self::getFieldPermissions($moduleModel) : self::getInactiveFieldPermissions($moduleModel),
            ];
        }

        return $permissions;
    }

    /**
     * Returns the default field permissions of a module: editable fields read-write, other visible fields
     * read-only. The portal settings decide which of them customers see and change.
     *
     * @param Vtiger_Module_Model $moduleModel Module
     * @return array field id => Settings_Profiles_Record_Model::PROFILE_FIELD_* state
     */
    protected static function getFieldPermissions(Vtiger_Module_Model $moduleModel): array
    {
        $fields = [];

        foreach ($moduleModel->getFields() as $fieldModel) {
            $fields[$fieldModel->getId()] = match (true) {
                (bool)$fieldModel->isEditEnabled() => Settings_Profiles_Record_Model::PROFILE_FIELD_READWRITE,
                (bool)$fieldModel->isViewEnabled() => Settings_Profiles_Record_Model::PROFILE_FIELD_READONLY,
                default => Settings_Profiles_Record_Model::PROFILE_FIELD_INACTIVE,
            };
        }

        return $fields;
    }

    /**
     * Returns inactive permissions for every field in a module outside the customer portal.
     *
     * @param Vtiger_Module_Model $moduleModel Module
     * @return array field id => Settings_Profiles_Record_Model::PROFILE_FIELD_INACTIVE
     */
    protected static function getInactiveFieldPermissions(Vtiger_Module_Model $moduleModel): array
    {
        $fields = [];

        foreach ($moduleModel->getFields() as $fieldModel) {
            $fields[$fieldModel->getId()] = Settings_Profiles_Record_Model::PROFILE_FIELD_INACTIVE;
        }

        return $fields;
    }

    /**
     * Creates the role of the portal user under the base role with the portal profile.
     *
     * @param int                         $profileId Portal profile id
     * @param Settings_Roles_Record_Model $baseRole  Base role (the role directly under Organisation)
     * @return string Role id
     * @throws Exception When the role cannot be created
     */
    protected static function createRole(int $profileId, Settings_Roles_Record_Model $baseRole): string
    {
        $roleModel = new Settings_Roles_Record_Model();
        $roleModel->set('rolename', self::ROLE_NAME);
        $roleModel->set('allowassignedrecordsto', 1);
        $roleModel->set('profileIds', [$profileId]);
        $roleModel->setParent($baseRole);
        $roleModel->save();
        $roleModel = Settings_Roles_Record_Model::getInstanceByName(self::ROLE_NAME);

        if (!$roleModel) {
            throw new Exception(vtranslate('LBL_PORTAL_USER_NOT_CREATED', 'Settings:CustomerPortal'));
        }

        return (string)$roleModel->getId();
    }

    /**
     * Creates the active non-administrator portal user with a random password nobody knows, and its privilege files.
     *
     * @param string $roleId    Role of the user
     * @param int    $profileId Portal profile id
     * @return int User id
     * @throws Exception When the user cannot be created
     */
    protected static function createUser(string $roleId, int $profileId): int
    {
        global $HELPDESK_SUPPORT_EMAIL_ID;

        $user = CRMEntity::getInstance('Users');
        $user->column_fields['user_name'] = self::USER_NAME;
        $user->column_fields['first_name'] = 'Customer Portal';
        $user->column_fields['last_name'] = 'API';
        $user->column_fields['is_admin'] = 'off';
        $user->column_fields['status'] = 'Active';
        // Nobody signs in as this user; the random password is never shown.
        $user->column_fields['user_password'] = bin2hex(random_bytes(24));
        $user->column_fields['email1'] = (string)($HELPDESK_SUPPORT_EMAIL_ID ?: 'portal-api@localhost');
        $user->column_fields['roleid'] = $roleId;
        $user->column_fields['profile_id'] = $profileId;
        $user->column_fields['currency_id'] = 1;
        $user->column_fields['language'] = (string)vglobal('default_language');
        $user->column_fields['time_zone'] = (string)DateTimeField::getDBTimeZone();
        $user->column_fields['date_format'] = 'dd.mm.yyyy';
        $user->column_fields['currency_decimal_separator'] = ',';
        $user->column_fields['currency_grouping_separator'] = ' ';
        $user->column_fields['currency_grouping_pattern'] = '123,456,789';
        $user->column_fields['currency_symbol_placement'] = '1.0$';
        $user->save('Users');
        $userId = (int)$user->id;

        if ($userId < 1) {
            throw new Exception(vtranslate('LBL_PORTAL_USER_NOT_CREATED', 'Settings:CustomerPortal'));
        }

        createUserPrivilegesfile($userId);
        createUserSharingPrivilegesfile($userId);

        return $userId;
    }
}
