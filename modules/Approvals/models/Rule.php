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
 * Approval rule of one module (df_approval_rules): which status values need an approval, who approves,
 * which check decides whether an approval is needed and which actions are restricted in each phase.
 *
 * Code API: Approvals_Rule_Model::getActiveInstance('Quotes')?->evaluate($recordModel) runs the check of the rule
 * without creating a request.
 */
class Approvals_Rule_Model extends Core_DatabaseData_Model
{
    public const CHECK_ALWAYS = 'Always';
    public const CHECK_ITEM_DISCOUNT = 'ItemDiscount';

    public const PHASE_PREPARE = 'prepare';
    public const PHASE_PENDING = 'pending';
    public const PHASE_APPROVED = 'approved';
    public const PHASES = [self::PHASE_PREPARE, self::PHASE_PENDING, self::PHASE_APPROVED];

    /** Actions that can be restricted per phase */
    public const ACTIONS = [
        Core_RecordActionPermission_Model::ACTION_EDIT,
        Core_RecordActionPermission_Model::ACTION_DELETE,
        Core_RecordActionPermission_Model::ACTION_DUPLICATE,
        Core_RecordActionPermission_Model::ACTION_CONVERT,
        Core_RecordActionPermission_Model::ACTION_PDF_EXPORT,
        Core_RecordActionPermission_Model::ACTION_EMAIL_SEND,
    ];

    /** Default status field of the supported modules */
    public const STATUS_FIELDS = [
        'Quotes' => 'quotestage',
        'SalesOrder' => 'sostatus',
        'Invoice' => 'invoicestatus',
        'PurchaseOrder' => 'postatus',
    ];

    protected string $table = 'df_approval_rules';
    protected string $tableId = 'id';

    /** Loaded rules [module => self] */
    protected static array $rules = [];

    /**
     * Returns the rule of a module; a module without a saved rule gets an inactive rule with the default settings.
     *
     * @param string $moduleName
     *
     * @return self
     * @throws Exception
     */
    public static function getInstance(string $moduleName): self
    {
        if (!isset(self::$rules[$moduleName])) {
            $rule = (new self())->retrieveDB();
            $rule->set('module', $moduleName);
            $row = $rule->getRuleTable()->selectData(['id', 'active', 'config'], ['module' => $moduleName]);

            $rule->set('id', (int)($row['id'] ?? 0));
            $rule->set('active', (int)($row['active'] ?? 0));
            $rule->setConfig(json_decode((string)($row['config'] ?? ''), true) ?: []);

            self::$rules[$moduleName] = $rule;
        }

        return self::$rules[$moduleName];
    }

    /**
     * Returns the rule of a module when approvals are switched on for it.
     *
     * @param string $moduleName
     *
     * @return self|null
     * @throws Exception
     */
    public static function getActiveInstance(string $moduleName): ?self
    {
        if (!in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true) || !vtlib_isModuleActive('Approvals')) {
            return null;
        }

        $rule = self::getInstance($moduleName);

