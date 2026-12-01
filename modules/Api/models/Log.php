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
 * Call log of the API (table df_api_log): operation, client, result and duration. Parameters and results
 * are never logged.
 */
class Api_Log_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_api_log';
    protected string $tableId = 'id';

    /**
     * Returns a configured table object for df_api_log.
     *
     * @return self
     */
    protected function getLogTable(): self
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
     * Stores one API call.
     *
     * @param string      $operation  Operation name sent by the client
     * @param string      $clientType Kind of client, e.g. portal
     * @param int|null    $contactId  Portal contact id, null before sign-in
     * @param string      $ip         Client IP address
     * @param string|null $errorCode  Stable error code, null for a successful call
     * @param int         $durationMs Duration in milliseconds
     * @return void
     */
    public function saveCall(string $operation, string $clientType, ?int $contactId, string $ip, ?string $errorCode, int $durationMs): void
    {
        $this->getLogTable()->insertData([
            'operation' => mb_substr($operation, 0, 100),
            'client_type' => $clientType,
            'contact_id' => $contactId,
            'ip' => $ip,
            'success' => $errorCode === null ? 1 : 0,
            'error_code' => $errorCode,
            'duration_ms' => $durationMs,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Deletes log entries older than the retention period.
     *
     * @return void
     */
    public function deleteOldEntries(): void
    {
        $this->getDB()->pquery(
            'DELETE FROM ' . $this->table . ' WHERE created_at < ?',
            [gmdate('Y-m-d H:i:s', time() - Api_Config_Model::getInt('log_retention_days') * 86400)]
        );
    }
}
