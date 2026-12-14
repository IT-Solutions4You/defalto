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
 * Backups of PDF Maker and EMAIL Maker templates written before a change or a restore made through the template
 * webservice operations. The data is JSON with every string value base64-encoded ({"format":"b64",...}).
 * The oldest backup of a template (its original) and the newest ones are kept.
 */
class Core_TemplateBackup_Model extends Core_DatabaseData_Model
{
    public const REASON_UPDATE = 'update';
    public const REASON_RESTORE = 'restore';
    public const KEEP_NEWEST = 9;

    protected string $table = 'df_template_backup';
    protected string $tableId = 'backupid';

    /**
     * Returns the configured table object for df_template_backup.
     *
     * @return self
     */
    public function getTemplateBackupTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Creates or updates df_template_backup (install and system update).
     *
     * @return void
     * @throws Exception
     */
    public function createTables(): void
    {
        $this->getTemplateBackupTable()
            ->createTable()
            ->createColumn('maker', 'VARCHAR(10) NOT NULL')
            ->createColumn('templateid', 'INT(19) NOT NULL')
            ->createColumn('userid', 'INT(19) NOT NULL')
            ->createColumn('reason', 'VARCHAR(10) NOT NULL')
            ->createColumn('data', 'LONGTEXT NOT NULL')
            ->createColumn('createdtime', 'DATETIME NOT NULL')
            ->createKey('KEY IF NOT EXISTS template_backup_template (maker, templateid)');
    }

