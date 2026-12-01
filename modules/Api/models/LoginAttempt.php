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
 * Failed sign-in attempts of API clients (table df_api_login_attempts), used to limit password guessing
 * per user name and IP address and per IP address.
 */
class Api_LoginAttempt_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_api_login_attempts';
    protected string $tableId = 'id';

    /**
     * Returns a configured table object for df_api_login_attempts.
     *
     * @return self
     */
    protected function getLoginAttemptTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Creates an instance with an initialised database connection.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * Checks that the user name and IP address may try to sign in.
     *
     * @param string $userName User name sent by the client
     * @param string $ip       Client IP address
     * @return void
     * @throws Exception RATE_LIMITED when the failed attempts in the window reached a limit
     */
    public function checkAllowed(string $userName, string $ip): void
    {
        $since = gmdate('Y-m-d H:i:s', time() - Api_Config_Model::getInt('login_window_minutes') * 60);
        $userAttempts = $this->countAttempts('user_name = ? AND ip = ? AND attempted_at >= ?', [$this->normalizeUserName($userName), $ip, $since]);
        $ipAttempts = $this->countAttempts('ip = ? AND attempted_at >= ?', [$ip, $since]);

        if ($userAttempts >= Api_Config_Model::getInt('login_attempts_per_user') || $ipAttempts >= Api_Config_Model::getInt('login_attempts_per_ip')) {
            throw new Exception('Too many failed sign-in attempts, try again later', Core_OperationError_Helper::RATE_LIMITED);
        }
    }

    /**
     * Checks that a portal contact may try a password: failed sign-ins and password changes of the contact
     * from all IP addresses are counted, so distributed guessing of one account is limited too.
     *
     * @param int $contactId Portal contact id
     * @return void
     * @throws Exception RATE_LIMITED when the failed attempts of the contact in the window reached the limit
     */
    public function checkAccountAllowed(int $contactId): void
    {
        $since = gmdate('Y-m-d H:i:s', time() - Api_Config_Model::getInt('login_window_minutes') * 60);

        if ($this->countAttempts('user_name = ? AND attempted_at >= ?', [$this->getAccountKey($contactId), $since]) >= Api_Config_Model::getInt('login_attempts_per_account')) {
            throw new Exception('Too many failed sign-in attempts, try again later', Core_OperationError_Helper::RATE_LIMITED);
        }
    }

    /**
     * Records a failed password of a portal contact.
     *
     * @param int    $contactId Portal contact id
     * @param string $ip        Client IP address
     * @return void
     */
    public function saveFailedAccountAttempt(int $contactId, string $ip): void
    {
        $this->saveFailedAttempt($this->getAccountKey($contactId), $ip);
    }

    /**
     * Forgets the failed passwords of a portal contact after a successful sign-in.
     *
     * @param int $contactId Portal contact id
     * @return void
     */
    public function deleteAccountAttempts(int $contactId): void
    {
        $this->getLoginAttemptTable()->deleteData(['user_name' => $this->getAccountKey($contactId)]);
    }

    /**
     * Returns the key under which failed passwords of a contact are counted.
     *
     * @param int $contactId Portal contact id
     * @return string Key that cannot collide with an e-mail address
     */
    protected function getAccountKey(int $contactId): string
    {
        return '#contact:' . $contactId;
    }

    /**
     * Records a failed attempt.
     *
     * @param string $userName User name sent by the client
     * @param string $ip       Client IP address
     * @return void
     */
    public function saveFailedAttempt(string $userName, string $ip): void
    {
        $this->getLoginAttemptTable()->insertData([
            'user_name' => $this->normalizeUserName($userName),
            'ip' => $ip,
            'attempted_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Forgets the failed attempts of a user name from an IP address after a successful sign-in.
     *
     * @param string $userName User name sent by the client
     * @param string $ip       Client IP address
     * @return void
     */
    public function deleteAttempts(string $userName, string $ip): void
    {
        $this->getLoginAttemptTable()->deleteData(['user_name' => $this->normalizeUserName($userName), 'ip' => $ip]);
    }

    /**
     * Deletes attempts older than the window.
     *
     * @return void
     */
    public function deleteOldAttempts(): void
    {
        $this->getDB()->pquery(
            'DELETE FROM ' . $this->table . ' WHERE attempted_at < ?',
            [gmdate('Y-m-d H:i:s', time() - Api_Config_Model::getInt('login_window_minutes') * 60)]
        );
    }

    /**
     * Counts attempts matching a condition.
     *
     * @param string $condition SQL condition with ? placeholders
     * @param array  $params    Condition parameters
     * @return int Number of attempts
     */
    protected function countAttempts(string $condition, array $params): int
    {
        $db = $this->getDB();
        $result = $db->pquery('SELECT COUNT(*) AS cnt FROM ' . $this->table . ' WHERE ' . $condition, $params);

        return (int)$db->query_result($result, 0, 'cnt');
    }

    /**
     * Returns the user name as stored for counting: trimmed, lower case and at most 100 characters.
     *
     * @param string $userName User name sent by the client
     * @return string Normalized user name
     */
    protected function normalizeUserName(string $userName): string
    {
        return mb_substr(mb_strtolower(trim($userName)), 0, 100);
    }
}
