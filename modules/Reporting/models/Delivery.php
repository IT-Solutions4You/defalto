<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Reporting_Delivery_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_reporting_delivery';
    protected string $tableId = 'id';

    public static function getInstance(): self
    {
        return new self();
    }

    public function getDeliveryTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function createDelivery(int $runId, int $userId, string $address): int
    {
        $table = $this->getDeliveryTable();
        $key = hash('sha256', strtolower($address));
        $existing = $table->selectData(['id'], ['run_id' => $runId, 'address_key' => $key]);

        if ($existing) {
            return (int)$existing['id'];
        }

        return (int)$table->insertData([
            'run_id' => $runId, 'user_id' => $userId, 'address' => $address,
            'address_key' => $key, 'status' => 'pending', 'message' => '',
        ]);
    }

    public function getForRun(int $runId): array
    {
        $table = $this->getDeliveryTable();
        $result = $table->selectResult([], ['run_id' => $runId]);
        $rows = [];

        while ($row = $table->getDB()->fetchByAssoc($result, -1, false)) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function updateDelivery(int $id, array $values): void
    {
        $values['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->getDeliveryTable()->updateData($values, ['id' => $id]);
    }

    public function markInterrupted(): void
    {
        // The global distribution lock proves no previous worker is still running.
        $this->getDeliveryTable()->updateData(['status' => 'interrupted'], ['status' => ['preparing', 'sending']]);
    }
}
