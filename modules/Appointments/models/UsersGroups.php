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
    private const SELECTION_MODES = ['my', 'shared', 'teams', 'custom'];

    protected static array $ownerAvatars = [];
    protected ?array $tabs = null;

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

            $usersAndGroups['Users'][$userId] = decode_html($userName);
        }

        $groups = (array)$currentUser->getAccessibleGroups();

        foreach ($groups as $groupId => $groupName) {
            if (empty($groupName)) {
                continue;
            }

            $groupName = decode_html($groupName);
            $usersAndGroups['Groups'][$groupId] = $groupName;
            $usersAndGroups['UsersByGroups'][$groupId] = vtranslate('LBL_USERS_BY_GROUP', 'Appointments') . $groupName;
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

    public function getGroupSelected(): array
    {
        return $this->getSelection()['values'];
    }

    public function getSelection(): array
    {
        $values = $this->getSavedSelection();

        if ($values) {
            $mode = $this->getSelectedTab();

            if ('shared' === $mode) {
                $values = $this->getUsersSelected();
            } elseif ('teams' === $mode) {
                $values = $this->getTeamsSelected($values);
                $mode = $values ? 'teams' : 'my';
            } elseif ('' === $mode) {
                // A legacy selection may be a custom list. Keep its saved owners.
                $mode = $this->getModeForLegacySelection($values);
            }
        } else {
            $values = $this->getDefaultViewSelected();
            $mode = match (Appointments_Module_Model::getUserDefaultView()) {
                Appointments_Module_Model::DEFAULT_VIEW_SHARED_CALENDAR => 'shared',
                Appointments_Module_Model::DEFAULT_VIEW_TEAM_CALENDAR => $values ? 'teams' : 'my',
                default => 'my',
            };
        }

        return ['mode' => $mode, 'values' => $values];
    }

    public function getSelectedTab(): string
    {
        $mode = $_SESSION['users_groups_mode'] ?? null;

        return in_array($mode, self::SELECTION_MODES, true) ? $mode : '';
    }

    public function getTeamsSelected(array $values): array
    {
        $tabs = $this->getTabs();
        $selectedTabs = array_intersect_key($tabs, array_flip($values));
        $selected = [];

        foreach ($selectedTabs ?: $tabs as $tab) {
            $selected = array_merge($selected, $tab['values']);
        }

        return array_values(array_unique($selected));
    }

    public function getRequestedSelection(array $values): array
    {
        return $this->getIdValues($values) ?: ($this->getGroupSelected() ?: $this->getUserSelected());
    }

    public function saveRequestedSelection(array $values, mixed $mode): void
    {
        $values = $this->getIdValues($values);

        if (!$values) {
            throw new Exception(vtranslate('LBL_INVALID_FILTER', 'Core'));
        }

        $_SESSION['users_groups_selected'] = $values;
        $_SESSION['users_groups_mode'] = in_array($mode, self::SELECTION_MODES, true)
            ? $mode
            : $this->getModeForLegacySelection($values);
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

    protected function getSavedSelection(): array
    {
        return $this->getIdValues((array)($_SESSION['users_groups_selected'] ?? []));
    }

    protected function getModeForLegacySelection(array $values): string
    {
        return $this->isCurrentUserOnly($values) ? 'my' : 'custom';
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
            $id = 'Users::::' . $userId;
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
            $id = 'Groups::::' . $groupId;
            $images[$id][$groupId] = [
                'id' => $id,
                'name' => $groupName,
                'icon' => 'fa-solid fa-people-group',
                'label' => self::getInitials($groupName),
                'background' => $groupBackground,
                'border' => $groupBackground,
                'color' => Settings_Picklist_Module_Model::getTextColor($groupBackground),
            ];
            $id = 'UsersByGroups::::' . $groupId;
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
            'id' => ($isUser ? 'Users' : 'Groups') . '::::' . $ownerId,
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
        if (null !== $this->tabs) {
            return $this->tabs;
        }

        $userRecord = Users_Record_Model::getCurrentUserModel();
        $userId = $userRecord->getId();
        $groups = Appointments_Groups_Model::getInstance();
        $tabs = [];

        foreach ($userRecord->getAccessibleGroups() as $groupId => $groupName) {
            $groupName = decode_html($groupName);
            $groupUserIds = $groups->getCalendarUserIds((int)$groupId);

            if (!in_array((int)$userId, $groupUserIds, true) && !$this->isAllCalendarsVisible()) {
                continue;
            }

            $teamValue = 'Groups::::' . $groupId;
            $groupWithUsers = [$teamValue];

            foreach ($groupUserIds as $groupUserId) {
                $groupWithUsers[] = 'Users::::' . $groupUserId;
            }

            $tabs[$teamValue] = [
                'id' => $groupId,
                'name' => $groupName,
                'values' => $groupWithUsers,
            ];
        }

        return $this->tabs = $tabs;
    }

    /**
     * @return array
     */
    public function getUserSelected()
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        return [
            'Users::::' . $currentUser->getId(),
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

                foreach (array_keys($names) as $id) {
                    $values[] = $type . '::::' . $id;
                }
            }

            return $values;
        }

        foreach (array_keys(getRoleAndSubordinateUsers($currentUser->get('roleid'))) as $userId) {
            $values[] = 'Users::::' . $userId;
        }

        return $values;
    }

    public function getOwnerIds(array $values): array
    {
        $ownerIds = [];
        $groups = Appointments_Groups_Model::getInstance();

        foreach (array_unique($this->getIdValues($values)) as $value) {
            [$type, $id] = explode('::::', $value);

            if ('UsersByGroups' === $type) {
                $ownerIds = array_merge($ownerIds, $groups->getCalendarUserIds((int)$id));
            } else {
                $ownerIds[] = (int)$id;
            }
        }

        return array_values(array_unique(array_map('intval', $ownerIds)));
    }

    public function isCurrentUserOnly(array $values): bool
    {
        return 1 === count($values) && $this->getUserSelected()[0] === reset($values);
    }

    public function isIdValue(mixed $value): bool
    {
        return is_string($value)
            && 1 === preg_match('/^(Users|Groups|UsersByGroups)::::[1-9][0-9]*$/D', $value)
            && false !== filter_var(explode('::::', $value)[1], FILTER_VALIDATE_INT);
    }

    protected function getIdValues(array $values): array
    {
        return array_values(array_filter($values, [$this, 'isIdValue']));
    }

    protected function sortNames(array &$names): void
    {
        if (class_exists('Collator')) {
            (new Collator((string)vglobal('default_language')))->asort($names);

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
