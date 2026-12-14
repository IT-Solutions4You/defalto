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
 * Tab "Role limits" (discount limits of the roles of Approvals_RoleLimit_Model). Rendered inside Index.tpl and again by
 * ajax after a save. Available only when the Approvals module is active.
 */
class Settings_InventoryItem_RoleLimits_View extends Settings_Vtiger_IndexAjax_View
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $qualifiedName = $request->getModule(false);
        $viewer = $this->getViewer($request);
        $viewer->assign('QUALIFIED_MODULE', $qualifiedName);
        self::assignRoleLimits($viewer);

        $viewer->view('RoleLimits.tpl', $qualifiedName);
    }

    /**
     * @return bool the role limits are used: the Approvals module is active
     */
    public static function isAvailable(): bool
    {
        return (bool)vtlib_isModuleActive('Approvals');
    }

    /**
     * Assigns ROLE_LIMITS_AVAILABLE and ROLE_LIMITS (rows of Approvals_RoleLimit_Model::getRoleTree()) with the modes.
     *
     * @param Vtiger_Viewer $viewer
     *
     * @return void
     */
    public static function assignRoleLimits(Vtiger_Viewer $viewer): void
    {
        $isAvailable = self::isAvailable();
        $viewer->assign('ROLE_LIMITS_AVAILABLE', $isAvailable);
        $viewer->assign('ROLE_LIMITS', $isAvailable ? Approvals_RoleLimit_Model::getInstance()->getRoleTree() : []);
        $viewer->assign('ROLE_OWN_MODES', [
            Approvals_RoleLimit_Model::OWN_NONE => 'LBL_ROLE_OWN_NONE',
            Approvals_RoleLimit_Model::OWN_MATRIX => 'LBL_ROLE_OWN_MATRIX',
            Approvals_RoleLimit_Model::OWN_MATRIX_PLUS => 'LBL_ROLE_OWN_MATRIX_PLUS',
        ]);
        $viewer->assign('ROLE_APPROVE_MODES', [
            Approvals_RoleLimit_Model::APPROVE_NO => 'LBL_ROLE_APPROVE_NO',
            Approvals_RoleLimit_Model::APPROVE_MATRIX_PLUS => 'LBL_ROLE_APPROVE_MATRIX_PLUS',
            Approvals_RoleLimit_Model::APPROVE_UNLIMITED => 'LBL_ROLE_APPROVE_UNLIMITED',
        ]);
    }
}
