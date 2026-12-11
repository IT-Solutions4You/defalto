<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class ModTracker_Basic_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_modtracker_basic';
    protected string $tableId = 'id';

    public function getModTrackerBasicTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function saveHistory($data, array $delta, array $current, int $userId, array $context = []): ?int
    {
        unset($delta['modifiedtime']);

        if (!$delta) {
            return null;
        }

        $this->retrieveDB();
        $table = $this->getModTrackerBasicTable();
        $status = ModTracker::$UPDATED;

        if ($data->isNew() && !$table->selectData(['id'], ['crmid' => $data->getId(), 'status' => ModTracker::$CREATED])) {
            $status = ModTracker::$CREATED;
        }

        $id = $this->getDB()->getUniqueId($this->table);
        $changedOn = $data->getModuleName() === 'Users' ? $this->getDB()->formatDate(date('Y-m-d H:i:s'), true) : $current['modifiedtime'];
        $table->insertData([
            'id' => $id,
            'crmid' => $data->getId(),
            'module' => $data->getModuleName(),
            'whodid' => $userId,
            'changedon' => $changedOn,
            'status' => $status,
            'workflow_id' => $context['workflow_id'] ?? null,
            'task_id' => $context['task_id'] ?? null,
        ]);
        $detail = new ModTracker_Detail_Model();

        foreach ($delta as $fieldName => $values) {
            $detail->saveFieldChange($id, $fieldName, $values);
        }

        return $id;
    }

    /**
     * Returns the history entries of a record that a reader with limited field access may see: the creation and the
     * updates that changed at least one of the given fields, newest first. Relation, delete and restore entries are
     * left out.
     *
     * @param int    $recordId   Record id
     * @param string $moduleName Module of the record
     * @param array  $fieldNames Fields the reader may see
     * @param int    $offset     Entries skipped (paging)
     * @param int    $limit      Largest number of entries
     * @return array List of ['id', 'whodid', 'changedon', 'status'] rows
     */
    public function fetchFieldHistory(int $recordId, string $moduleName, array $fieldNames, int $offset, int $limit): array
    {
        [$condition, $params] = $this->getFieldHistoryCondition($recordId, $moduleName, $fieldNames);
        $this->retrieveDB();
        $result = $this->getDB()->pquery(
            'SELECT id, whodid, changedon, status FROM ' . $this->table . ' WHERE ' . $condition . ' ORDER BY changedon DESC, id DESC LIMIT ?, ?',
            [...$params, $offset, $limit]
        );
        $rows = [];

        while ($row = $this->getDB()->fetchByAssoc($result)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Counts the history entries of fetchFieldHistory().
     *
     * @param int    $recordId   Record id
     * @param string $moduleName Module of the record
     * @param array  $fieldNames Fields the reader may see
     * @return int Number of entries
     */
    public function countFieldHistory(int $recordId, string $moduleName, array $fieldNames): int
    {
        [$condition, $params] = $this->getFieldHistoryCondition($recordId, $moduleName, $fieldNames);
        $this->retrieveDB();
        $result = $this->getDB()->pquery('SELECT COUNT(*) AS total FROM ' . $this->table . ' WHERE ' . $condition, $params);

        return (int)$this->getDB()->query_result($result, 0, 'total');
    }

    /**
     * Returns the condition of fetchFieldHistory() and countFieldHistory() with its parameters.
     *
     * @param int    $recordId   Record id
     * @param string $moduleName Module of the record
     * @param array  $fieldNames Fields the reader may see
     * @return array [SQL condition, parameters]
     */
    protected function getFieldHistoryCondition(int $recordId, string $moduleName, array $fieldNames): array
    {
        $condition = 'crmid = ? AND module = ? AND (status = ?';
        $params = [$recordId, $moduleName, ModTracker::$CREATED];

        if (!empty($fieldNames)) {
            $condition .= ' OR (status = ? AND EXISTS (SELECT 1 FROM vtiger_modtracker_detail WHERE vtiger_modtracker_detail.id = '
                . $this->table . '.id AND vtiger_modtracker_detail.fieldname IN (' . generateQuestionMarks($fieldNames) . ')))';
            array_push($params, ModTracker::$UPDATED, ...array_values($fieldNames));
        }

        return [$condition . ')', $params];
    }

    public function retrieveRecordData(int $recordId, string $module): array
    {
        $delta = new VTEntityDelta();
        $delta->fetchEntity($module, $recordId);

        return $delta->getNewEntity($module, $recordId)->getData()->getColumnFields();
    }
}
