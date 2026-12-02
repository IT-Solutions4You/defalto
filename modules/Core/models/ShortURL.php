<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_ShortURL_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_shorturls';
    protected string $tableId = 'id';

    public function getShortURLTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function createTables(): void
    {
        $this->getShortURLTable()
            ->createTable()
            ->createColumn('uid', 'VARCHAR(50) DEFAULT NULL')
            ->createColumn('handler_path', 'VARCHAR(400) DEFAULT NULL')
            ->createColumn('handler_class', 'VARCHAR(100) DEFAULT NULL')
            ->createColumn('handler_function', 'VARCHAR(100) DEFAULT NULL')
            ->createColumn('handler_data', 'TEXT DEFAULT NULL')
            ->createColumn('onetime', 'INT(5) DEFAULT NULL')
            ->createKey('KEY IF NOT EXISTS uid (uid)');
    }
}
