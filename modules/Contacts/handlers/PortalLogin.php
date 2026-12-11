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
 * Refuses saving a contact that would share its portal e-mail with another contact with portal access
 * (Contacts_PortalInfo_Model::checkLoginCollision()). It runs before every save, so the edit form, quick and mass
 * edit, import, workflows and the web services are checked alike.
 */
class Contacts_PortalLogin_Handler extends VTEventHandler
{
    /**
     * Checks the portal e-mail of a contact before it is saved.
     *
     * @param string       $name Event name
     * @param VTEntityData $data Saved record
     * @return void
     * @throws Exception When another contact already has portal access with the e-mail
     */
    public function handleEvent($name, $data)
    {
        if ($name !== 'vtiger.entity.beforesave' || $data->getModuleName() !== 'Contacts') {
            return;
        }

        Contacts_PortalInfo_Model::getInstance()->checkLoginCollision(
            $data->isNew() ? 0 : (int)$data->getId(),
            (string)$data->get('email'),
            $data->get('portal')
        );
    }
}
