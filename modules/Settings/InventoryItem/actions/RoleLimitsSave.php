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
 * Saves the tab "Role limits": `limits` (JSON {roleid: {own_mode, own_plus, approve_mode, approve_plus}}) replaces the
 * settings of all roles; a role that is not sent inherits from its parent role. Invalid values change nothing.
 */
class Settings_InventoryItem_RoleLimitsSave_Action extends Settings_Vtiger_Index_Action
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request): void
    {
        $limits = $request->get('limits');

        if (!Settings_InventoryItem_RoleLimits_View::isAvailable() || !is_array($limits)) {
            throw new Exception(vtranslate('LBL_DISCOUNT_INVALID_REQUEST', $request->getModule(false)));
        }

        Approvals_RoleLimit_Model::getInstance()->saveLimits($limits);

        $response = new Vtiger_Response();
        $response->setResult(true);
        $response->emit();
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
