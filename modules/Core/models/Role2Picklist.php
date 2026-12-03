<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_Role2Picklist_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_role2picklist';
    protected string $tableId = '';

    public function getRole2PicklistTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * @throws Exception
     */
    public function createTables(): void
    {
        $this->getRole2PicklistTable()
            ->createTable('roleid', 'VARCHAR(255) NOT NULL')
            ->createColumn('picklistvalueid', 'INT(11) NOT NULL')
            ->createColumn('picklistid', 'INT(11) NOT NULL')
            ->createColumn('sortid', 'INT(11) DEFAULT NULL')
            ->createKey('PRIMARY KEY (roleid, picklistvalueid, picklistid)')
            ->createKey('INDEX role2picklist_roleid_picklistid_idx (roleid, picklistid, picklistvalueid)')
            ->createKey('INDEX role2picklist_picklistvalueid_idx (picklistvalueid, roleid)')
            ->createKey('CONSTRAINT fk_1_vtiger_role2picklist FOREIGN KEY (roleid) REFERENCES vtiger_role (roleid) ON DELETE CASCADE')
            ->createKey('CONSTRAINT fk_2_vtiger_role2picklist FOREIGN KEY (picklistid) REFERENCES vtiger_picklist (picklistid) ON DELETE CASCADE');
    }
}