        return $rule->isActive() ? $rule : null;
    }

    /**
     * Returns the rules of all supported modules.
     *
     * @return self[] [module => rule]
     * @throws Exception
     */
    public static function getAll(): array
    {
        $rules = [];

        foreach (Approvals_Install_Model::SUPPORTED_MODULES as $moduleName) {
            if (vtlib_isModuleActive($moduleName)) {
                $rules[$moduleName] = self::getInstance($moduleName);
            }
        }

        return $rules;
    }

    /**
     * Returns the default settings of a module rule.
     *
     * @param string $moduleName
     *
     * @return array
     */
    public static function getDefaultConfig(string $moduleName): array
    {
        return [
            'status_field' => self::STATUS_FIELDS[$moduleName] ?? '',
            'trigger_values' => [],
            'required_values' => [],
            'pending_value' => '',
            'approved_value' => '',
            'rejected_value' => '',
            'initial_value' => '',
            'convert_values' => [],
            'transitions' => [],
            'approvers' => [],
            'notify' => 1,
            'valid_from' => date('Y-m-d'),
            'check' => self::CHECK_ALWAYS,
            'check_config' => [],
            'restrictions' => [
                self::PHASE_PREPARE => [
                    Core_RecordActionPermission_Model::ACTION_CONVERT,
                    Core_RecordActionPermission_Model::ACTION_PDF_EXPORT,
                    Core_RecordActionPermission_Model::ACTION_EMAIL_SEND,
                ],
                self::PHASE_PENDING => [
                    Core_RecordActionPermission_Model::ACTION_EDIT,
                    Core_RecordActionPermission_Model::ACTION_DELETE,
                    Core_RecordActionPermission_Model::ACTION_CONVERT,
                    Core_RecordActionPermission_Model::ACTION_PDF_EXPORT,
                    Core_RecordActionPermission_Model::ACTION_EMAIL_SEND,
                ],
                self::PHASE_APPROVED => [],
            ],
        ];
    }

    /**
     * Returns the table object of the rules.
     *
     * @return Core_DatabaseData_Model
     */
    protected function getRuleTable(): Core_DatabaseData_Model
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * @return string
     */
    public function getModuleName(): string
    {
        return (string)$this->get('module');
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return 1 === (int)$this->get('active');
    }

    /**
     * @param bool $active
     *
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->set('active', $active ? 1 : 0);

        return $this;
    }

    /**
     * Returns the settings merged with the defaults.
     *
     * @return array
     */
    public function getConfig(): array
    {
        return (array)$this->get('config');
    }

    /**
     * @param string $key
     *
     * @return mixed
     */
    public function getConfigValue(string $key): mixed
    {
        return $this->getConfig()[$key] ?? null;
    }

    /**
     * Sets the settings; the status values are normalized so that the pending, approved and trigger values
     * always need an approval and the rejected value never does.
     *
     * @param array $config
     *
     * @return self
     */
    public function setConfig(array $config): self
    {
        $config = array_merge(self::getDefaultConfig($this->getModuleName()), $config);
        $config['restrictions'] = array_merge(self::getDefaultConfig($this->getModuleName())['restrictions'], (array)$config['restrictions']);

        foreach (['trigger_values', 'required_values', 'convert_values', 'approvers'] as $key) {
            $config[$key] = array_values(array_unique(array_filter(array_map('strval', (array)$config[$key]), 'strlen')));
        }

        foreach (['pending_value', 'approved_value', 'rejected_value', 'initial_value', 'status_field', 'check', 'valid_from'] as $key) {
            $config[$key] = trim((string)$config[$key]);
        }

        $required = array_merge($config['required_values'], $config['trigger_values'], [$config['pending_value'], $config['approved_value']]);
        $required = array_values(array_unique(array_filter($required, 'strlen')));
        $config['required_values'] = array_values(array_diff($required, [$config['rejected_value']]));
        $config['trigger_values'] = array_values(array_diff($config['trigger_values'], [$config['rejected_value']]));

        foreach (self::PHASES as $phase) {
            $config['restrictions'][$phase] = array_values(array_intersect(self::ACTIONS, (array)$config['restrictions'][$phase]));
        }

        $config['transitions'] = self::normalizeTransitions((array)$config['transitions']);
        $config['notify'] = (int)!empty($config['notify']);
        $config['check_config'] = (array)$config['check_config'];

        $this->set('config', $config);

        return $this;
    }

    /**
     * Stores the rule. Switching a rule off removes the restrictions it wrote.
     *
     * @return void
     * @throws Exception
     */
    public function saveRule(): void
    {
        $data = [
            'active' => $this->isActive() ? 1 : 0,
            'config' => json_encode($this->getConfig(), JSON_UNESCAPED_UNICODE),
            'modified_by' => (int)Users_Record_Model::getCurrentUserModel()->getId(),
            'modified_time' => date('Y-m-d H:i:s'),
        ];
        $table = $this->getRuleTable();

        if ($this->getId()) {
            $table->updateData($data, ['id' => $this->getId()]);
        } else {
            $this->set('id', (int)$table->insertData(array_merge($data, ['module' => $this->getModuleName()])));
        }

        if (!$this->isActive()) {
            Core_RecordActionPermission_Model::getInstance()->deleteModuleSourceRules($this->getModuleName(), 'Approvals');
        }

        self::$rules[$this->getModuleName()] = $this;

        // An existing group also follows a change to one approver, so the owners of older requests stay up to date
        if (count($this->getApproverIds()) > 1 || ($this->getApproverIds() && $this->getConfigValue('approver_group_id'))) {
            $this->saveApproverGroup();
        }
    }

    /**
     * Returns the owner of new requests: the approver, or the group of the approvers when there are more of them,
     * so only the approvers see the requests of the private module.
     *
     * @return int user or group id
     * @throws Exception
     */
    public function getOwnerId(): int
    {
        $approverIds = $this->getApproverIds();

        if (1 === count($approverIds)) {
            return $approverIds[0];
        }

        if (count($approverIds) > 1) {
            return $this->saveApproverGroup();
        }

        return (int)Users_Record_Model::getCurrentUserModel()->getId();
    }

    /**
     * Creates or updates the group of the approvers of this rule ("Approvers – <module>") and stores its id in the rule.
     *
     * @return int group id
     * @throws Exception
     */
    protected function saveApproverGroup(): int
    {
        $groupId = (int)$this->getConfigValue('approver_group_id');
        $group = $groupId ? Settings_Groups_Record_Model::getInstance($groupId) : null;
        $members = array_map(static fn(int $userId) => Settings_Groups_Member_Model::MEMBER_TYPE_USERS . ':' . $userId, $this->getApproverIds());

        if (!$group) {
            $groupName = vtranslate('Approvers', 'Approvals') . ' – ' . vtranslate($this->getModuleName(), $this->getModuleName());
            $group = Settings_Groups_Record_Model::getInstanceByName($groupName) ?: new Settings_Groups_Record_Model();
            $group->set('groupname', $groupName);
            $group->set('description', vtranslate('LBL_APPROVER_GROUP_DESCRIPTION', 'Approvals'));
        }

        $currentMembers = $group->getId() ? array_keys((array)($group->getMembers()[Settings_Groups_Member_Model::MEMBER_TYPE_USERS] ?? [])) : [];
        sort($currentMembers);
        $newMembers = $members;
        sort($newMembers);

        if (!$group->getId() || $currentMembers !== $newMembers) {
            $group->set('group_members', $members);
            $group->save();
        }

        if ((int)$group->getId() !== $groupId) {
            $config = $this->getConfig();
            $config['approver_group_id'] = (int)$group->getId();
            $this->set('config', $config);
            $this->getRuleTable()->updateData(['config' => json_encode($config, JSON_UNESCAPED_UNICODE)], ['id' => $this->getId()]);
        }

        return (int)$group->getId();
    }

    /**
     * Processes again the records that have restrictions of this rule, so changed settings (restricted actions,
     * valid from, status values) apply to them at once. Records without restrictions follow on their next save.
     *
     * @return void
     * @throws Exception
     */
    public function reprocessRecords(): void
    {
        if (!$this->isActive()) {
            return;
        }

        $process = Approvals_Process_Model::getInstance();
        $recordIds = Core_RecordActionPermission_Model::getInstance()->getSourceRecordIds($this->getModuleName(), Approvals_Process_Model::SOURCE);

        foreach ($recordIds as $recordId) {
            $process->processRecord($recordId);
        }
    }

    /**
     * @return string
     */
    public function getStatusField(): string
    {
        return (string)$this->getConfigValue('status_field');
    }

    /**
     * Returns the status of a record, decoded.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string
     */
    public function getRecordStatus(Vtiger_Record_Model $recordModel): string
    {
        $statusField = $this->getStatusField();

        return $statusField ? trim(decode_html((string)$recordModel->get($statusField))) : '';
    }

    /**
     * A record in one of these status values needs a valid approval.
     *
     * @param string $status
     *
     * @return bool
     */
    public function isRequiredValue(string $status): bool
    {
        return '' !== $status && in_array($status, (array)$this->getConfigValue('required_values'), true);
    }

    /**
     * A record approved automatically in one of these status values moves to the approved value.
     *
     * @param string $status
     *
     * @return bool
     */
    public function isTriggerValue(string $status): bool
    {
        return '' !== $status && in_array($status, (array)$this->getConfigValue('trigger_values'), true);
    }

    /**
     * Status of new records and copies (empty: any status); a new record never starts in another status.
     *
     * @return string
     */
    public function getInitialValue(): string
    {
        return (string)$this->getConfigValue('initial_value');
    }

    /**
     * Status values the approval process sets itself (waiting and approved); users cannot choose them.
     *
     * @return array
     */
    public function getSystemValues(): array
    {
        return array_values(array_unique(array_filter([
            (string)$this->getConfigValue('pending_value'),
            (string)$this->getConfigValue('approved_value'),
        ], 'strlen')));
    }

    /**
     * Status values in which an approved record may be converted to another document (empty: after the approval).
     *
     * @return array
     */
    public function getConvertValues(): array
    {
        return (array)$this->getConfigValue('convert_values');
    }

    /**
     * New records follow the rule from the date the rule applies (records created today, in the user's time zone).
     *
     * @return bool
     */
    public function appliesToNewRecords(): bool
    {
        $validFrom = $this->getValidFrom();

        return !$validFrom || DateTimeField::convertToUserTimeZone(date('Y-m-d H:i:s'))->format('Y-m-d') >= $validFrom;
    }

    /**
     * Status values a user may choose in a status: [status => [next status, ...]]. A status without an entry has no
     * limit; an empty list allows only to keep the status (e.g. waiting for the approval).
     *
     * @return array
     */
    public function getTransitions(): array
    {
        return (array)$this->getConfigValue('transitions');
    }

    /**
     * Status values a user may choose in the given status, including the status itself.
     *
     * @param string $status
     *
     * @return array|null null when the status has no limit
     */
    public function getAllowedValues(string $status): ?array
    {
        $transitions = $this->getTransitions();

        if ('' === $status || !isset($transitions[$status])) {
            return null;
        }

        return array_values(array_unique(array_merge([$status], (array)$transitions[$status])));
    }

    /**
     * @param array $transitions [status => [next status, ...]]
     *
     * @return array
     */
    public static function normalizeTransitions(array $transitions): array
    {
        $normalized = [];

        foreach ($transitions as $status => $values) {
            $status = trim((string)$status);

            if ('' === $status) {
                continue;
            }

            $values = array_map(static fn($value) => trim((string)$value), (array)$values);
            $normalized[$status] = array_values(array_unique(array_filter($values, 'strlen')));
        }

        return $normalized;
    }

    /**
     * Status a record returns to when it cannot be checked (no items): the initial status, otherwise the rejected status.
     *
     * @return string
     */
    public function getReturnValue(): string
    {
        return $this->getInitialValue() ?: (string)$this->getConfigValue('rejected_value');
    }

    /**
     * @return int[]
     */
    public function getApproverIds(): array
    {
        return array_values(array_filter(array_map('intval', (array)$this->getConfigValue('approvers'))));
    }

    /**
     * Only the selected users approve; administrators have no exception.
     *
     * @param int $userId
     *
     * @return bool
     */
    public function isApprover(int $userId): bool
    {
        return in_array($userId, $this->getApproverIds(), true);
    }

    /**
     * Returns the names of the approvers.
     *
     * @return string
     */
    public function getApproverNames(): string
    {
        $names = [];

        foreach ($this->getApproverIds() as $userId) {
            $names[] = trim(decode_html(getUserFullName($userId)));
        }

        return implode(', ', array_filter($names));
    }

    /**
     * Returns the actions denied to everyone in a phase.
     *
     * @param string $phase PHASE_* constant
     *
     * @return array
     */
    public function getRestrictedActions(string $phase): array
    {
        return (array)($this->getConfigValue('restrictions')[$phase] ?? []);
    }

    /**
     * Records created before this date are not checked, so existing documents keep working.
     *
     * @return string Y-m-d or empty
     */
    public function getValidFrom(): string
    {
        return (string)$this->getConfigValue('valid_from');
    }

    /**
     * @param Vtiger_Record_Model $recordModel
     *
     * @return bool
     */
    public function isRecordCovered(Vtiger_Record_Model $recordModel): bool
    {
        $validFrom = $this->getValidFrom();
        $createdTime = (string)$recordModel->get('createdtime');

        if (!$validFrom || !$createdTime) {
            return true;
        }

        // The date is entered in the user's time zone, the created time is stored in the database time zone
        $createdDate = DateTimeField::convertToUserTimeZone($createdTime)->format('Y-m-d');

        return $createdDate >= $validFrom;
    }

    /**
     * Returns the check that decides whether a record needs an approval.
     *
     * @return Approvals_Check_Model
     */
    public function getCheck(): Approvals_Check_Model
    {
        return Approvals_Check_Model::getInstance((string)$this->getConfigValue('check'), (array)$this->getConfigValue('check_config'));
    }

    /**
     * Runs the check of the rule for a record without creating a request.
     *
     * @param Vtiger_Record_Model $recordModel
     * @param int                 $requesterId user who asks for the approval; 0 = current user
     *
     * @return array ['required' => bool, 'reason' => string, 'rows' => array]
     * @throws Exception
     */
    public function evaluate(Vtiger_Record_Model $recordModel, int $requesterId = 0): array
    {
        return $this->getCheck()->evaluate($recordModel, $requesterId);
    }
}
