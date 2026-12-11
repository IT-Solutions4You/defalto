<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_InviteUsers_UIType extends Vtiger_Base_UIType
{
    /**
     * @return array
     */
    public function getAccessibleUsers(): array
    {
        return Appointments_InvitedUsers_Model::getAccessibleUsers();
    }

    public function getDBInsertValue($value): string
    {
        return is_array($value) ? implode(';', $value) : (string)$value;
    }

    /**
     * @param mixed      $value
     * @param int|bool   $record
     * @param int|object $recordInstance
     *
     * @return string
     */
    public function getDisplayValue($value, $record = false, $recordInstance = false)
    {
        if (empty($record)) {
            return '';
        }

        $invitedUsers = Appointments_InvitedUsers_Model::getInstance($record);
        $invitedUsers->retrieveUsers();

        return implode(', ', array_intersect_key($invitedUsers::getAccessibleUsers(), $invitedUsers->getUsersInfo()));
    }

    public function getInvitedUsers($record): array
    {
        if (empty($record)) {
            return [];
        }

        $invitedUsers = Appointments_InvitedUsers_Model::getInstance($record);
        $selected = $invitedUsers->getSelectedInviteeIds($invitedUsers->getRecordModel()->get('invite_users'));

        if (empty($selected)) {
            $invitedUsers->retrieveUsers();

            return $invitedUsers->getUsers();
        }

        return array_map('intval', $selected);
    }

    public function getInvitationData(int $record): array
    {
        return Appointments_InvitedUsers_Model::getInstance($record)->getInvitationData((int)Users_Record_Model::getCurrentUserModel()->getId());
    }

    public function getDetailViewTemplateName()
    {
        return 'uitypes/InviteUsersDetailView.tpl';
    }

    /**
     * @return string
     */
    public function getTemplateName(): string
    {
        return 'uitypes/InviteUsers.tpl';
    }
}
