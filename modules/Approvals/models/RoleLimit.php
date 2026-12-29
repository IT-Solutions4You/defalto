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
 * Discount limits of the roles (df_approval_role_limits).
 *
 * Own limit: the discount a user of the role gives without an approval – none (the automatic discount only), matrix
 * (the maximum of the discount) or matrix_plus (the maximum + X percentage points). Approve limit: the discount a user of the role
 * approves for others – no, matrix_plus (the maximum + Y percentage points) or unlimited.
 *
 * A role without a row inherits the row of its nearest parent role (vtiger_role.parentrole); without any row up to the
 * root the default applies: own limit matrix, approves nothing. The maximum of an item comes from
 * InventoryItem_Discount_Model::getItemLimit() (base = the max, auto = the automatic discount).
 */
class Approvals_RoleLimit_Model extends Core_DatabaseData_Model
{
    public const OWN_NONE = 'none';
    public const OWN_MATRIX = 'matrix';
    public const OWN_MATRIX_PLUS = 'matrix_plus';

    public const APPROVE_NO = 'no';
    public const APPROVE_MATRIX_PLUS = 'matrix_plus';
    public const APPROVE_UNLIMITED = 'unlimited';

    public const OWN_MODES = [self::OWN_NONE, self::OWN_MATRIX, self::OWN_MATRIX_PLUS];
    public const APPROVE_MODES = [self::APPROVE_NO, self::APPROVE_MATRIX_PLUS, self::APPROVE_UNLIMITED];

    /** Settings of a role without a row up to the root */
    public const DEFAULT_LIMITS = [
        'own_mode' => self::OWN_MATRIX,
        'own_plus' => 0.0,
        'approve_mode' => self::APPROVE_NO,
        'approve_plus' => 0.0,
    ];

    protected string $table = 'df_approval_role_limits';
    protected string $tableId = 'roleid';

    /** Rows of the table [roleid => typed row], loaded once per request */
    protected static ?array $limits = null;

    /** Roles [roleid => ['name' => string, 'parents' => array of role ids from the root, 'depth' => int]] */
    protected static ?array $roles = null;

    /** Roles of the users [userid => roleid] */
    protected static array $userRoles = [];

    /**
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * @return self
     */
    public function getRoleLimitTable(): self
    {
        return $this->getTable($this->table, null);
    }

    /**
     * Forgets the loaded rows and roles (after a save, in tests).
     *
     * @return void
     */
    public static function resetCache(): void
    {
        self::$limits = null;
        self::$roles = null;
        self::$userRoles = [];
    }

    /**
     * @return array roleid => typed row (own_mode, own_plus, approve_mode, approve_plus)
     */
    public function fetchLimits(): array
    {
        if (null !== self::$limits) {
            return self::$limits;
        }

        $db = $this->getDB();
        $result = $db->pquery('SELECT * FROM ' . $this->table);
        self::$limits = [];

        // A missing table (code deployed before the migration) means no rows: the defaults apply
        if (!$result) {
            return self::$limits;
        }

        while ($row = $db->fetchByAssoc($result)) {
            self::$limits[(string)$row['roleid']] = self::getTypedRow($row);
        }

        return self::$limits;
    }

    /**
     * @param array $row database row
     *
     * @return array
     */
    protected static function getTypedRow(array $row): array
    {
        return [
            'own_mode' => in_array($row['own_mode'], self::OWN_MODES, true) ? $row['own_mode'] : self::OWN_MATRIX,
            'own_plus' => (float)$row['own_plus'],
            'approve_mode' => in_array($row['approve_mode'], self::APPROVE_MODES, true) ? $row['approve_mode'] : self::APPROVE_NO,
            'approve_plus' => (float)$row['approve_plus'],
        ];
    }

    /**
     * @return array roleid => ['name' => string, 'parents' => role ids from the root to the role, 'depth' => int],
     *               ordered as the role tree
     */
    public function fetchRoles(): array
    {
        if (null !== self::$roles) {
            return self::$roles;
        }

        $db = $this->getDB();
        $result = $db->pquery('SELECT roleid, rolename, parentrole, depth FROM vtiger_role ORDER BY parentrole');
        self::$roles = [];

        while ($row = $db->fetchByAssoc($result)) {
            self::$roles[(string)$row['roleid']] = [
                'name' => decode_html((string)$row['rolename']),
                'parents' => explode('::', (string)$row['parentrole']),
                'depth' => (int)$row['depth'],
            ];
        }

        return self::$roles;
    }

    /**
     * @param string $roleId
     *
     * @return string
     */
    public function getRoleName(string $roleId): string
    {
        return (string)($this->fetchRoles()[$roleId]['name'] ?? $roleId);
    }

    /**
     * @param string $roleId
     *
     * @return array parent roles of a role, the nearest first (without the role itself)
     */
    public function getParentRoleIds(string $roleId): array
    {
        $parents = (array)($this->fetchRoles()[$roleId]['parents'] ?? []);

        return array_values(array_reverse(array_diff($parents, [$roleId])));
    }

