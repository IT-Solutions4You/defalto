<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Durable distribution requests; all timestamps in these tables are UTC. */
class Reporting_DistributionRun_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_reporting_distribution_run';
    protected string $tableId = 'id';

    public function acquireLock(): bool
    {
        $this->retrieveDB();
        $result = $this->getDB()->pquery('SELECT GET_LOCK(?, 0) AS acquired', [$this->getLockName()]);

        return 1 === (int)$this->getDB()->query_result($result, 0, 'acquired');
    }

    public function createRequest(array $schedule, string $key, string $source): int
    {
        $table = $this->getDistributionRunTable();
        $key = hash('sha256', $key);
        $values = [
            'report_id' => $schedule['report_id'],
            'request_key' => $key,
            'options' => $schedule['options'],
            'owner_id' => $schedule['owner_id'],
            'created_at' => gmdate('Y-m-d H:i:s'),
            'source' => $source,
            'status' => 'pending',
        ];
        // Atomic upsert protects callers running concurrently with the scheduler.
        $table->getDB()->pquery(
            $table->getInsertQuery('df_reporting_distribution_run', $values)
            . ' ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
            array_values($values)
        );

        return (int)$table->getDB()->getLastInsertID();
    }

    public function getDistributionRunTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function getHistory(int $reportId): array
    {
        $this->retrieveDB();
        $result = $this->getDB()->pquery('SELECT r.id, COALESCE(d.updated_at,r.created_at) AS created_at, r.source, r.status AS run_status, d.address, d.status, d.message, d.email_id, d.document_ids FROM df_reporting_distribution_run r LEFT JOIN df_reporting_delivery d ON d.run_id=r.id WHERE r.report_id=? ORDER BY r.id DESC, d.id DESC LIMIT 100', [$reportId]);
        $rows = [];

        while ($row = $this->getDB()->fetchByAssoc($result, -1, false)) {
            $row['created_at'] = (new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone(Users_Record_Model::getCurrentUserModel()->get('time_zone') ?: 'UTC'))->format('Y-m-d H:i:s');
            $row['status'] = $row['status'] ?: $row['run_status'];
            $rows[] = $row;
        }

        return $rows;
    }

    public static function getInstance(): self
    {
        return new self();
    }

    protected function getLockName(): string
    {
        return 'reporting:' . substr(hash('sha256', (string)vglobal('root_directory')), 0, 40);
    }

    public function getPendingRequests(): array
    {
        $this->retrieveDB();
        $result = $this->getDB()->pquery("SELECT * FROM df_reporting_distribution_run WHERE status IN ('pending','ready') ORDER BY id LIMIT 20");
        $rows = [];

        while ($row = $this->getDB()->fetchByAssoc($result, -1, false)) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function releaseLock(): void
    {
        $this->getDB()->pquery('SELECT RELEASE_LOCK(?)', [$this->getLockName()]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->getDistributionRunTable()->updateData(['status' => $status], ['id' => $id]);
    }
}
