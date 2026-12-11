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
 * One-time codes of the "forgotten password" links of portal contacts (table df_api_password_resets).
 * Only the SHA-256 hash of a code is stored; a code expires after reset_code_minutes and is deleted when used.
 */
class Api_PasswordReset_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_api_password_resets';
    protected string $tableId = 'id';

    /**
     * Returns the configured table of reset codes.
     *
     * @return self Table model
     */
    protected function getPasswordResetTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Returns an instance with the database connection.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * Creates a new reset code of the contact; earlier codes of the contact stop being valid.
     *
     * @param int    $contactId    Portal contact
     * @param string $ip           Client IP address of the request
     * @param int    $validMinutes Validity in minutes, 0 for reset_code_minutes (an invitation is valid longer)
     * @return string Plain code for the link (64 hexadecimal characters)
     */
    public function createResetCode(int $contactId, string $ip, int $validMinutes = 0): string
    {
        $validMinutes = $validMinutes > 0 ? $validMinutes : Api_Config_Model::getInt('reset_code_minutes');
        $code = bin2hex(random_bytes(32));
        $table = $this->getPasswordResetTable();
        $table->deleteData(['contact_id' => $contactId]);
        $table->insertData([
            'contact_id' => $contactId,
            'code_hash' => hash('sha256', $code),
            'created_at' => gmdate('Y-m-d H:i:s'),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $validMinutes * 60),
            'ip' => mb_substr($ip, 0, 45),
        ]);

        return $code;
    }

    /**
     * Returns the contact of a valid (not expired) reset code.
     *
     * @param string $code Plain code from the link
     * @return int|null Contact id, or null for an unknown or expired code
     */
    public function getContactIdByCode(string $code): ?int
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'SELECT contact_id FROM ' . $this->table . ' WHERE code_hash = ? AND expires_at > ?',
            [hash('sha256', $code), gmdate('Y-m-d H:i:s')]
        );
        $row = $db->fetchByAssoc($result);

        return $row ? (int)$row['contact_id'] : null;
    }

    /**
     * Uses up a valid reset code: deletes it in one statement, so of two parallel requests with the same code
     * only one succeeds.
     *
     * @param string $code Plain code from the link
     * @return bool True when this call deleted the still valid code
     */
    public function consumeResetCode(string $code): bool
    {
        $db = $this->getDB();
        $result = $db->pquery(
            'DELETE FROM ' . $this->table . ' WHERE code_hash = ? AND expires_at > ?',
            [hash('sha256', $code), gmdate('Y-m-d H:i:s')]
        );

        return (int)$db->getAffectedRowCount($result) === 1;
    }

    /**
     * Deletes all reset codes of the contact, e.g. after the password was set.
     *
     * @param int $contactId Portal contact
     * @return void
     */
    public function deleteContactCodes(int $contactId): void
    {
        $this->getPasswordResetTable()->deleteData(['contact_id' => $contactId]);
    }

    /**
     * Deletes expired reset codes (daily cleanup).
     *
     * @return void
     */
    public function deleteExpiredCodes(): void
    {
        $this->getDB()->pquery('DELETE FROM ' . $this->table . ' WHERE expires_at <= ?', [gmdate('Y-m-d H:i:s')]);
    }
}
