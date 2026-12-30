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
 * Webservice operation `assignable_owners`: active users and groups the session user may set as the owner
 * ("Assigned To") of records of the module.
 *
 * @param string $module Module name.
 * @param Users $user Session user.
 * @return array{owners: array}
 * @throws Exception When the module is unknown or the user may not create or edit its records.
 */
function vtws_assignable_owners($module, $user)
{
    return ['owners' => Core_WebserviceOwner_Model::getInstance($user)->getOwners((string)$module)];
}
