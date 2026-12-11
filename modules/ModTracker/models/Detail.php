<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class ModTracker_Detail_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_modtracker_detail';
    protected string $tableId = 'id';

    public function getModTrackerDetailTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * Returns the changed values of the given fields in history entries, decoded once as the CRM history shows them.
     *
     * @param array $historyIds History entry ids (vtiger_modtracker_basic.id)
     * @param array $fieldNames Fields to return
     * @return array History id => field name => ['prevalue', 'postvalue']
     */
    public function fetchFieldChanges(array $historyIds, array $fieldNames): array
    {
        if (empty($historyIds) || empty($fieldNames)) {
            return [];
        }

        $this->retrieveDB();
        $result = $this->getModTrackerDetailTable()->selectResult(
            ['id', 'fieldname', 'prevalue', 'postvalue'],
            ['id' => array_values($historyIds), 'fieldname' => array_values($fieldNames)]
        );
        $changes = [];

        while ($row = $this->getDB()->fetchByAssoc($result)) {
            $changes[(int)$row['id']][$row['fieldname']] = [
                'prevalue' => decode_html((string)$row['prevalue']),
                'postvalue' => decode_html((string)$row['postvalue']),
            ];
        }

        return $changes;
    }

    public function saveFieldChange(int $historyId, string $fieldName, array $values): void
    {
        $this->getModTrackerDetailTable()->insertData([
            'id' => $historyId,
            'fieldname' => $fieldName,
            'prevalue' => $values['oldValue'],
            'postvalue' => $values['currentValue'],
        ]);
    }
}