    /**
     * Returns the effective settings of a role: its own row, the row of the nearest parent role or the defaults.
     *
     * @param string $roleId
     *
     * @return array own_mode, own_plus, approve_mode, approve_plus and source (role id of the row, '' for the defaults)
     */
    public function getRoleSettings(string $roleId): array
    {
        $limits = $this->fetchLimits();

        foreach (array_merge([$roleId], $this->getParentRoleIds($roleId)) as $id) {
            if (isset($limits[$id])) {
                return array_merge($limits[$id], ['source' => $id]);
            }
        }

        return array_merge(self::DEFAULT_LIMITS, ['source' => '']);
    }

    /**
     * Own limit of an item for a user of the role.
     *
     * @param string $roleId
     * @param array  $limit InventoryItem_Discount_Model::getItemLimit() of the item (base, auto)
     *
     * @return float
     */
    public function getOwnLimit(string $roleId, array $limit): float
    {
        $settings = $this->getRoleSettings($roleId);

        if (self::OWN_NONE === $settings['own_mode']) {
            return round((float)$limit['auto'], 2);
        }

        if (self::OWN_MATRIX_PLUS === $settings['own_mode']) {
            return round(min(100.0, (float)$limit['base'] + $settings['own_plus']), 2);
        }

        return round((float)$limit['base'], 2);
    }

    /**
     * Discount of an item that a user of the role approves.
     *
     * @param string $roleId
     * @param float  $base the maximum of the item (base of InventoryItem_Discount_Model::getItemLimit())
     *
     * @return float|null null: approves nothing; INF: unlimited
     */
    public function getApproveLimit(string $roleId, float $base): ?float
    {
        $settings = $this->getRoleSettings($roleId);

        if (self::APPROVE_UNLIMITED === $settings['approve_mode']) {
            return INF;
        }

        if (self::APPROVE_MATRIX_PLUS === $settings['approve_mode']) {
            return round(min(100.0, $base + $settings['approve_plus']), 2);
        }

        return null;
    }

    /**
     * @param string $roleId
     * @param array  $row result row of Approvals_ItemDiscountCheck_Model (discount, matrix_limit)
     *
     * @return bool a user of the role may approve the discount of the item
     */
    public function canApprove(string $roleId, array $row): bool
    {
        $limit = $this->getApproveLimit($roleId, (float)($row['matrix_limit'] ?? $row['limit'] ?? 0));

        return null !== $limit && (float)$row['discount'] <= $limit;
    }

    /**
     * @param int $userId
     *
     * @return string role of the user, '' when the user has none
     */
    public function getUserRoleId(int $userId): string
    {
        if (!isset(self::$userRoles[$userId])) {
            $db = $this->getDB();
            $result = $db->pquery('SELECT roleid FROM vtiger_user2role WHERE userid=?', [$userId]);
            self::$userRoles[$userId] = (string)$db->query_result($result, 0, 'roleid');
        }

        return self::$userRoles[$userId];
    }

    /**
     * @param string $roleId
     *
     * @return array ids of the active users of the role, ascending
     */
    public function fetchActiveRoleUsers(string $roleId): array
    {
        $db = $this->getDB();
        $result = $db->pquery(
            "SELECT u.id FROM vtiger_users u
             INNER JOIN vtiger_user2role ur ON ur.userid = u.id
             WHERE ur.roleid = ? AND u.status = 'Active' AND u.deleted = 0
             ORDER BY u.id",
            [$roleId]
        );
        $userIds = [];

        while ($row = $db->fetchByAssoc($result)) {
            $userIds[] = (int)$row['id'];
        }

        return $userIds;
    }

    /**
     * Finds the approver of items over the own limit of the requester: the nearest parent role of the requester's role
     * whose approve limit covers every item and which has an active user. The requester's own role is never used.
     *
     * @param int   $requesterId
     * @param array $rows over-limit rows of Approvals_ItemDiscountCheck_Model (discount, matrix_limit)
     *
     * @return array|null ['roleid' => string, 'users' => array of user ids] or null when no role covers the items
     */
    public function getApproverRole(int $requesterId, array $rows): ?array
    {
        $roleId = $this->getUserRoleId($requesterId);

        if ('' === $roleId || empty($rows)) {
            return null;
        }

        foreach ($this->getParentRoleIds($roleId) as $parentRoleId) {
            if (!$this->canApproveRows($parentRoleId, $rows)) {
                continue;
            }

            $userIds = array_values(array_diff($this->fetchActiveRoleUsers($parentRoleId), [$requesterId]));

            if (!empty($userIds)) {
                return ['roleid' => $parentRoleId, 'users' => $userIds];
            }
        }

        return null;
    }

