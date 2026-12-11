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
 * Access tokens of API clients (table df_api_tokens). Only the SHA-256 hash of a token is stored.
 * A token expires after token_idle_minutes without a call (sliding) and at the latest token_max_days
 * after sign-in.
 */
class Api_Token_Model extends Core_DatabaseData_Model
{
    public const CLIENT_PORTAL = 'portal';

    protected string $table = 'df_api_tokens';
    protected string $tableId = 'id';

    /**
     * Returns a configured table object for df_api_tokens.
     *
     * @return self
     */
    protected function getTokenTable(): self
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
     * Returns the stored hash of a token.
     *
     * @param string $token Plain token sent by the client
     * @return string SHA-256 hash
     */
    public static function getTokenHash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Creates a new token of a portal contact and returns the plain token, which is never stored.
     *
     * @param int    $contactId  Portal contact id
     * @param string $clientName Client name, e.g. Portal
     * @param string $ip         Client IP address
     * @return array ['token' => plain token, 'expires_at' => ISO 8601 UTC expiry]
     */
    public function createPortalToken(int $contactId, string $clientName, string $ip): array
    {
        $token = bin2hex(random_bytes(32));
        $now = time();
        $maxExpires = $now + Api_Config_Model::getInt('token_max_days') * 86400;
        $expires = min($now + Api_Config_Model::getInt('token_idle_minutes') * 60, $maxExpires);

        $this->getTokenTable()->insertData([
            'client_type' => self::CLIENT_PORTAL,
            'contact_id' => $contactId,
            'token_hash' => self::getTokenHash($token),
            'client_name' => mb_substr($clientName, 0, 100),
            'created_at' => $this->formatDateTime($now),
            'expires_at' => $this->formatDateTime($expires),
            'max_expires_at' => $this->formatDateTime($maxExpires),
            'ip' => $ip,
            'revoked' => 0,
        ]);

        return [
            'token' => $token,
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $expires),
        ];
    }

    /**
     * Returns the row of a valid (not revoked, not expired) token and extends its idle expiry.
     *
     * @param string $token Plain token sent by the client
     * @return array|null Token row, or null for an unknown, revoked or expired token
     */
    public function retrieveValidToken(string $token): ?array
    {
        $table = $this->getTokenTable();
        $row = $table->selectData(
            ['id', 'client_type', 'contact_id', 'expires_at', 'max_expires_at', 'revoked'],
            ['token_hash' => self::getTokenHash($token)]
        );
        $now = time();

        if (!$row || (int)$row['revoked'] === 1 || strtotime($row['expires_at'] . ' UTC') <= $now) {
            return null;
        }

        $expires = min($now + Api_Config_Model::getInt('token_idle_minutes') * 60, strtotime($row['max_expires_at'] . ' UTC'));
        $table->updateData(
            ['expires_at' => $this->formatDateTime($expires), 'last_used_at' => $this->formatDateTime($now)],
            ['id' => (int)$row['id']]
        );

        return $row;
    }

    /**
     * Revokes one token.
     *
     * @param string $token Plain token sent by the client
     * @return void
     */
    public function revokeToken(string $token): void
    {
        $this->getTokenTable()->updateData(['revoked' => 1], ['token_hash' => self::getTokenHash($token)]);
    }

    /**
     * Revokes the tokens of a portal contact, e.g. after a password change or a disabled portal access.
     *
     * @param int    $contactId   Portal contact id
     * @param string $exceptToken Plain token that stays valid (the token of the current call), empty for none
     * @return void
     */
    public function revokeContactTokens(int $contactId, string $exceptToken = ''): void
    {
        $this->getDB()->pquery(
            'UPDATE ' . $this->table . ' SET revoked = 1 WHERE contact_id = ? AND client_type = ? AND token_hash <> ?',
            [$contactId, self::CLIENT_PORTAL, $exceptToken === '' ? '' : self::getTokenHash($exceptToken)]
        );
    }

    /**
     * Deletes expired and revoked tokens.
     *
     * @return void
     */
    public function deleteExpiredTokens(): void
    {
        $this->getDB()->pquery(
            'DELETE FROM ' . $this->table . ' WHERE expires_at < ? OR revoked = 1',
            [$this->formatDateTime(time())]
        );
    }

    /**
     * Formats a timestamp as a UTC database date and time.
     *
     * @param int $timestamp Unix timestamp
     * @return string Y-m-d H:i:s in UTC
     */
    protected function formatDateTime(int $timestamp): string
    {
        return gmdate('Y-m-d H:i:s', $timestamp);
    }
}
