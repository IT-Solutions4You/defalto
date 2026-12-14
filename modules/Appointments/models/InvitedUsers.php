<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_InvitedUsers_Model extends Core_DatabaseData_Model
{
    public const STATUS_ACCEPTED = 'Accepted';
    public const STATUS_TENTATIVE = 'Tentative';
    public const STATUS_DECLINED = 'Declined';
    protected string $table = 'its4you_invited_users';
    protected string $tableId = 'invited_users_id';

    public function getInvitedUsersTable(): Core_DatabaseData_Model
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public static function getInstance(int $recordId): self
    {
        $instance = new self();
        $instance->setRecord($recordId);
        $instance->retrieveDB();
        $instance->retrieveRecordModel();

        return $instance;
    }

    public static function getAccessibleUsers(): array
    {
        $user = Users_Record_Model::getCurrentUserModel();

        return $user->getAccessibleUsers() + $user->getAccessibleGroups();
    }

    public function setRecord(int $value)
    {
        $this->set('record_id', $value);
    }

    public function getRecord(): int
    {
        return (int)$this->get('record_id');
    }

    public function retrieveRecordModel()
    {
        $this->set('record_model', Vtiger_Record_Model::getInstanceById($this->getRecord(), 'Appointments'));
    }

    public function getRecordModel(): Vtiger_Record_Model
    {
        return $this->get('record_model');
    }

    public function setUsers(array $value)
    {
        $this->set('invite_users', $value);
    }

    public function getUsers(): array
    {
        return (array)$this->get('invite_users');
    }

    public function setUsersInfo(array $value)
    {
        $this->set('invite_users_info', $value);
    }

    public function getUsersInfo(): array
    {
        return (array)$this->get('invite_users_info');
    }

    public function getInvitees(?int $userId = null): array
    {
        $table = $this->getInvitedUsersTable();
        $db = $table->getDB();
        $criteria = ['record_id' => $this->getRecord()];

        if (null !== $userId) {
            $criteria['user_id'] = $userId;
        }

        $result = $table->selectResult([], $criteria);
        $invitees = [];

        while ($row = $db->fetchByAssoc($result)) {
            $row['sequence'] = (int)($row['sequence'] ?? 0);
            $row['sent_hash'] = (string)($row['sent_hash'] ?? '');
            $invitees[(int)$row['user_id']] = $row;
        }

        return $invitees;
    }

    public function retrieveUsers()
    {
        $users = [];
        $db = $this->getDB();
        $result = $db->pquery('SELECT u.id, u.email1 FROM its4you_invited_users i
            INNER JOIN vtiger_users u ON u.id=i.user_id
            WHERE i.record_id=? AND u.deleted=0 AND u.status=?', [$this->getRecord(), 'Active']);

        while ($row = $db->fetchByAssoc($result)) {
            $users[(int)$row['id']] = $row['email1'];
        }

        $this->setUsers(array_keys($users));
        $this->setUsersInfo($users);
    }

    public function isGroupInvitationDefault(bool $isNew, array $selected, int $ownerId): bool
    {
        return $isNew && empty($selected) && $ownerId > 0 && 'Groups' === vtws_getOwnerType($ownerId);
    }

    public function getSelectedInviteeIds(mixed $value): array
    {
        $values = is_array($value) ? $value : preg_split('/[;,]/', (string)$value);

        return array_values(array_unique(array_filter(array_map('intval', $values), static function (int $id): bool {
            return $id > 0;
        })));
    }

    public function getInvitationHash(): string
    {
        $record = $this->getRecordModel();
        $values = [];

        foreach (['subject', 'datetime_start', 'datetime_end', 'location'] as $field) {
            $values[$field] = decode_html((string)$record->get($field));
        }

        $values['is_all_day'] = $record->isAllDayEvent();

        return hash('sha256', json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function saveInvitees(array $userIds, int $organizerId = 0): array
    {
        $userIds = $this->getSelectedInviteeIds($userIds);
        $invitees = $this->getInvitees();
        $hash = $this->getInvitationHash();
        $changes = ['new' => [], 'updated' => [], 'removed' => []];
        $table = $this->getInvitedUsersTable();

        foreach ($invitees as $userId => $invitee) {
            if (!in_array($userId, $userIds, true)) {
                $changes['removed'][$userId] = $invitee['sequence'] + 1;
                $this->deleteInvitee($invitee);
            }
        }

        foreach ($userIds as $userId) {
            $invitee = $invitees[$userId] ?? null;

            if (!$invitee) {
                $table->insertData([
                    'record_id' => $this->getRecord(), 'user_id' => $userId,
                    'status' => $userId === $organizerId ? self::STATUS_ACCEPTED : '',
                    'status_time' => $userId === $organizerId ? gmdate('Y-m-d H:i:s') : null,
                    'sequence' => 0, 'sent_hash' => $hash, 'response_token' => bin2hex(random_bytes(32)),
                ]);
                $changes['new'][$userId] = 0;

                continue;
            }

            $values = [];

            if ($userId === $organizerId && self::STATUS_ACCEPTED !== $invitee['status']) {
                $values['status'] = self::STATUS_ACCEPTED;
                $values['status_time'] = gmdate('Y-m-d H:i:s');
            }

            if ('' === $invitee['sent_hash']) {
                // Baseline legacy invitations without sending them again.
                $values['sent_hash'] = $hash;
            } elseif ($hash !== $invitee['sent_hash']) {
                $values['sent_hash'] = $hash;
                $values['sequence'] = $invitee['sequence'] + 1;
                $changes['updated'][$userId] = $values['sequence'];
            }

            if ($values) {
                $table->updateData($values, [$this->tableId => $invitee[$this->tableId]]);
            }
        }

        return $changes;
    }

    protected function deleteInvitee(array $invitee): void
    {
        $table = $this->getInvitedUsersTable();
        $search = ['record_id' => $this->getRecord(), 'user_id' => $invitee['user_id']];
        $db = $table->getDB();
        $result = $table->selectResult([], $search);

        while ($row = $db->fetchByAssoc($result)) {
            if (!empty($row['response_url_id'])) {
                Vtiger_ShortURL_Helper::getInstance($row['response_url_id'])->delete();
            }
        }

        // Legacy group + individual selections can have several rows for one user.
        $table->deleteData($search);
    }

    public function deleteUsers()
    {
        foreach ($this->getInvitees() as $invitee) {
            $this->deleteInvitee($invitee);
        }
    }

    // Compatibility with the explicit legacy Calendar import: no mail is sent.
    public function saveUsers()
    {
        $this->saveInvitees($this->getUsers());
    }

    public function sendInvitation()
    {
        Appointments_InvitationEmail_Model::getInstance($this)->send();
    }

    public function sendInvitations(array $changes): void
    {
        $email = Appointments_InvitationEmail_Model::getInstance($this);

        foreach ($changes as $type => $sequences) {
            $email->sendTo($type, $sequences);
        }
    }

    public function isOrganizer(int $userId): bool
    {
        return $userId > 0 && $userId === (int)$this->getRecordModel()->get('assigned_user_id');
    }

    public function isInvited(int $userId): bool
    {
        return isset($this->getInvitees($userId)[$userId]);
    }

    public function canRespond(int $userId): bool
    {
        return $this->isInvited($userId) && !$this->isOrganizer($userId);
    }

    public function isResponseStatus(string $status): bool
    {
        return in_array($status, [self::STATUS_ACCEPTED, self::STATUS_TENTATIVE, self::STATUS_DECLINED], true);
    }

    public function saveStatus(int $userId, string $status): void
    {
        if (!$this->isResponseStatus($status) || !$this->canRespond($userId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $this->getInvitedUsersTable()->updateData(
            ['status' => $status, 'status_time' => gmdate('Y-m-d H:i:s')],
            ['record_id' => $this->getRecord(), 'user_id' => $userId]
        );
    }

    public function saveTimeProposal(int $userId, string $text): void
    {
        $text = trim($text);

        if (!$this->canRespond($userId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if (!self::isTimeProposalValid($text)) {
            throw new Exception(vtranslate('LBL_INVITATION_PROPOSAL_INVALID', 'Appointments'));
        }

        $comment = Vtiger_Record_Model::getCleanInstance('ModComments');
        $comment->set('commentcontent', htmlspecialchars(mb_substr($text, 0, 1000, 'UTF-8'), ENT_QUOTES, 'UTF-8'));
        $comment->set('related_to', $this->getRecord());
        $comment->set('assigned_user_id', $userId);
        $comment->set('userid', $userId);
        $comment->set('creator', $userId);
        $comment->save();
    }

    public static function isTimeProposalValid(string $text): bool
    {
        return '' !== trim($text);
    }

    public function getResponseLinks(int $userId): array
    {
        $invitee = $this->getInvitees($userId)[$userId] ?? null;

        if (!$invitee || $this->isOrganizer($userId)) {
            return [];
        }

        $token = (string)($invitee['response_token'] ?? '');

        if ('' === $token) {
            $token = bin2hex(random_bytes(32));
            $this->getInvitedUsersTable()->updateData(['response_token' => $token], [$this->tableId => $invitee[$this->tableId]]);
        }

        $uid = (string)($invitee['response_url_id'] ?? '');

        if ('' === $uid) {
            $uid = Vtiger_ShortURL_Helper::generate([
                'handler_path' => 'modules/Appointments/handlers/InvitationResponse.php',
                'handler_class' => 'Appointments_InvitationResponse_Handler',
                'handler_function' => 'processResponse', 'onetime' => 0,
                'handler_data' => ['record' => $this->getRecord(), 'user' => $userId],
            ]);
            $this->getInvitedUsersTable()->updateData(['response_url_id' => $uid], [$this->tableId => $invitee[$this->tableId]]);
        }

        $links = [];

        foreach ([self::STATUS_ACCEPTED, self::STATUS_DECLINED, self::STATUS_TENTATIVE, 'Proposal'] as $answer) {
            $links[$answer] = Core_Utils_Helper::getSiteUrl('shorturl.php?' . http_build_query([
                'id' => $uid, 'token' => $token, 'answer' => $answer,
            ], '', '&', PHP_QUERY_RFC3986));
        }

        return $links;
    }

    public function isValidResponseToken(int $userId, string $token): bool
    {
        $invitee = $this->getInvitees($userId)[$userId] ?? [];
        $stored = (string)($invitee['response_token'] ?? '');

        if ('' === $stored || !hash_equals($stored, $token)) {
            return false;
        }

        $user = Users_Record_Model::getInstanceById($userId, 'Users');

        return 'Active' === $user->get('status') && !(int)$user->get('deleted');
    }

    public static function isActiveAppointment(int $recordId): bool
    {
        $table = Core_DatabaseData_Model::getTableInstance('vtiger_crmentity', 'crmid');

        return null !== $table->selectData(['crmid'], ['crmid' => $recordId, 'setype' => 'Appointments', 'deleted' => 0]);
    }

    public function getInvitationData(int $currentUserId): array
    {
        $labels = [self::STATUS_ACCEPTED => 'LBL_INVITATION_ACCEPTED', self::STATUS_TENTATIVE => 'LBL_INVITATION_TENTATIVE',
            self::STATUS_DECLINED => 'LBL_INVITATION_DECLINED', '' => 'LBL_INVITATION_PENDING'];
        $summary = array_fill_keys(array_keys($labels), 0);
        $invitees = $this->getInvitees();

        $participants = [];

        foreach ($invitees as $userId => $invitee) {
            $status = $invitee['status'] ?? '';

            if (!isset($labels[$status])) {
                $status = '';
            }

            ++$summary[$status];
            $participants[$userId] = [
                'label' => $labels[$status],
                'name' => decode_html((string)getUserFullName($userId)),
            ];
        }

        return [
            'record' => $this->getRecord(),
            'invitees' => $participants,
            'summary' => $summary,
            'labels' => $labels,
            'canRespond' => isset($invitees[$currentUserId]) && !$this->isOrganizer($currentUserId),
            'status' => $invitees[$currentUserId]['status'] ?? '',
        ];
    }
}
