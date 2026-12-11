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
 * Technical CRM user that portal calls run as. It is selected in Settings → Customer Portal and stored by
 * the CustomerPortal module (vtiger_customerportal_prefs, tabid 0, prefkey userid). An administrator is
 * refused: profiles and sharing do not apply to administrators, so they could not limit the portal.
 */
class Api_PortalUser_Model
{
    /**
     * Returns the technical user loaded for permission checks.
     *
     * @return Users Active non-administrator user
     * @throws Exception PORTAL_NOT_CONFIGURED when no user is set, or it is inactive or an administrator
     */
    public static function getUser(): Users
    {
        $settingsModel = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
        $userId = (int)$settingsModel->getCurrentPortalUser();

        if ($userId < 1 || empty(getUserName($userId))) {
            self::throwNotConfigured();
        }

        $user = CRMEntity::getInstance('Users');
        $user->retrieveCurrentUserInfoFromFile($userId);

        if ($user->column_fields['status'] !== 'Active' || $user->column_fields['is_admin'] === 'on') {
            self::throwNotConfigured();
        }

        return $user;
    }

    /**
     * Throws the error of a missing or invalid technical user.
     *
     * @return never
     * @throws Exception PORTAL_NOT_CONFIGURED
     */
    protected static function throwNotConfigured(): never
    {
        throw new Exception('The customer portal API user is not configured', Core_OperationError_Helper::PORTAL_NOT_CONFIGURED);
    }
}
