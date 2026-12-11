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
 * Window of the portal invitation (More menu of the contact detail): the language of the e-mail, preselected with the
 * language of the current user. Sending is done by Contacts_PortalInvitation_Action.
 */
class Contacts_PortalInvitation_View extends Core_Controller_View
{
    /**
     * Requires editing the contact, like sending the invitation.
     *
     * @param Vtiger_Request $request Request with record
     * @return array Permission checks
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView', 'record_parameter' => 'record'];

        return $permissions;
    }

    /**
     * Sends no page header.
     *
     * @param Vtiger_Request $request Request
     * @param bool           $display Ignored
     * @return void
     */
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
    }

    /**
     * Renders the window.
     *
     * @param Vtiger_Request $request Request with record
     * @return void
     */
    public function process(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $this->getViewer($request)
            ->assign('MODULE', $moduleName)
            ->assign('RECORD_ID', (int)$request->get('record'))
            ->assign('LANGUAGES', Vtiger_Language_Handler::getAllLanguages())
            ->assign('SELECTED_LANGUAGE', Vtiger_Language_Handler::getLanguage())
            ->view('PortalInvitation.tpl', $moduleName);
    }

    /**
     * Sends no page footer.
     *
     * @param Vtiger_Request $request Request
     * @return void
     */
    public function postProcess(Vtiger_Request $request): void
    {
    }
}
