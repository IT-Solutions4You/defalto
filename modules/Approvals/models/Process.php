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
 * Approval process of records with an active rule.
 *
 * Phases: prepare (no valid approval), pending (request waits for a decision), approved (valid approval).
 * A record in a status that needs an approval without a valid approval is checked: within the rule it is approved
 * automatically, otherwise a request is created and the approvers are notified. An approval is valid while the content
 * fingerprint (currency, partner, items with prices and discounts) is unchanged; a change invalidates it and the record
 * is checked again. The actions restricted in each phase are written as record action rules (source Approvals).
 *
 * Records are processed once at the end of the request, after all items are saved (see Approvals_Process_Handler).
 *
 * Code API: getInstance()->isApproved($recordId), getPhase($recordId), processRecord($recordId).
 */
class Approvals_Process_Model
{
    public const SOURCE = 'Approvals';

    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_AUTO_APPROVED = 'Auto Approved';
    public const STATUS_REJECTED = 'Rejected';
    public const STATUS_CANCELLED = 'Cancelled';
    public const STATUS_INVALID = 'Invalid';

    /** Request status values of a valid approval */
    public const APPROVED_STATUSES = [self::STATUS_APPROVED, self::STATUS_AUTO_APPROVED];

    /** Session key of the notes requesters wrote before saving a document [record id => [note, time]] */
    public const SESSION_NOTES = 'approvals_request_notes';

    /** A note is used only by a save within this many seconds after it was written */
    public const NOTE_LIFETIME = 600;

    /** Fields of an earlier document whose approval a converted record inherits */
    public const SOURCE_DOCUMENT_FIELDS = ['quote_id', 'salesorder_id'];

    /** Fields of the partner whose change invalidates an approval */
    public const PARTNER_FIELDS = ['account_id', 'vendor_id'];

    protected static ?self $instance = null;

    /** Records waiting for processing at the end of the request [crmid => true] */
    protected static array $queue = [];

    protected static bool $isShutdownRegistered = false;

    protected static bool $isProcessing = false;

    /**
     * @return self
     */
    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Queues a record for processing at the end of the request, so a document is checked once after all its items are saved.
     *
     * @param int $recordId
     *
     * @return void
     */
    public static function queue(int $recordId): void
    {
        if (!$recordId || self::$isProcessing) {
            return;
        }

        self::$queue[$recordId] = true;

        if (!self::$isShutdownRegistered) {
            self::$isShutdownRegistered = true;
            register_shutdown_function([self::class, 'processQueue']);
        }
    }

    /**
     * Processes the queued records; errors are logged and never break the request that saved the record.
     * Shutdown functions may run in another working directory, so it is set to the CRM root for relative includes.
     *
     * @return void
     */
    public static function processQueue(): void
    {
        global $root_directory;

        $recordIds = array_keys(self::$queue);
        self::$queue = [];

        if (!empty($root_directory) && is_dir($root_directory)) {
            chdir($root_directory);
        }

        foreach ($recordIds as $recordId) {
            try {
                self::getInstance()->processRecord((int)$recordId);
            } catch (Throwable $exception) {
                // The response is already sent: the error goes to the PHP error log, the record is checked again on its next save
                error_log('Approvals: record ' . $recordId . ': ' . $exception->getMessage());
                Core_Logger_Helper::getLogger('Approvals')->error('Record ' . $recordId . ': ' . $exception->getMessage());
            }
        }
    }

    /**
     * @return bool true while the process saves records itself (their events are ignored)
     */
    public static function isProcessing(): bool
    {
        return self::$isProcessing;
    }

    /**
     * Checks a record and updates its request, status and restricted actions.
     *
     * @param int $recordId
     *
     * @return void
     * @throws Exception
     */
    public function processRecord(int $recordId): void
    {
        $moduleName = $recordId && isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';
        $rule = $moduleName ? Approvals_Rule_Model::getActiveInstance($moduleName) : null;

        if (!$rule) {
            if ($recordId) {
                Core_RecordActionPermission_Model::getInstance()->deleteBySource($recordId, self::SOURCE);
            }

            return;
        }

        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);

        if (!$rule->isRecordCovered($recordModel)) {
            Core_RecordActionPermission_Model::getInstance()->deleteBySource($recordId, self::SOURCE);

            return;
        }

        $wasProcessing = self::$isProcessing;
        self::$isProcessing = true;

