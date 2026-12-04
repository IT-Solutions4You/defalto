<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_AssigneeGroup_Model extends Vtiger_Base_Model
{
    public function checkContext(string $moduleName, string $fieldName, int $recordId): void
    {
        $module = Vtiger_Module_Model::getInstance($moduleName);
        $field = $module ? $module->getField($fieldName) : null;

        if (!$this->isOwnerFieldEditable($module, $field)
            || !Users_Privileges_Model::isPermitted($moduleName, $recordId ? 'EditView' : 'CreateView', $recordId ?: false)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if ($recordId && !$this->isRecordFieldEditable($moduleName, $fieldName, $recordId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }
    }

    protected function isOwnerFieldEditable($module, $field): bool
    {
        return $module && $module->isActive() && $field && (int)$field->get('uitype') === 53 && $field->isEditable();
    }

    protected function isRecordFieldEditable(string $moduleName, string $fieldName, int $recordId): bool
    {
        return isRecordExists($recordId) && Vtiger_Functions::getCRMRecordType($recordId) === $moduleName
            && !Core_Readonly_Model::isReadonly($moduleName, $recordId)
            && Core_RecordActionPermission_Model::getInstance()->getDenyReason(
                $recordId, Core_RecordActionPermission_Model::ACTION_FIELD_EDIT, $fieldName
            ) === null;
    }

    public function getMembers(string $moduleName): array
    {
        $user = Users_Record_Model::getCurrentUserModel();
        $members = ['Users' => []];
        $activeUserIds = array_fill_keys($user->getActiveUserIds(), true);

        foreach ($user->getAccessibleUsersForModule($moduleName) as $id => $label) {
            if (isset($activeUserIds[$id])) {
                $members['Users']['Users:' . $id] = decode_html($label);
            }
        }

        if ($user->isAdminUser()) {
            foreach (Settings_Roles_Record_Model::getAll() as $id => $role) {
                $members['Roles']['Roles:' . $id] = decode_html($role->getName());
                $members['RoleAndSubordinates']['RoleAndSubordinates:' . $id] = decode_html($role->getName());
            }
        }

        return $members;
    }

    public function isValidName(mixed $name): bool
    {
        if (!is_string($name)) {
            return false;
        }

        $name = $this->getNormalizedName($name);

        return $name !== '' && mb_strlen($name) <= 100 && !preg_match('/[<>"\x00-\x1f,]/u', $name);
    }

    protected function getNormalizedName(string $name): string
    {
        // Legacy owner labels decode entities, so validate the final plain-text name.
        do {
            $previous = $name;
            $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } while ($name !== $previous);

        return trim($name);
    }

    public function createGroup(string $moduleName, mixed $name, mixed $description, mixed $selectedMembers): array
    {
        if (!$this->isValidName($name)) {
            throw new Exception(vtranslate('LBL_ASSIGNEE_GROUP_INVALID_NAME', 'Core'));
        }

        $name = $this->getNormalizedName($name);

        if (!is_string($description)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if (Settings_Groups_Record_Model::getInstanceByName($name)) {
            throw new Exception(vtranslate('LBL_DUPLICATES_EXIST', 'Settings:Groups'));
        }

        if (!is_array($selectedMembers) || !$selectedMembers) {
            throw new Exception(vtranslate('LBL_ASSIGNEE_GROUP_MEMBERS_REQUIRED', 'Core'));
        }

        $allowed = [];

        foreach ($this->getMembers($moduleName) as $members) {
            $allowed += $members;
        }

        foreach ($selectedMembers as $member) {
            if (!is_string($member) || !isset($allowed[$member])) {
                throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
            }
        }

        $user = Users_Record_Model::getCurrentUserModel();

        // Keep the new group assignable to its creator in private modules.
        if (!$user->isAdminUser()) {
            $selectedMembers[] = 'Users:' . $user->getId();
        }

        $group = new Settings_Groups_Record_Model();
        $group->set('groupname', $name);
        $group->set('description', $description);
        $group->set('group_members', array_values(array_unique($selectedMembers)));
        $group->save();

        return ['id' => $group->getId(), 'name' => $name, 'message' => vtranslate('LBL_ASSIGNEE_GROUP_CREATED', 'Core')];
    }
}
