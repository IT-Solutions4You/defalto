<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_WebserviceReferenceType_Model extends Core_DatabaseData_Model
{
    protected string $table = 'vtiger_ws_referencetype';
    protected string $tableId = 'fieldtypeid';

    public static function getInstance(): self
    {
        return new self();
    }

    public function getReferenceTypeTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    public function deleteInvalidUserCampaignReferences(): void
    {
        $this->retrieveDB();
        // Historical fieldtypeid 31 can belong to uitype 101 after early Checklist registration.
        $this->getDB()->pquery(
            'DELETE r FROM vtiger_ws_referencetype r'
            . ' INNER JOIN vtiger_ws_fieldtype f ON f.fieldtypeid=r.fieldtypeid'
            . ' WHERE f.uitype=? AND r.type=?',
            [101, 'Campaigns']
        );
    }
}
