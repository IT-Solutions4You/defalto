<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_SharingUsers_Model extends Vtiger_Base_Model
{
    /**
     * @var PearDatabase
     */
    public PearDatabase $adb;
    /**
     * @var string
     */
    public string $table = 'its4you_sharing_users';

    /**
     * @param int $recordId
     *
     * @return self
     */
    public static function getInstance(int $recordId): self
    {
        $instance = new self();
        $instance->adb = PearDatabase::getInstance();
        $instance->set('record_id', $recordId);

        return $instance;
    }

    public function saveInvitationShares(array $invitees, array $invitationChanges): void
    {
        $invitationType = Core_SharingRecord_Model::INVITATION_READ;
        $query = sprintf('SELECT userid, type FROM %s WHERE crmid = ? AND type IN (1, ?)', $this->table);
        $result = $this->adb->pquery($query, [$this->get('record_id'), $invitationType]);
        $usersByType = [1 => [], $invitationType => []];

        while ($row = $this->adb->fetchByAssoc($result)) {
            $usersByType[$row['type']][] = (int)$row['userid'];
        }

        $invitationUsers = $usersByType[$invitationType];
        $this->deleteShares(array_diff($invitationUsers, $invitees), $invitationType);

        // Legacy invitation grants used the same read type as manual sharing.
        $legacyRemoved = array_diff(array_keys($invitationChanges['removed']), $invitationUsers);
        $this->deleteShares($legacyRemoved, 1);
        $legacyInvitees = array_diff($usersByType[1], array_keys($invitationChanges['new']));
        $query = sprintf('INSERT INTO %s (crmid, userid, type) VALUES (?, ?, ?)', $this->table);

        foreach (array_diff($invitees, $invitationUsers, $legacyInvitees) as $userId) {
            $this->adb->pquery($query, [$this->get('record_id'), $userId, $invitationType]);
        }
    }

    protected function deleteShares(array $userIds, int $type): void
    {
        if ($userIds) {
            $query = sprintf('DELETE FROM %s WHERE crmid = ? AND type = ? AND userid IN (%s)', $this->table, generateQuestionMarks($userIds));
            $this->adb->pquery($query, [$this->get('record_id'), $type, ...array_values($userIds)]);
        }
    }

    public function updateShared(): void
    {
        $conditions = [];

        foreach ([
            $this->table,
            'its4you_sharing_groups',
            'its4you_sharing_roles',
            'its4you_sharing_rolessubroles',
            'its4you_sharing_multicompany',
        ] as $table) {
            if (Vtiger_Utils::CheckTable($table)) {
                $conditions[] = sprintf('EXISTS (SELECT 1 FROM %s WHERE crmid = vtiger_crmentity.crmid)', $table);
            }
        }

        // Private lists honor record shares only when the entity is marked as shared.
        $isShared = $conditions ? '(' . implode(' OR ', $conditions) . ')' : '0';
        $this->adb->pquery('UPDATE vtiger_crmentity SET isshared = ' . $isShared . ' WHERE crmid = ?', [$this->get('record_id')]);
    }
}
