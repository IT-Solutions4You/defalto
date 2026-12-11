<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_UsersGroups_Model extends Vtiger_Base_Model
{
    protected static array $ownerAvatars = [];

    /**
     * @return array
     */
    public function getAll(): array
    {
        $usersAndGroups = [];
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $users = (array)$currentUser->getAccessibleUsers();

        foreach ($users as $userId => $userName) {
            if (empty($userName)) {
                continue;
            }

            $userName = decode_html($userName);
            $usersAndGroups['Users'][$userName] = $userName;
        }

        $groups = (array)$currentUser->getAccessibleGroups();

        foreach ($groups as $groupId => $groupName) {
            if (empty($groupName)) {
                continue;
            }

            $groupName = decode_html($groupName);
            $usersAndGroups['Groups'][$groupName] = $groupName;
            $usersAndGroups['UsersByGroups'][$groupName] = vtranslate('LBL_USERS_BY_GROUP', 'Appointments') . $groupName;
        }

        return array_filter($usersAndGroups);
    }

    /**
     * @param string $value
     *
     * @return string
     */
    public static function getBackground(string $value): string
    {
        $code = dechex(crc32($value));
        $color = substr($code, 0, 6);

        return '#' . $color;
    }

    /**
     * @return array|mixed
     */
    public function getGroupSelected()
    {
        $values = [];

        if (!empty($_SESSION['users_groups_selected'])) {
            $values = $_SESSION['users_groups_selected'];
        } else {
            $values = $this->getDefaultViewSelected();
        }

        if ($this->hasUnavailableSelectedTeam($values)) {
            return [];
        }

        return $values;
    }

    public function getDefaultViewSelected(): array
    {
        $defaultView = Appointments_Module_Model::getUserDefaultView();

        if (Appointments_Module_Model::DEFAULT_VIEW_SHARED_CALENDAR === $defaultView) {
            return $this->getUsersSelected();
        }

        if (Appointments_Module_Model::DEFAULT_VIEW_TEAM_CALENDAR === $defaultView) {
            $tabs = $this->getTabs();
            $firstTab = reset($tabs);

            return $firstTab ? $firstTab['values'] : [];
        }

        return [];
    }

    public function isSharedDefaultViewSelected(): bool
    {
        return empty($_SESSION['users_groups_selected'])
            && Appointments_Module_Model::DEFAULT_VIEW_SHARED_CALENDAR === Appointments_Module_Model::getUserDefaultView();
    }

    protected function hasUnavailableSelectedTeam(array $values): bool
    {
        $selectedTeam = $values[0] ?? '';

        if (!str_starts_with($selectedTeam, 'Groups::::')) {
            return false;
        }

        foreach ($this->getTabs() as $tab) {
            if ($selectedTeam === 'Groups::::' . $tab['name']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array
     */
    public function getInfo(): array
    {
        $images = [];

        $currentUser = Users_Record_Model::getCurrentUserModel();
        $users = (array)$currentUser->getAccessibleUsers();

        foreach ($users as $userId => $userName) {
            if (empty($userName)) {
                continue;
            }

            $userName = decode_html($userName);
            $recordModel = Users_Record_Model::getInstanceById($userId, 'Users');
            $imageDetails = $recordModel->getImageDetails();
            $userBackground = self::getBackground($userId);
            $id = 'Users::::' . $userName;
            $images[$id][$userId] = [
                'id' => $id,
                'name' => $userName,
                'icon' => 'fa fa-user',
                'image' => $imageDetails[0]['url'],
                'label' => self::getInitials($userName),
                'background' => $userBackground,
                'border' => $userBackground,
                'color' => Settings_Picklist_Module_Model::getTextColor($userBackground),
            ];
        }

        $groups = (array)$currentUser->getAccessibleGroups();

        foreach ($groups as $groupId => $groupName) {
            if (empty($groupName)) {
                continue;
            }

            $groupName = decode_html($groupName);
            $groupBackground = self::getBackground($groupId);
            $id = 'Groups::::' . $groupName;
            $images[$id][$groupId] = [
                'id' => $id,
                'name' => $groupName,
                'icon' => 'fa-solid fa-people-group',
                'label' => self::getInitials($groupName),
                'background' => $groupBackground,
                'border' => $groupBackground,
                'color' => Settings_Picklist_Module_Model::getTextColor($groupBackground),
            ];
            $id = 'UsersByGroups::::' . $groupName;
            $images[$id][$groupId] = [
                'id' => $id,
                'name' => vtranslate('Users by', 'Appointments') . ' ' . $groupName,
                'icon' => 'fa-solid fa-people-group',
                'label' => self::getInitials($groupName),
                'background' => $groupBackground,
                'border' => $groupBackground,
                'color' => Settings_Picklist_Module_Model::getTextColor($groupBackground),
            ];
        }

        return $images;
    }

    /**
     * @return self
     */
    public static function getInstance()
    {
        return new self();
    }

    public static function getInitials(string $name): string
    {
        $name = trim($name);
        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(count($words) > 1 ? mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1) : mb_substr($name, 0, 2));
    }

    public static function getOwnerAvatar(int $ownerId): array
    {
        if ($ownerId <= 0) {
            return [];
        }

        if (isset(self::$ownerAvatars[$ownerId])) {
            return self::$ownerAvatars[$ownerId];
        }

        $isUser = 'User' === Vtiger_Owner_UIType::getOwnerType($ownerId);
        $image = '';

        if ($isUser) {
            $user = Users_Record_Model::getInstanceById($ownerId, 'Users');
            $name = decode_html($user->getName());
            $images = $user->getImageDetails();
            $image = $images[0]['url'] ?? '';
        } else {
            $name = decode_html((string)getOwnerName($ownerId));
        }

        return self::$ownerAvatars[$ownerId] = [
            'name' => $name,
            'image' => $image,
            'label' => self::getInitials($name),
            'icon' => $isUser ? 'fa fa-user' : 'fa-solid fa-people-group',
        ];
    }

    /**
     * @return array
     */
    public function getTabs()
    {
        $userRecord = Users_Record_Model::getCurrentUserModel();
        $userId = $userRecord->getId();
        $groups = Appointments_Groups_Model::getInstance();
        $tabs = [];

        foreach ($userRecord->getAccessibleGroups() as $groupId => $groupName) {
            $groupName = decode_html($groupName);
            $groupUsers = $groups->getUsersList($groupId);
            $groupWithUsers = [];

            if (empty($groupUsers[$userId]) && !$this->isAllCalendarsVisible()) {
                continue;
            }

            $groupWithUsers[] = 'Groups::::' . $groupName;

            foreach ($groupUsers as $groupUser) {
                $groupWithUsers[] = 'Users::::' . decode_html($groupUser->getName());
            }

            $tabs['Groups::::' . $groupId] = [
                'id' => $groupId,
                'name' => $groupName,
                'values' => $groupWithUsers,
            ];
        }

        return $tabs;
    }

    /**
     * @return array
     */
    public function getUserSelected()
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        return [
            'Users::::' . $currentUser->getName(),
        ];
    }

    /**
     * @return array
     */
    public function getUsersSelected()
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $values = [];

        if ($this->isAllCalendarsVisible()) {
            foreach (['Users' => $currentUser->getAccessibleUsers(), 'Groups' => $currentUser->getAccessibleGroups()] as $type => $names) {
                $names = array_map('decode_html', array_filter((array)$names));
                $this->sortNames($names);

                foreach ($names as $name) {
                    $values[] = $type . '::::' . $name;
                }
            }

            return $values;
        }

        foreach (getRoleAndSubordinateUsers($currentUser->get('roleid')) as $userId => $userName) {
            $userRecord = Users_Record_Model::getInstanceById($userId, 'Users');
            $values[] = 'Users::::' . decode_html($userRecord->getName());
        }

        return $values;
    }

    protected function sortNames(array &$names): void
    {
        if (class_exists('Collator')) {
            (new Collator((string)vglobal('default_language')))->sort($names);

            return;
        }

        natcasesort($names);
    }

    /**
     * Administrators and profiles with global view or edit permission can select all accessible calendars.
     */
    public function isAllCalendarsVisible(): bool
    {
        return (bool)Users_Privileges_Model::getCurrentUserPrivilegesModel()->hasGlobalReadPermission();
    }
}
