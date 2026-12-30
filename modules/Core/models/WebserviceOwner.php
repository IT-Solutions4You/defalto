<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

require_once 'include/Webservices/WebServiceError.php';
require_once 'include/Webservices/WebServiceErrorCode.php';

/**
 * Lists the record owners the session user may choose. Keep the list in step with
 * VtigerCRMObjectMeta::hasOwnerAssignPrivilege(), which checks the owner when a record is saved.
 */
class Core_WebserviceOwner_Model
{
    protected Users $user;

    /**
     * @param Users $user Session user.
     */
    public function __construct(Users $user)
    {
        $this->user = $user;
    }

    /**
     * Returns the model for the session user.
     *
     * @param Users $user Session user.
     * @return self
     */
    public static function getInstance(Users $user): self
    {
        return new self($user);
    }

    /**
     * Returns the active users and the groups the session user may assign records of the module to.
     *
     * @param string $moduleName Module name.
     * @return array list of ['id' => string webservice id, 'name' => string, 'type' => 'user'|'group']
     * @throws WebServiceException INVALID_PARAMETER for an unknown module, ACCESS_DENIED without create and edit permission.
     */
    public function getOwners(string $moduleName): array
    {
        $this->checkModule($moduleName);

        $userModel = Users_Record_Model::getInstanceFromUserObject($this->user);

        // Administrators may assign to every active user, whatever their role allows in the "Assigned To" field.
        $users = is_admin($this->user)
            ? (array)$userModel->getAccessibleUsers('Public', $moduleName)
            : (array)$userModel->getAccessibleUsersForModule($moduleName);
        $userId = (int)$this->user->id;

        if (!isset($users[$userId])) {
            $users[$userId] = Users_Record_Model::getInstanceById($userId, 'Users')->getDisplayName();
        }

        return array_merge(
            $this->getItems('Users', 'user', $users),
            $this->getItems('Groups', 'group', (array)$userModel->getAccessibleGroupForModule($moduleName))
        );
    }

    /**
     * Checks that the module has records the session user may create or edit.
     *
     * @param string $moduleName Module name.
     * @return void
     * @throws WebServiceException INVALID_PARAMETER for an unknown module, ACCESS_DENIED without create and edit permission.
     */
    protected function checkModule(string $moduleName): void
    {
        $moduleModel = '' === $moduleName ? false : Vtiger_Module_Model::getInstance($moduleName);

        if (!$moduleModel || $moduleName !== $moduleModel->getName() || !$moduleModel->isEntityModule() || !vtlib_isModuleActive($moduleName)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Unknown module.');
        }

        if (!Users_Privileges_Model::isPermitted($moduleName, 'CreateView') && !Users_Privileges_Model::isPermitted($moduleName, 'EditView')) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'You are not allowed to create or edit records of this module.');
        }
    }

    /**
     * Converts CRM ids and names to the items of the operation.
     *
     * @param string $entityName Webservice entity: Users or Groups.
     * @param string $type Item type: user or group.
     * @param array $names CRM id => name.
     * @return array
     */
    protected function getItems(string $entityName, string $type, array $names): array
    {
        $items = [];

        foreach ($names as $id => $name) {
            if (empty($id)) {
                continue;
            }

            $items[] = [
                'id' => Core_Webservice_Helper::getWebserviceId($entityName, (int)$id),
                'name' => decode_html((string)$name),
                'type' => $type,
            ];
        }

        return $items;
    }
}
