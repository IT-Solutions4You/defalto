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
 * Webservice operation `user_profile`: the profile of the session user (name, e-mail, language, time zone,
 * administrator flag). The standard `retrieve` of the own Users record needs access to the Users module,
 * which regular users do not have, so external services such as the ITS4You AI Connector (MCP) server
 * could not read the user's time zone. Returns only the session user, never another user.
 *
 * @param Users $user Session user.
 * @return array{id: string, user_name: string, first_name: string, last_name: string, email1: string, language: string, time_zone: string, is_admin: string}
 */
function vtws_user_profile($user)
{
    // The session user object of webservice requests has no column_fields, so read the saved profile.
    $userModel = Users_Record_Model::getInstanceById((int)$user->id, 'Users');
    $value = static fn(string $field): string => decode_html((string)$userModel->get($field));

    return [
        'id' => vtws_getWebserviceEntityId('Users', $user->id),
        'user_name' => $value('user_name'),
        'first_name' => $value('first_name'),
        'last_name' => $value('last_name'),
        'email1' => $value('email1'),
        'language' => $value('language'),
        'time_zone' => $value('time_zone'),
        'is_admin' => is_admin($user) ? 'on' : 'off',
    ];
}
