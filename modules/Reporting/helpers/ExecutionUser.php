<?php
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
