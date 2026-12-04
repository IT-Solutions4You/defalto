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
 * Creates (or reuses) the technical portal user with its role and profile and selects it for the customer portal.
 */
class Settings_CustomerPortal_CreatePortalUser_Action extends Settings_Vtiger_Index_Action
{
    /**
     * Creates the portal user and answers with its id and name.
     *
     * @param Vtiger_Request $request Request
     * @return void
     * @throws Exception When the user cannot be created
     */
    public function process(Vtiger_Request $request)
    {
        $userId = Settings_CustomerPortal_PortalUser_Model::createPortalUser();
        $response = new Vtiger_Response();
        $response->setResult([
            'id' => $userId,
            'name' => Settings_CustomerPortal_PortalUser_Model::getCandidates()[$userId] ?? '',
        ]);
        $response->emit();
    }

    /**
     * Accepts only POST requests with a valid CSRF token.
     *
     * @param Vtiger_Request $request Request
     * @return bool
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