    /**
     * @param string $roleId
     * @param array  $rows
     *
     * @return bool the role approves every row
     */
    protected function canApproveRows(string $roleId, array $rows): bool
    {
        foreach ($rows as $row) {
            if (!isset($row['matrix_limit']) || !$this->canApprove($roleId, $row)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the owner of a request approved by a role: its only user, or the group "Approvers – <role>" with all
     * the users (created, or its members synchronised).
     *
     * @param string $roleId
     * @param array  $userIds active users of the role (getApproverRole())
     *
     * @return int user or group id
     * @throws Exception
     */
    public function getApproverOwnerId(string $roleId, array $userIds): int
    {
        if (1 === count($userIds)) {
            return (int)$userIds[0];
        }

        return $this->saveApproverGroup($roleId, $userIds);
    }

    /**
     * Creates or updates the group of the approvers of a role. The group is found by its name
     * ("Approvers – <role name>"), so later requests reuse it.
     *
     * @param string $roleId
     * @param array  $userIds
     *
     * @return int group id
     * @throws Exception
     */
    protected function saveApproverGroup(string $roleId, array $userIds): int
    {
        $groupName = $this->getApproverGroupName($roleId);
        $group = Settings_Groups_Record_Model::getInstanceByName($groupName);
        $members = array_map(static fn(int $userId) => Settings_Groups_Member_Model::MEMBER_TYPE_USERS . ':' . $userId, $userIds);
        sort($members);

        if (!$group) {
            $group = new Settings_Groups_Record_Model();
            $group->set('groupname', $groupName);
            $group->set('description', vtranslate('LBL_APPROVER_GROUP_DESCRIPTION', 'Approvals'));
        }

        $currentMembers = $group->getId() ? array_keys((array)($group->getMembers()[Settings_Groups_Member_Model::MEMBER_TYPE_USERS] ?? [])) : [];
        sort($currentMembers);

        if (!$group->getId() || $currentMembers !== $members) {
            $group->set('group_members', $members);
            $group->save();
        }

        return (int)$group->getId();
    }

    /**
     * @param string $roleId
     *
     * @return string
     */
    public function getApproverGroupName(string $roleId): string
    {
        return vtranslate('Approvers', 'Approvals') . ' – ' . $this->getRoleName($roleId);
    }

    /**
     * Returns the role tree for the settings: every role with its own row (or null) and its effective settings.
     *
     * @return array list of ['roleid', 'name', 'depth', 'own' => array|null, 'settings' => getRoleSettings(),
     *               'source_name' => name of the role the settings come from ('' for the defaults)]
     */
    public function getRoleTree(): array
    {
        $limits = $this->fetchLimits();
        $tree = [];

        foreach ($this->fetchRoles() as $roleId => $role) {
            $settings = $this->getRoleSettings((string)$roleId);
            $tree[] = [
                'roleid' => (string)$roleId,
                'name' => $role['name'],
                'depth' => $role['depth'],
                'own' => $limits[$roleId] ?? null,
                'settings' => $settings,
                'source_name' => '' !== $settings['source'] ? $this->getRoleName($settings['source']) : '',
            ];
        }

        return $tree;
    }

    /**
     * Replaces the rows of all roles. A role missing in $limits inherits from its parent role.
     *
     * @param array $limits roleid => [own_mode, own_plus, approve_mode, approve_plus]
     *
     * @return void
     * @throws Exception for an unknown role, mode or a value out of 0–100
     */
    public function saveLimits(array $limits): void
    {
        $roles = $this->fetchRoles();
        $rows = [];

        foreach ($limits as $roleId => $values) {
            if (!isset($roles[$roleId]) || !is_array($values)) {
                throw new Exception('Unknown role: ' . $roleId);
            }

            $rows[(string)$roleId] = $this->getValidRow($values);
        }

        $db = $this->getDB();
        $db->pquery('DELETE FROM ' . $this->table);
        $table = $this->getRoleLimitTable();

        foreach ($rows as $roleId => $row) {
            $table->insertData(array_merge(['roleid' => $roleId], $row));
        }

        self::resetCache();
    }

    /**
     * @param array $values
     *
     * @return array database row without roleid
     * @throws Exception
     */
    protected function getValidRow(array $values): array
    {
        $ownMode = (string)($values['own_mode'] ?? '');
        $approveMode = (string)($values['approve_mode'] ?? '');

        if (!in_array($ownMode, self::OWN_MODES, true) || !in_array($approveMode, self::APPROVE_MODES, true)) {
            throw new Exception('Invalid limit mode');
        }

        $ownPlus = self::OWN_MATRIX_PLUS === $ownMode ? $this->getValidPlus($values['own_plus'] ?? 0) : 0.0;
        $approvePlus = self::APPROVE_MATRIX_PLUS === $approveMode ? $this->getValidPlus($values['approve_plus'] ?? 0) : 0.0;

        return [
            'own_mode' => $ownMode,
            'own_plus' => $ownPlus,
            'approve_mode' => $approveMode,
            'approve_plus' => $approvePlus,
        ];
    }

    /**
     * @param mixed $value percentage points
     *
     * @return float
     * @throws Exception
     */
    protected function getValidPlus(mixed $value): float
    {
        $value = str_replace(',', '.', trim((string)$value));

        if (!is_numeric($value) || (float)$value < 0 || (float)$value > 100) {
            throw new Exception('Invalid percentage points: ' . $value);
        }

        return round((float)$value, 2);
    }
}
