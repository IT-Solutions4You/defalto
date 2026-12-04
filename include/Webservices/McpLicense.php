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
 * Webservice operation `its4you_mcp_license`: membership license data for the ITS4You AI Connector (MCP) server.
 * The CRM does not decide about the license. The MCP server verifies the returned key on the Defalto license API
 * for the CRM address it is connected to, so a changed response cannot unlock paid features.
 *
 * @param Users $user Session user.
 * @return array{site_url: string, installer: bool, keys: string[], local: array|null}
 */
function vtws_its4you_mcp_license($user)
{
    return Installer_License_Model::getMcpLicenseInfo();
}
