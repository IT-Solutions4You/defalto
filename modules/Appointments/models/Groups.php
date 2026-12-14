<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_Groups_Model extends Vtiger_Base_Model
{
    /**
     * @return self
     */
    public static function getInstance()
    {
        return new self();
    }

    /**
     * @param $groupId
     *
     * @return array
     */
    public function getUsersList($groupId)
    {
        $visitedGroups = $usersList = [];
        $userIds = $this->retrieveGroupUserIds($groupId, $visitedGroups, false);

        foreach (array_keys($userIds) as $userId) {
            $usersList[$userId] = Users_Record_Model::getInstanceById($userId, 'Users');
        }

        return $usersList;
    }

    public function getCalendarUserIds(int $groupId): array
    {
        $visitedGroups = [];

        return array_keys($this->retrieveGroupUserIds($groupId, $visitedGroups, true));
    }

    protected function retrieveGroupUserIds($groupId, array &$visitedGroups, bool $includeNestedMemberships, bool $directUsersOnly = false): array
    {
        if (isset($visitedGroups[$groupId])) {
            return [];
        }

        $visitedGroups[$groupId] = true;
        $group = Settings_Groups_Record_Model::getInstance($groupId);

        if (!$group) {
            return [];
        }

        $members = $group->getMembers();
        $userIds = [];

        foreach ($members['Users'] as $member) {
            $userIds[$member->get('userId')] = true;
        }

        if ($directUsersOnly) {
            return $userIds;
        }

        foreach ($members['Groups'] as $member) {
            // Invitations include only direct users of child groups.
            $userIds += $this->retrieveGroupUserIds($member->get('groupId'), $visitedGroups, $includeNestedMemberships, !$includeNestedMemberships);
        }

        foreach ($members['Roles'] as $member) {
            $userIds += getRoleUsers($member->get('roleId'));
        }

        foreach ($members['RoleAndSubordinates'] as $member) {
            $roleId = $member->get('roleId');
            $userIds += getRoleUsers($roleId);

            foreach (getRoleSubordinates($roleId) as $subordinateRole) {
                $userIds += getRoleUsers($subordinateRole);
            }
        }

        return $userIds;
    }
}