        try {
            $request = $this->getCurrentRequest($recordModel, $rule);
            $phase = $request ? $this->getRequestPhase($request) : $this->createRequestIfRequired($recordModel, $rule);

            if (Approvals_Rule_Model::PHASE_APPROVED === $phase && $this->isWaitingStatus($rule, $rule->getRecordStatus($recordModel))) {
                // An approved record sent for approval again or still in the waiting status moves to the approved status
                $this->setRecordStatus($recordModel, $rule, (string)$rule->getConfigValue('approved_value'));
            }

            $this->applyRestrictions($recordModel, $rule, $phase);
        } finally {
            self::$isProcessing = $wasProcessing;
        }
    }

    /**
     * Returns the pending or valid request of a record; a request whose content changed is invalidated and a pending
     * request of a record that left the status values needing an approval is cancelled.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     *
     * @return Vtiger_Record_Model|null
     * @throws Exception
     */
    protected function getCurrentRequest(Vtiger_Record_Model $recordModel, Approvals_Rule_Model $rule): ?Vtiger_Record_Model
    {
        $request = $this->getLatestRequest((int)$recordModel->getId());

        if (!$request || !$this->isOpenRequest($request)) {
            return null;
        }

        if ($request->get('fingerprint') !== $this->getFingerprint($recordModel)) {
            $this->updateRequest($request, self::STATUS_INVALID, vtranslate('LBL_COMMENT_CONTENT_CHANGED', 'Approvals'));

            return null;
        }

        if (self::STATUS_PENDING === $request->get('approval_status') && !$rule->isRequiredValue($rule->getRecordStatus($recordModel))) {
            $this->updateRequest($request, self::STATUS_CANCELLED, vtranslate('LBL_COMMENT_STATUS_CHANGED', 'Approvals'));

            return null;
        }

        return $request;
    }

    /**
     * Checks a record without a valid approval: within the rule it is approved automatically, otherwise a request is created.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     *
     * @return string phase
     * @throws Exception
     */
    protected function createRequestIfRequired(Vtiger_Record_Model $recordModel, Approvals_Rule_Model $rule): string
    {
        $status = $rule->getRecordStatus($recordModel);

        if (!$rule->isRequiredValue($status)) {
            return Approvals_Rule_Model::PHASE_PREPARE;
        }

        // A document without products cannot be checked: it returns to preparation (the edit form refuses the status
        // already, this covers workflows, imports and the webservice)
        if (!$this->hasItems($recordModel)) {
            $this->setRecordStatus($recordModel, $rule, $rule->getReturnValue());

            return Approvals_Rule_Model::PHASE_PREPARE;
        }

        $fingerprint = $this->getFingerprint($recordModel);
        $sourceDocument = $this->getApprovedSourceDocument($recordModel, $fingerprint);
        // The user who saves the record in the trigger status asks for the approval; his role gives the limits
        $requesterId = (int)Users_Record_Model::getCurrentUserModel()->getId();

        if ($sourceDocument) {
            $result = [
                'required' => false,
                'reason' => sprintf(vtranslate('LBL_REASON_SOURCE_APPROVED', 'Approvals'), $sourceDocument),
                'rows' => [],
            ];
        } else {
            $result = $rule->evaluate($recordModel, $requesterId);
        }

        if (empty($result['required'])) {
            $this->createRequest($recordModel, $rule, self::STATUS_AUTO_APPROVED, $result, $fingerprint);

            if ($this->isWaitingStatus($rule, $status)) {
                $this->setRecordStatus($recordModel, $rule, (string)$rule->getConfigValue('approved_value'));
            }

            return Approvals_Rule_Model::PHASE_APPROVED;
        }

        $approverRole = Approvals_RoleLimit_Model::getInstance()->getApproverRole($requesterId, (array)$result['rows']);
        $request = $this->createRequest($recordModel, $rule, self::STATUS_PENDING, $result, $fingerprint, $approverRole);
        $this->setRecordStatus($recordModel, $rule, (string)$rule->getConfigValue('pending_value'));

        if ($rule->getConfigValue('notify')) {
            Approvals_Mail_Model::getInstance()->sendRequest($request, $recordModel, $this->getRequestApproverIds($request, $rule));
        }

        return Approvals_Rule_Model::PHASE_PENDING;
    }

    /**
     * Returns the number of an earlier document (quote, sales order) with a valid approval of the same content.
     *
     * @param Vtiger_Record_Model $recordModel
     * @param string              $fingerprint
     *
     * @return string empty when there is none
     * @throws Exception
     */
    protected function getApprovedSourceDocument(Vtiger_Record_Model $recordModel, string $fingerprint): string
    {
        foreach (self::SOURCE_DOCUMENT_FIELDS as $fieldName) {
            $sourceId = (int)$recordModel->get($fieldName);

            if (!$sourceId || $sourceId === (int)$recordModel->getId() || !isRecordExists($sourceId)) {
                continue;
            }

            $request = $this->getLatestRequest($sourceId);

            if ($request && in_array($request->get('approval_status'), self::APPROVED_STATUSES, true) && $request->get('fingerprint') === $fingerprint) {
                return decode_html((string)Vtiger_Record_Model::getInstanceById($sourceId)->getName());
            }
        }

        return '';
    }

    /**
     * Approves the pending request of a record.
     *
     * @param int    $recordId
     * @param int    $requestId the request the approver saw; a different pending request is not approved
     * @param string $comment
     *
     * @return void
     * @throws Exception when the user is not an approver or the request no longer waits for approval
     */
    public function approve(int $recordId, int $requestId, string $comment): void
    {
        [$recordModel, $rule, $request] = $this->getDecisionData($recordId, $requestId);

        $this->decide($recordModel, $rule, $request, self::STATUS_APPROVED, $comment, (string)$rule->getConfigValue('approved_value'));
    }

    /**
     * Rejects the pending request of a record; the record returns to preparation.
     *
     * @param int    $recordId
     * @param int    $requestId the request the approver saw
     * @param string $comment   required
     *
     * @return void
     * @throws Exception
     */
    public function reject(int $recordId, int $requestId, string $comment): void
    {
        if ('' === trim($comment)) {
            throw new Exception(vtranslate('LBL_REJECT_COMMENT_REQUIRED', 'Approvals'));
        }

        [$recordModel, $rule, $request] = $this->getDecisionData($recordId, $requestId);

        $this->decide($recordModel, $rule, $request, self::STATUS_REJECTED, $comment, (string)$rule->getConfigValue('rejected_value'));
    }

    /**
     * Withdraws the pending request of a record (requester or the owner of the record); the record returns to preparation.
     *
     * @param int $recordId
     * @param int $requestId the request the user saw
     *
     * @return void
     * @throws Exception
     */
    public function withdraw(int $recordId, int $requestId): void
    {
        [$recordModel, $rule, $request] = $this->getPendingData($recordId, $requestId);

        if (!$this->canWithdraw($request, $recordModel)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $this->runAsProcess(function () use ($recordModel, $rule, $request) {
            $this->updateRequest($request, self::STATUS_CANCELLED, vtranslate('LBL_COMMENT_WITHDRAWN', 'Approvals'));
            $this->setRecordStatus($recordModel, $rule, (string)$rule->getConfigValue('rejected_value'));
        });

        $this->processRecord($recordId);
    }

    /**
     * Stores a decision, moves the record to the status of the decision, notifies the requester and updates the restrictions.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     * @param Vtiger_Record_Model  $request
     * @param string               $decision STATUS_APPROVED or STATUS_REJECTED
     * @param string               $comment
     * @param string               $status   new status of the record, empty to keep it
     *
     * @return void
     * @throws Exception
     */
    protected function decide(
        Vtiger_Record_Model $recordModel,
        Approvals_Rule_Model $rule,
        Vtiger_Record_Model $request,
        string $decision,
        string $comment,
        string $status
    ): void {
        $this->runAsProcess(function () use ($recordModel, $rule, $request, $decision, $comment, $status) {
            $request->set('decided_by', (int)Users_Record_Model::getCurrentUserModel()->getId());
            $this->updateRequest($request, $decision, $comment);
            $this->setRecordStatus($recordModel, $rule, $status);
        });

        if ($rule->getConfigValue('notify')) {
            Approvals_Mail_Model::getInstance()->sendDecision($request, $recordModel);
        }

        $this->processRecord((int)$recordModel->getId());
    }

    /**
     * Returns the record, its rule and its pending request for a decision of the current user.
     *
     * @param int $recordId
     * @param int $requestId
     *
     * @return array [record model, rule, request]
     * @throws Exception
     */
    protected function getDecisionData(int $recordId, int $requestId): array
    {
        $data = $this->getPendingData($recordId, $requestId);

        if (!$this->isRequestApprover($data[2], $data[1], (int)Users_Record_Model::getCurrentUserModel()->getId())) {
            throw new Exception(vtranslate('LBL_NOT_APPROVER', 'Approvals'));
        }

        return $data;
    }

    /**
     * Returns the record, its active rule and its pending request. The record is processed first, so a request whose
     * content changed is invalidated (and its restrictions updated) before anybody decides about it.
     *
     * @param int $recordId
     * @param int $requestId the request the user saw; 0 accepts the current pending request
     *
     * @return array [record model, rule, request]
     * @throws Exception when nothing waits for approval or the pending request is not the one the user saw
     */
    protected function getPendingData(int $recordId, int $requestId): array
    {
        $moduleName = $recordId && isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';
        $rule = $moduleName ? Approvals_Rule_Model::getActiveInstance($moduleName) : null;

        if (!$rule) {
            throw new Exception(vtranslate('LBL_NOTHING_TO_DECIDE', 'Approvals'));
        }

        $this->processRecord($recordId);

        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
        $request = $this->getLatestRequest($recordId);
        $isPending = $request && self::STATUS_PENDING === $request->get('approval_status')
            && $request->get('fingerprint') === $this->getFingerprint($recordModel);

        if (!$isPending) {
            throw new Exception(vtranslate('LBL_NOTHING_TO_DECIDE', 'Approvals'));
        }

        if ($requestId && $requestId !== (int)$request->getId()) {
            throw new Exception(vtranslate('LBL_REQUEST_CHANGED', 'Approvals'));
        }

        return [$recordModel, $rule, $request];
    }

    /**
     * Runs a callback while the events of the records it saves are ignored by the approval handler.
     *
     * @param callable $callback
     *
     * @return void
     */
    protected function runAsProcess(callable $callback): void
    {
        $wasProcessing = self::$isProcessing;
        self::$isProcessing = true;

        try {
            $callback();
        } finally {
            self::$isProcessing = $wasProcessing;
        }
    }

    /**
     * The requester or the owner of the record may withdraw a pending request.
     *
     * @param Vtiger_Record_Model $request
     * @param Vtiger_Record_Model $recordModel
     *
     * @return bool
     */
    public function canWithdraw(Vtiger_Record_Model $request, Vtiger_Record_Model $recordModel): bool
    {
        $userId = (int)Users_Record_Model::getCurrentUserModel()->getId();

        return self::STATUS_PENDING === $request->get('approval_status')
            && in_array($userId, [$this->getRequesterId($request), (int)$recordModel->get('assigned_user_id')], true);
    }

    /**
     * Returns the users who decide about a request. A request without an approver role is decided by the approvers of
     * the rule (as they are set now). A request of an approver role (Approvals_RoleLimit_Model::getApproverRole()) is
     * decided by its owner: the user, or the users of the group of the role; never by the requester.
     *
     * @param Vtiger_Record_Model  $request
     * @param Approvals_Rule_Model $rule
     *
     * @return array user ids
     */
    public function getRequestApproverIds(Vtiger_Record_Model $request, Approvals_Rule_Model $rule): array
    {
        if ($request->isEmpty('approver_role')) {
            return $rule->getApproverIds();
        }

        $ownerId = (int)$request->get('assigned_user_id');
        $userIds = [$ownerId];

        if ('Groups' === vtws_getOwnerType($ownerId)) {
            $userIds = [];
            $group = Settings_Groups_Record_Model::getInstance($ownerId);
            $members = $group ? (array)($group->getMembers()[Settings_Groups_Member_Model::MEMBER_TYPE_USERS] ?? []) : [];

            foreach (array_keys($members) as $member) {
                $userIds[] = (int)substr((string)$member, strlen(Settings_Groups_Member_Model::MEMBER_TYPE_USERS) + 1);
            }
        }

        return array_values(array_diff(array_filter($userIds), [$this->getRequesterId($request)]));
    }

    /**
     * @param Vtiger_Record_Model  $request
     * @param Approvals_Rule_Model $rule
     * @param int                  $userId
     *
     * @return bool the user decides about the request (getRequestApproverIds())
     */
    public function isRequestApprover(Vtiger_Record_Model $request, Approvals_Rule_Model $rule, int $userId): bool
    {
        if ($request->isEmpty('approver_role')) {
            return $rule->isApprover($userId);
        }

        return in_array($userId, $this->getRequestApproverIds($request, $rule), true);
    }

    /**
     * Describes the approver role of a request: its name and the discount it approves (approve_limit of the rows).
     *
     * @param Vtiger_Record_Model $request
     *
     * @return string '' for a request without an approver role
     */
    public function getApproverInfo(Vtiger_Record_Model $request): string
    {
        $roleId = (string)$request->get('approver_role');

        if ('' === $roleId) {
            return '';
        }

        $roleName = Approvals_RoleLimit_Model::getInstance()->getRoleName($roleId);
        $rows = json_decode(decode_html((string)$request->get('approval_details')), true) ?: [];
        $limits = [];

        foreach ($rows as $row) {
            if (!array_key_exists('approve_limit', (array)$row)) {
                continue;
            }

            // null = unlimited
            if (null === $row['approve_limit']) {
                return sprintf(vtranslate('LBL_APPROVER_ROLE_UNLIMITED', 'Approvals'), $roleName);
            }

            $limits[] = (float)$row['approve_limit'];
        }

        if (empty($limits)) {
            return $roleName;
        }

        $limit = Approvals_ItemDiscountCheck_Model::formatPercent(min($limits));

        if (min($limits) !== max($limits)) {
            $limit .= '–' . Approvals_ItemDiscountCheck_Model::formatPercent(max($limits));
        }

        return sprintf(vtranslate('LBL_APPROVER_ROLE_INFO', 'Approvals'), $roleName, $limit);
    }

    /**
     * Returns the user who asked for the approval (requests created before the requester field: their creator).
     *
     * @param Vtiger_Record_Model $request
     *
     * @return int
     */
    public function getRequesterId(Vtiger_Record_Model $request): int
    {
        return (int)$request->get('requested_by') ?: (int)$request->get('creator_user_id');
    }

    /**
     * Returns the phase of a record: approved, pending or prepare (no rule, record not covered or no valid approval).
     *
     * @param int $recordId
     *
     * @return string
     * @throws Exception
     */
    public function getPhase(int $recordId): string
    {
        return $this->getState($recordId)['phase'] ?? Approvals_Rule_Model::PHASE_PREPARE;
    }

    /**
     * Returns whether a record has a valid approval (used before a transfer to another system, for example).
     *
     * @param int $recordId
     *
     * @return bool
     * @throws Exception
     */
    public function isApproved(int $recordId): bool
    {
        return Approvals_Rule_Model::PHASE_APPROVED === $this->getPhase($recordId);
    }

    /**
     * Returns the approval state of a record for the detail view, or null when its module has no active rule
     * or the record was created before the rule applies.
     *
     * @param int $recordId
     *
     * @return array|null
     * @throws Exception
     */
    public function getState(int $recordId): ?array
    {
        $moduleName = $recordId && isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '';
        $rule = $moduleName ? Approvals_Rule_Model::getActiveInstance($moduleName) : null;

        if (!$rule) {
            return null;
        }

        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);

        if (!$rule->isRecordCovered($recordModel)) {
            return null;
        }

        $request = $this->getLatestRequest($recordId);
        $isCurrent = $request && $this->isOpenRequest($request) && $request->get('fingerprint') === $this->getFingerprint($recordModel);
        $phase = $isCurrent ? $this->getRequestPhase($request) : Approvals_Rule_Model::PHASE_PREPARE;
        $userId = (int)Users_Record_Model::getCurrentUserModel()->getId();
        $actionLabels = Core_RecordActionPermission_Model::getActions();
        $restrictedLabels = [];

        foreach ($rule->getRestrictedActions($phase) as $action) {
            $restrictedLabels[] = vtranslate($actionLabels[$action] ?? $action, 'Core');
        }

        $triggerLabels = $this->getStatusLabels((array)$rule->getConfigValue('trigger_values'), $moduleName);

        // In preparation the discount check shows in advance what will need an approval
        $preview = null;

        if (Approvals_Rule_Model::PHASE_PREPARE === $phase && $rule->getCheck() instanceof Approvals_ItemDiscountCheck_Model && $this->hasItems($recordModel)) {
            $preview = $rule->evaluate($recordModel, $userId);
        }

        $isPending = $isCurrent && Approvals_Rule_Model::PHASE_PENDING === $phase;
        $hasApproverRole = $isPending && !$request->isEmpty('approver_role');

        return [
            'phase' => $phase,
            'preview' => $preview,
            'record_id' => $recordId,
            'status_field' => $rule->getStatusField(),
            'trigger_labels' => $triggerLabels,
            // A request of an approver role keeps its approvers; otherwise the approvers of the rule decide
            'approvers' => $hasApproverRole ? decode_html((string)$request->get('approvers')) : $rule->getApproverNames(),
            'approver_info' => $hasApproverRole ? $this->getApproverInfo($request) : '',
            'request' => $request ? $this->getRequestData($request) : null,
            'is_current' => $isCurrent,
            'is_rejected' => !$isCurrent && $request && self::STATUS_REJECTED === $request->get('approval_status'),
            'can_decide' => $isPending && $this->isRequestApprover($request, $rule, $userId),
            'can_withdraw' => $isCurrent && $this->canWithdraw($request, $recordModel),
            'restricted_labels' => $restrictedLabels,
            'no_items' => Approvals_Rule_Model::PHASE_PREPARE === $phase && !$this->hasItems($recordModel),
            'convert_labels' => $this->isConvertWaiting($recordModel, $rule, $phase) ? $this->getStatusLabels($rule->getConvertValues(), $moduleName) : [],
        ];
    }

    /**
     * Whether the items of a module are checked against discount limits (active rule with the item discount check and
     * automatic discounts on). The edit views ask it once, so no item is sent for a check otherwise.
     *
     * @param string $moduleName
     *
     * @return bool
     */
    public function isItemCheckActive(string $moduleName): bool
    {
        $rule = Approvals_Rule_Model::getActiveInstance($moduleName);

        return $rule && $rule->getCheck() instanceof Approvals_ItemDiscountCheck_Model && InventoryItem_Discount_Model::isEnabledForModule($moduleName);
    }

    /**
     * Checks an item edited in a document (item window or simplified product block) against the discount limits of the
     * active rule. Nothing is saved. The document may be new (not saved yet); the values of the edit form (account,
     * currency, date, adjustment) win over the stored ones.
     *
     * @param int   $recordId document; 0 = a new document of $document['module']
     * @param array $data     item values in the database format (productid, quantity, price, discount_type,
     *                        discount, discount_amount, overall_discount, pricebookid)
     * @param array $document values of the edit form, each optional: module (new document), account_id, currency_id,
     *                        date (Y-m-d), adjustment, items_total (sum of the item totals after the overall discount)
     *
     * @return array ['checked' => bool, 'over' => bool, 'message' => string, 'limit' => float|null,
     *               'limit_source' => string (origin of the limit in the discount matrix and the role),
     *               'discount' => float|null, 'approver' => string (role or approvers of the rule that would decide)]
     * @throws Exception
     */
    public function checkItem(int $recordId, array $data, array $document = []): array
    {
        $result = ['checked' => false, 'over' => false, 'message' => '', 'limit' => null, 'limit_source' => '', 'discount' => null, 'approver' => ''];
        $moduleName = $recordId ? (isRecordExists($recordId) ? (string)getSalesEntityType($recordId) : '') : (string)($document['module'] ?? '');
        $rule = $moduleName ? Approvals_Rule_Model::getActiveInstance($moduleName) : null;
        $check = $rule ? $rule->getCheck() : null;

        if (!$check instanceof Approvals_ItemDiscountCheck_Model) {
            return $result;
        }

        $recordModel = $recordId ? Vtiger_Record_Model::getInstanceById($recordId, $moduleName) : Vtiger_Record_Model::getCleanInstance($moduleName);

        if (!$rule->isRecordCovered($recordModel)) {
            return $result;
        }

        foreach ([InventoryItem_Discount_Model::PARENT_ACCOUNT_FIELD, 'currency_id'] as $fieldName) {
            if (isset($document[$fieldName])) {
                $recordModel->set($fieldName, (int)$document[$fieldName]);
            }
        }

        if (!empty($document['date'])) {
            $check->setDocumentDate($recordId, (string)$document['date']);
        }

        // A negative adjustment of the document lowers the item total in proportion (as in evaluate())
        $adjustment = isset($document['adjustment']) ? (float)$document['adjustment'] : (float)$recordModel->get('adjustment');
        $itemsTotal = isset($document['items_total']) ? (float)$document['items_total'] : Approvals_ItemDiscountCheck_Model::getItemsTotal(Approvals_RecordItems_Model::getItems($recordId));
        $item = Approvals_RecordItems_Model::calculateItem($data);
        $item['price_after_overall_discount'] = round((float)$item['price_after_overall_discount'] * Approvals_ItemDiscountCheck_Model::getAdjustmentFactor($adjustment, $itemsTotal), 2);
        $userId = (int)Users_Record_Model::getCurrentUserModel()->getId();
        $row = $check->checkItem($recordModel, $item, $userId);

        if (!$row) {
            return $result;
        }

        $message = $row['over'] ? 'LBL_ITEM_OVER_LIMIT' : 'LBL_ITEM_WITHIN_LIMIT';

        return [
            'checked' => true,
            'over' => $row['over'],
            'message' => sprintf(
                vtranslate($message, 'Approvals'),
                Approvals_ItemDiscountCheck_Model::formatPercent($row['discount']),
                Approvals_ItemDiscountCheck_Model::formatPercent($row['limit']),
                $row['limit_source']
            ),
            'limit' => $row['limit'],
            'limit_source' => $row['limit_source'],
            'discount' => $row['discount'],
            'approver' => $row['over'] ? $this->getItemApprover($rule, $userId, $row) : '',
        ];
    }

    /**
     * Returns who would decide about an item over its limit if it were the only one: the approver role found for the
     * requester (Approvals_RoleLimit_Model::getApproverRole()), otherwise the approvers of the rule. The request
     * itself is created on saving, for all the items of the document together.
     *
     * @param Approvals_Rule_Model $rule
     * @param int                  $requesterId
     * @param array                $row result of Approvals_ItemDiscountCheck_Model::checkItem()
     *
     * @return string
     */
    protected function getItemApprover(Approvals_Rule_Model $rule, int $requesterId, array $row): string
    {
        $roleLimit = Approvals_RoleLimit_Model::getInstance();
        $approverRole = $roleLimit->getApproverRole($requesterId, [$row]);

        return $approverRole ? $roleLimit->getRoleName((string)$approverRole['roleid']) : $rule->getApproverNames();
    }

    /**
     * Returns the display data of a request.
     *
     * @param Vtiger_Record_Model $request
     *
     * @return array
     */
    protected function getRequestData(Vtiger_Record_Model $request): array
    {
        $decidedBy = (int)$request->get('decided_by');

        return [
            'id' => (int)$request->getId(),
            // The module is private: link the request only for users who may open it
            'url' => $request->isViewable() ? $request->getDetailViewUrl() : '',
            'number' => decode_html((string)$request->get('approval_no')),
            'status' => (string)$request->get('approval_status'),
            'status_label' => vtranslate((string)$request->get('approval_status'), 'Approvals'),
            'requested_by' => trim(decode_html(getUserFullName($this->getRequesterId($request)))),
            'requested_time' => Vtiger_Datetime_UIType::getDisplayDateTimeValue((string)$request->get('createdtime')),
            'approvers' => decode_html((string)$request->get('approvers')),
            'reason' => decode_html((string)$request->get('approval_reason')),
            'note' => decode_html((string)$request->get('requester_note')),
            'rows' => json_decode(decode_html((string)$request->get('approval_details')), true) ?: [],
            'decided_by' => $decidedBy ? trim(decode_html(getUserFullName($decidedBy))) : '',
            'decided_time' => $request->get('decided_time') ? Vtiger_Datetime_UIType::getDisplayDateTimeValue((string)$request->get('decided_time')) : '',
            'comment' => decode_html((string)$request->get('decision_comment')),
        ];
    }

    /**
     * @param Vtiger_Record_Model $request
     *
     * @return bool pending or approved request
     */
    protected function isOpenRequest(Vtiger_Record_Model $request): bool
    {
        return in_array($request->get('approval_status'), array_merge([self::STATUS_PENDING], self::APPROVED_STATUSES), true);
    }

    /**
     * @param Vtiger_Record_Model $request pending or approved request
     *
     * @return string
     */
    protected function getRequestPhase(Vtiger_Record_Model $request): string
    {
        return self::STATUS_PENDING === $request->get('approval_status') ? Approvals_Rule_Model::PHASE_PENDING : Approvals_Rule_Model::PHASE_APPROVED;
    }

    /**
     * Returns the latest request of a record.
     *
     * @param int $recordId
     *
     * @return Vtiger_Record_Model|null
     * @throws Exception
     */
    public function getLatestRequest(int $recordId): ?Vtiger_Record_Model
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery(
            'SELECT a.approvalid FROM df_approvals a
             INNER JOIN vtiger_crmentity e ON e.crmid = a.approvalid AND e.deleted = 0
             WHERE a.related_to = ?
             ORDER BY a.approvalid DESC LIMIT 1',
            [$recordId]
        );
        $requestId = (int)$db->query_result($result, 0, 'approvalid');

        return $requestId ? Vtiger_Record_Model::getInstanceById($requestId, 'Approvals') : null;
    }

    /**
     * Creates a request of a record.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     * @param string               $status      STATUS_PENDING or STATUS_AUTO_APPROVED
     * @param array                $result      result of the check
     * @param string               $fingerprint
     * @param array|null           $approverRole Approvals_RoleLimit_Model::getApproverRole(): the role and its users
     *                                           decide instead of the approvers of the rule
     *
     * @return Vtiger_Record_Model
     * @throws Exception
     */
    protected function createRequest(
        Vtiger_Record_Model $recordModel,
        Approvals_Rule_Model $rule,
        string $status,
        array $result,
        string $fingerprint,
        ?array $approverRole = null
    ): Vtiger_Record_Model {
        $rows = array_values((array)$result['rows']);

        if (!$approverRole) {
            $ownerId = $rule->getOwnerId();
            $approverNames = $rule->getApproverNames();
        } else {
            $roleLimit = Approvals_RoleLimit_Model::getInstance();
            $ownerId = $roleLimit->getApproverOwnerId($approverRole['roleid'], $approverRole['users']);
            $approverNames = implode(', ', array_filter(array_map(static fn(int $userId) => trim(decode_html(getUserFullName($userId))), $approverRole['users'])));

            foreach ($rows as $index => $row) {
                $approveLimit = $roleLimit->getApproveLimit($approverRole['roleid'], (float)$row['matrix_limit']);
                // null = unlimited (INF is not valid JSON)
                $rows[$index]['approve_limit'] = is_infinite((float)$approveLimit) ? null : $approveLimit;
            }
        }

        $request = Vtiger_Record_Model::getCleanInstance('Approvals');
        $request->set('mode', '');
        $request->set('subject', $this->getRequestSubject($recordModel));
        $request->set('related_to', (int)$recordModel->getId());
        $request->set('approval_status', $status);
        // The approvers own the request, so only they see it in the private module; the requester is stored separately
        $request->set('assigned_user_id', $ownerId);
        $request->set('requested_by', (int)Users_Record_Model::getCurrentUserModel()->getId());
        $request->set('approvers', $approverNames);
        $request->set('approver_role', $approverRole ? $approverRole['roleid'] : '');
        $request->set('approval_reason', (string)$result['reason']);
        $request->set('approval_details', json_encode($rows, JSON_UNESCAPED_UNICODE));
        $note = $this->pullRequestNote((int)$recordModel->getId());

        if (self::STATUS_PENDING === $status) {
            $request->set('requester_note', $note);
        }
        $request->set('fingerprint', $fingerprint);

        if (self::STATUS_AUTO_APPROVED === $status) {
            $request->set('decided_time', date('Y-m-d H:i:s'));
        }

        $this->saveAsProcess($request);

        return $request;
    }

    /**
     * Returns the subject of a request: number and name of the record.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string
     */
    protected function getRequestSubject(Vtiger_Record_Model $recordModel): string
    {
        $number = '';

        foreach ($recordModel->getModule()->getFields() as $fieldName => $fieldModel) {
            // Record number (uitype 4)
            if (4 === (int)$fieldModel->get('uitype')) {
                $number = (string)$recordModel->get($fieldName);
                break;
            }
        }

        $name = trim(decode_html((string)$recordModel->getName()));

        return mb_substr(implode(' – ', array_filter([trim($number), $name], 'strlen')), 0, 255);
    }

    /**
     * Stores a new status and comment of a request.
     *
     * @param Vtiger_Record_Model $request
     * @param string              $status
     * @param string              $comment
     *
     * @return void
     * @throws Exception
     */
    protected function updateRequest(Vtiger_Record_Model $request, string $status, string $comment): void
    {
        $previousStatus = (string)$request->get('approval_status');

        if (in_array($previousStatus, self::APPROVED_STATUSES, true)) {
            // An approval that lost its validity keeps the decision; the reason is added to the comment
            $comment = trim((string)$request->get('decision_comment') . "\n" . $comment);
        } else {
            $request->set('decided_time', date('Y-m-d H:i:s'));
        }

        $request->set('mode', 'edit');
        $request->set('approval_status', $status);
        $request->set('decision_comment', $comment);
        $this->saveAsProcess($request);
    }

    /**
     * Saves a record written by the process: the field permissions of the current user's profile do not apply.
     * The process runs at the end of the request that saved the document, so the item rows posted by the simplified
     * product block must not be saved a second time.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return void
     * @throws Exception
     */
    protected function saveAsProcess(Vtiger_Record_Model $recordModel): void
    {
        $recordModel->getEntity()->isWorkFlowFieldUpdate = true;

        InventoryItem_SimplifiedItems_Model::runWithoutPostedRows(static fn() => $recordModel->save());
    }

    /**
     * The waiting status and the statuses that start the approval move to the approved status once the record is approved.
     *
     * @param Approvals_Rule_Model $rule
     * @param string               $status
     *
     * @return bool
     */
    protected function isWaitingStatus(Approvals_Rule_Model $rule, string $status): bool
    {
        $pendingValue = (string)$rule->getConfigValue('pending_value');

        return $rule->isTriggerValue($status) || ('' !== $pendingValue && $pendingValue === $status);
    }

    /**
     * Moves a record to a status value; an empty value keeps the status.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     * @param string               $status
     *
     * @return void
     * @throws Exception
     */
    protected function setRecordStatus(Vtiger_Record_Model $recordModel, Approvals_Rule_Model $rule, string $status): void
    {
        $statusField = $rule->getStatusField();

        if ('' === $status || !$statusField || $rule->getRecordStatus($recordModel) === $status) {
            return;
        }

        $record = Vtiger_Record_Model::getInstanceById((int)$recordModel->getId(), $recordModel->getModuleName());
        $record->set('mode', 'edit');
        $record->set($statusField, $status);
        $this->saveAsProcess($record);

        $recordModel->set($statusField, $status);
    }

    /**
     * Writes the restrictions of the phase as record action rules (source Approvals), replacing the previous ones:
     * - the actions restricted in the phase,
     * - status values users cannot choose: the values the process sets itself, and every value needing an approval
     *   while the document has no products,
     * - converting an approved document outside the status values chosen for it.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     * @param string               $phase
     *
     * @return void
     * @throws Exception
     */
    protected function applyRestrictions(Vtiger_Record_Model $recordModel, Approvals_Rule_Model $rule, string $phase): void
    {
        $recordId = (int)$recordModel->getId();
        $actions = $rule->getRestrictedActions($phase);
        Core_RecordActionPermission_Model::getInstance()->deleteBySource($recordId, self::SOURCE);

        foreach ($actions as $action) {
            $this->denyAction($recordId, (string)$action, $phase, 'LBL_RESTRICTION_' . strtoupper($phase));
        }

        $statusField = $rule->getStatusField();

        if ($statusField) {
            $deniedValues = array_fill_keys($rule->getSystemValues(), 'LBL_RESTRICTION_SYSTEM_STATUS');

            if (!$this->hasItems($recordModel)) {
                $deniedValues += array_fill_keys((array)$rule->getConfigValue('required_values'), 'LBL_RESTRICTION_NO_ITEMS');
            }

            $allowedValues = $rule->getAllowedValues($rule->getRecordStatus($recordModel));

            if (null !== $allowedValues) {
                foreach (Vtiger_Util_Helper::getPickListValues($statusField) as $value) {
                    if (!in_array((string)$value, $allowedValues, true)) {
                        $deniedValues += [(string)$value => 'LBL_RESTRICTION_STATUS_TRANSITION'];
                    }
                }
            }

            foreach ($deniedValues as $value => $reason) {
                $this->denyAction(
                    $recordId,
                    Core_RecordActionPermission_Model::ACTION_STATUS_CHANGE,
                    $phase,
                    $reason,
                    Core_RecordActionPermission_Model::getStatusValue($statusField, (string)$value)
                );
            }
        }

        if ($this->isConvertWaiting($recordModel, $rule, $phase)) {
            $this->denyAction($recordId, Core_RecordActionPermission_Model::ACTION_CONVERT, $phase, 'LBL_RESTRICTION_CONVERT_STATUS');
        }
    }

    /**
     * An approved document may be converted only in the status values chosen in the rule (e.g. a quote accepted by
     * the customer); without chosen values it may be converted as soon as it is approved.
     *
     * @param Vtiger_Record_Model  $recordModel
     * @param Approvals_Rule_Model $rule
     * @param string               $phase
     *
     * @return bool true when converting waits for one of the chosen status values
     */
    protected function isConvertWaiting(Vtiger_Record_Model $recordModel, Approvals_Rule_Model $rule, string $phase): bool
    {
        $convertValues = $rule->getConvertValues();

        return Approvals_Rule_Model::PHASE_APPROVED === $phase
            && !empty($convertValues)
            && !in_array(Core_RecordActionPermission_Model::ACTION_CONVERT, $rule->getRestrictedActions($phase), true)
            && !in_array($rule->getRecordStatus($recordModel), $convertValues, true);
    }

    /**
     * Denies an action to everyone as a rule of the approval process.
     *
     * @param int    $recordId
     * @param string $action Core_RecordActionPermission_Model::ACTION_* constant
     * @param string $phase  phase that wrote the rule (source reference)
     * @param string $reason language key of the Approvals module
     * @param string $value  action value (status value of a StatusChange rule)
     *
     * @return void
     * @throws Exception
     */
    protected function denyAction(int $recordId, string $action, string $phase, string $reason, string $value = ''): void
    {
        Core_RecordActionPermission_Model::getInstance()->saveRule(
            $recordId,
            $action,
            Core_RecordActionPermission_Model::EFFECT_DENY,
            Core_RecordActionPermission_Model::SCOPE_ALL,
            '',
            self::SOURCE,
            $phase,
            $reason,
            $value
        );
    }

    /**
     * A document has products (text lines alone are not checked).
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return bool
     * @throws Exception
     */
    protected function hasItems(Vtiger_Record_Model $recordModel): bool
    {
        foreach (Approvals_RecordItems_Model::getItems((int)$recordModel->getId()) as $item) {
            if ((int)$item['productid'] > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array  $values     status values
     * @param string $moduleName
     *
     * @return array translated status values
     */
    protected function getStatusLabels(array $values, string $moduleName): array
    {
        return array_map(static fn($value) => vtranslate((string)$value, $moduleName), array_values($values));
    }

    /**
     * The document in preparation would need an approval if it were sent now (the form then asks for a note).
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return bool
     * @throws Exception
     */
    public function isApprovalExpected(Vtiger_Record_Model $recordModel): bool
    {
        $rule = Approvals_Rule_Model::getActiveInstance($recordModel->getModuleName());
        $state = $rule ? $this->getState((int)$recordModel->getId()) : null;

        if (!$state || Approvals_Rule_Model::PHASE_PREPARE !== $state['phase'] || !$this->hasItems($recordModel)) {
            return false;
        }

        return !empty($rule->evaluate($recordModel, (int)Users_Record_Model::getCurrentUserModel()->getId())['required']);
    }

    /**
     * Keeps the note of the requester for the next request of the record (written in the form before saving).
     *
     * @param int    $recordId
     * @param string $note empty removes the note
     *
     * @return void
     */
    public function setRequestNote(int $recordId, string $note): void
    {
        $notes = (array)Vtiger_Session::get(self::SESSION_NOTES, []);
        unset($notes[$recordId]);

        if ('' !== $note) {
            $notes[$recordId] = [$note, time()];
        }

        Vtiger_Session::set(self::SESSION_NOTES, $notes);
    }

    /**
     * Returns and forgets the note of the requester for a record; older notes are ignored.
     *
     * @param int $recordId
     *
     * @return string
     */
    protected function pullRequestNote(int $recordId): string
    {
        $notes = (array)Vtiger_Session::get(self::SESSION_NOTES, []);

        if (!isset($notes[$recordId])) {
            return '';
        }

        [$note, $time] = (array)$notes[$recordId] + ['', 0];
        unset($notes[$recordId]);
        Vtiger_Session::set(self::SESSION_NOTES, $notes);

        return time() - (int)$time <= self::NOTE_LIFETIME ? (string)$note : '';
    }

    /**
     * Returns the fingerprint of the approved content: currency, partner, items with prices and discounts and the
     * adjustment of the document. The adjustment is added only when it is not 0, so the fingerprints of the documents
     * without an adjustment (all the requests before Approvals 1.1) stay the same.
     *
     * @param Vtiger_Record_Model $recordModel
     *
     * @return string
     * @throws Exception
     */
    public function getFingerprint(Vtiger_Record_Model $recordModel): string
    {
        $content = ['currency' => (int)$recordModel->get('currency_id')];

        foreach (self::PARTNER_FIELDS as $fieldName) {
            $content[$fieldName] = (int)$recordModel->get($fieldName);
        }

        foreach (Approvals_RecordItems_Model::getItems((int)$recordModel->getId()) as $item) {
            $content['items'][] = [
                (int)$item['productid'],
                round((float)$item['quantity'], 4),
                round((float)$item['price'], 2),
                (string)$item['discount_type'],
                round((float)$item['discount'], 4),
                round((float)$item['overall_discount'], 4),
                round((float)$item['price_after_overall_discount'], 2),
            ];
        }

        $adjustment = round((float)$recordModel->get('adjustment'), 2);

        if (0.0 !== $adjustment) {
            $content['adjustment'] = $adjustment;
        }

        return md5(json_encode($content));
    }
}
