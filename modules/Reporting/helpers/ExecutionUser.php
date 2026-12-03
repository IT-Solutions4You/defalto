<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Restores execution identity on normal completion and exception stack unwinding. */
class Reporting_ExecutionUser_Helper
{
    private mixed $previousUser;
    private mixed $previousLanguage;

    public function __construct(int $userId)
    {
        $this->previousUser = vglobal('current_user');
        $this->previousLanguage = vglobal('current_language');
        $user = CRMEntity::getInstance('Users');
        $user->retrieveCurrentUserInfoFromFile($userId);
        vglobal('current_user', $user);
        vglobal('current_language', $user->language ?: 'en_us');
    }

    public function __destruct()
    {
        vglobal('current_user', $this->previousUser);
        vglobal('current_language', $this->previousLanguage);
    }
}
