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
 * Approval requests are created by the approval process only: no add, quick create, import or duplicate.
 */
class Approvals_Module_Model extends Vtiger_Module_Model
{
    protected string $fontIcon = 'fa-solid fa-stamp';

    /** Module actions not available for requests: they come from the approval process only */
    public const DENIED_ACTIONS = ['CreateView', 'EditView', 'Save', 'Import', 'Merge', 'DuplicatesHandling'];

    /**
     * Requests are never created or edited by hand; only administrators delete them.
     *
     * @param string $actionName
     *
     * @return bool
     */
    public function isPermitted($actionName)
    {
        if (in_array($actionName, self::DENIED_ACTIONS, true)) {
            return false;
        }

        if ('Delete' === $actionName && !Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            return false;
        }

        return parent::isPermitted($actionName);
    }

    /**
     * The approval button of the approved record explains the restrictions of the approval process, so the record
     * action banner of the detail view leaves them out.
     *
     * @return bool
     */
    public function hasOwnRestrictionPanel(): bool
    {
        return true;
    }

    /**
     * Returns the list view buttons without "Add" and "Import"; requests come from the approval process.
     *
     * @return array
     */
    public function getModuleBasicLinks()
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function isQuickCreateSupported()
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function isCreateOptionAllowed()
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function isDuplicateOptionAllowed($action, $recordId)
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function getUtilityActionsNames()
    {
        return ['Export'];
    }

    /**
     * Adds the link to the approval rules to the list view settings menu of administrators.
     *
     * @return array
     */
    public function getSettingLinks()
    {
        $settingsLinks = parent::getSettingLinks();

        if (Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            $settingsLinks[] = [
                'linktype' => 'LISTVIEWSETTING',
                'linklabel' => 'LBL_APPROVAL_RULES',
                'linkurl' => 'index.php?module=Approvals&parent=Settings&view=Index',
                'linkicon' => '',
            ];
        }

        return $settingsLinks;
    }
}