    /**
     * Saves a backup of a template and removes the backups over the limit.
     *
     * @param string $maker      pdf|email
     * @param int    $templateId template id
     * @param array  $rows       table name => flat row of the template, e.g. ['main' => [...], 'settings' => [...]]
     * @param string $reason     self::REASON_UPDATE|self::REASON_RESTORE
     * @return int backup id
     * @throws Exception when the backup cannot be encoded or saved; the caller must not change the template then
     */
    public function saveBackup(string $maker, int $templateId, array $rows, string $reason): int
    {
        $data = $this->encodeData($rows);

        if (empty($rows['main']) || '' === $data) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'The template could not be backed up. Nothing was changed.');
        }

        $db = $this->getTemplateBackupTable()->getDB();
        $result = $db->pquery(
            'INSERT INTO df_template_backup (maker, templateid, userid, reason, data, createdtime) VALUES (?, ?, ?, ?, ?, ?)',
            [$maker, $templateId, (int)Users_Record_Model::getCurrentUserModel()->getId(), $reason, $data, date('Y-m-d H:i:s')]
        );
        $backupId = $result ? (int)$db->getLastInsertID() : 0;

        // A failed INSERT does not always reset the last insert id, so the stored row is read back.
        if (0 < $backupId) {
            $check = $db->pquery('SELECT LENGTH(data) AS size FROM df_template_backup WHERE backupid = ? AND maker = ? AND templateid = ?', [$backupId, $maker, $templateId]);
            $backupId = strlen($data) === (int)$db->query_result($check, 0, 'size') ? $backupId : 0;
        }

        if (0 >= $backupId) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'The template could not be backed up. Nothing was changed.');
        }

        $this->deleteOldBackups($maker, $templateId);

        return $backupId;
    }

    /**
     * Returns the backups of a template, newest first.
     *
     * @param string $maker      pdf|email
     * @param int    $templateId template id
     * @return array list of ['id' => string, 'kind' => string, 'reason' => string, 'created' => string, 'by' => string]
     */
    public function getBackups(string $maker, int $templateId): array
    {
        $db = $this->getTemplateBackupTable()->getDB();
        $result = $db->pquery(
            'SELECT backupid, userid, reason, createdtime FROM df_template_backup WHERE maker = ? AND templateid = ? ORDER BY backupid DESC',
            [$maker, $templateId]
        );
        $backups = [];

        while ($row = $db->fetchByAssoc($result)) {
            $backups[] = [
                'id' => (string)$row['backupid'],
                'kind' => (string)$row['reason'],
                'reason' => self::REASON_RESTORE === $row['reason'] ? 'before a restore' : 'before a change',
                'created' => (string)$row['createdtime'],
                'by' => trim(decode_html((string)getUserFullName((int)$row['userid']))),
            ];
        }

        return $backups;
    }

    /**
     * Returns the decoded rows of a backup: the given backup or, for 0, the newest backup made before a change.
     *
     * @param string $maker      pdf|email
     * @param int    $templateId template id
     * @param int    $backupId   backup id, 0 for the newest backup with reason update
     * @return array ['id' => int, 'rows' => array]
     * @throws WebServiceException INVALID_PARAMETER when there is no such backup or it is damaged
     */
    public function getBackup(string $maker, int $templateId, int $backupId): array
    {
        $db = $this->getTemplateBackupTable()->getDB();

        if (0 < $backupId) {
            $result = $db->pquery(
                'SELECT backupid, data FROM df_template_backup WHERE backupid = ? AND maker = ? AND templateid = ?',
                [$backupId, $maker, $templateId]
            );
        } else {
            $result = $db->pquery(
                'SELECT backupid, data FROM df_template_backup WHERE maker = ? AND templateid = ? AND reason = ? ORDER BY backupid DESC LIMIT 1',
                [$maker, $templateId, self::REASON_UPDATE]
            );
        }

        $row = $db->fetchByAssoc($result, -1, false);

        if (empty($row)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'There is no backup of this template to restore.');
        }

        $rows = $this->decodeData((string)$row['data']);

        if (empty($rows['main'])) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'The backup is empty or damaged. Nothing was changed.');
        }

        return ['id' => (int)$row['backupid'], 'rows' => $rows];
    }

    /**
     * Keeps the oldest backup of the template and the newest self::KEEP_NEWEST backups; deletes the rest.
     *
     * @param string $maker      pdf|email
     * @param int    $templateId template id
     * @return void
     */
    public function deleteOldBackups(string $maker, int $templateId): void
    {
        $db = $this->getTemplateBackupTable()->getDB();
        $result = $db->pquery(
            'SELECT backupid FROM df_template_backup WHERE maker = ? AND templateid = ? ORDER BY backupid ASC',
            [$maker, $templateId]
        );
        $backupIds = [];

        while ($row = $db->fetchByAssoc($result)) {
            $backupIds[] = (int)$row['backupid'];
        }

        if (count($backupIds) <= self::KEEP_NEWEST + 1) {
            return;
        }

        $deleteIds = array_slice($backupIds, 1, count($backupIds) - self::KEEP_NEWEST - 1);
        $db->pquery('DELETE FROM df_template_backup WHERE backupid IN (' . generateQuestionMarks($deleteIds) . ')', $deleteIds);
    }

    /**
     * Encodes template rows as JSON with every string value base64-encoded.
     *
     * @param array $rows table name => flat row (column => scalar or null)
     * @return string JSON, empty when the rows cannot be encoded or a value is not scalar
     */
    public function encodeData(array $rows): string
    {
        $encoded = ['format' => 'b64'];

        foreach ($rows as $name => $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach ($row as $column => $value) {
                if (!is_scalar($value) && null !== $value) {
                    return '';
                }

                $encoded[$name][$column] = null === $value ? null : base64_encode((string)$value);
            }
        }

        $json = json_encode($encoded);

        return false === $json ? '' : $json;
    }

    /**
     * Decodes data written by encodeData().
     *
     * @param string $data JSON
     * @return array table name => row; empty for damaged data
     */
    public function decodeData(string $data): array
    {
        $decoded = json_decode($data, true);

        if (!is_array($decoded) || 'b64' !== ($decoded['format'] ?? '')) {
            return [];
        }

        unset($decoded['format']);
        $rows = [];

        foreach ($decoded as $name => $row) {
            if (!is_array($row)) {
                return [];
            }

            foreach ($row as $column => $value) {
                if (null === $value) {
                    $rows[$name][$column] = null;
                    continue;
                }

                $text = is_string($value) ? base64_decode($value, true) : false;

                if (false === $text) {
                    return [];
                }

                $rows[$name][$column] = $text;
            }
        }

        return $rows;
    }
}
