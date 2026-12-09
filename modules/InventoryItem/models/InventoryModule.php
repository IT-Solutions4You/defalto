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
 * Modules whose records have inventory items (df_inventoryitem_modules), for example Quotes or Invoice.
 */
class InventoryItem_InventoryModule_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_inventoryitem_modules';
    protected string $tableId = 'tabid';

    /**
     * @return self instance with an initialised database connection
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * Adds the module to the inventory modules; an existing or unknown module adds nothing.
     *
     * @param string $moduleName
     *
     * @return void
     */
    public function insertModule(string $moduleName): void
    {
        $this->getDB()->pquery(
            'INSERT IGNORE INTO ' . $this->table . ' (tabid) SELECT tabid FROM vtiger_tab WHERE name = ?',
            [$moduleName]
        );
    }

    /**
     * Removes the module from the inventory modules.
     *
     * @param string $moduleName
     *
     * @return void
     */
    public function deleteModule(string $moduleName): void
    {
        $this->getDB()->pquery(
            'DELETE FROM ' . $this->table . ' WHERE tabid = (SELECT tabid FROM vtiger_tab WHERE name = ?)',
            [$moduleName]
        );
    }

    /**
     * @return array module name by tabid of all inventory modules
     */
    public function fetchModules(): array
    {
        $db = $this->getDB();
        $result = $db->pquery('SELECT tabid, name FROM vtiger_tab WHERE tabid IN (SELECT tabid FROM ' . $this->table . ')', []);
        $modules = [];

        while ($row = $db->fetchByAssoc($result)) {
            $modules[$row['tabid']] = $row['name'];
        }

        return $modules;
    }
}
