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
 * Webservice operation `membership_license`: membership license data for trusted external services
 * such as the ITS4You AI Connector (MCP) server or a portal. The CRM does not decide about paid features:
 * the external service verifies the returned key on the Defalto license API for the CRM address it is connected to,
 * so a changed response cannot unlock anything.
 *
 * @param Users $user Session user.
 * @return array{site_url: string, installer: bool, keys: string[], local: array|null}
 */
function vtws_membership_license($user)
{
    return Installer_License_Model::getMembershipLicenseInfo();
}
