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
 * Storage of the exceptions of the automatic item discounts (df_inventoryitem_discount_exceptions). Only rows are read
 * and written here; validation and the request cache are owned by InventoryItem_DiscountExceptions_Model and the
 * decision by InventoryItem_DiscountResolver_Model. Other code must use InventoryItem_Discount_Model instead of this model.
 */
class InventoryItem_DiscountException_Model extends Core_DatabaseData_Model
{
    protected string $table = 'df_inventoryitem_discount_exceptions';
    protected string $tableId = 'id';

    /**
     * @return self
     */
    public static function getInstance(): self
    {
        return (new self())->retrieveDB();
    }

    /**
     * @return self
     */
    public function getExceptionTable(): self
    {
        return $this->getTable($this->table, $this->tableId);
    }

    /**
     * @return array id => typed row (getTypedRow()), ordered by id
     */
    public function fetchExceptions(): array
    {
        $db = $this->getDB();
        $result = $db->pquery('SELECT * FROM ' . $this->table . ' ORDER BY id');
        $exceptions = [];

        // A missing table (code deployed before the migration) means no exceptions
        if (!$result) {
            return $exceptions;
        }

        while ($row = $db->fetchByAssoc($result)) {
            $exceptions[(int)$row['id']] = self::getTypedRow($row);
        }

        return $exceptions;
    }

    /**
     * @param array $values column => database value (validated by InventoryItem_Discount_Model)
     *
     * @return int id of the new row
     * @throws Exception
     */
    public function insertException(array $values): int
    {
        return (int)$this->getExceptionTable()->insertData($values);
    }

    /**
     * @param int   $id
     * @param array $values column => database value
     *
     * @return void
     * @throws Exception
     */
    public function updateException(int $id, array $values): void
    {
        $this->getExceptionTable()->updateData($values, [$this->tableId => $id]);
    }

    /**
     * @param int $id
     *
     * @return void
     * @throws Exception
     */
    public function deleteException(int $id): void
    {
        $this->getExceptionTable()->deleteData([$this->tableId => $id]);
    }

    /**
     * @param array $row database row (values HTML-encoded by PearDatabase)
     *
     * @return array id (int), scope, scope_value, target, target_module, target_value, note (strings), discount (float),
     *               valid_from, valid_to (Y-m-d|null), min_quantity (float|null), active (bool), created_by (int|null),
     *               created_time, modified_time (Y-m-d H:i:s|null)
     */
    protected static function getTypedRow(array $row): array
    {
        $string = static fn(string $name): string => trim(decode_html((string)($row[$name] ?? '')));
        $nullable = static fn(string $name): ?string => null === ($row[$name] ?? null) || '' === $row[$name] ? null : (string)$row[$name];

        return [
            'id'            => (int)$row['id'],
            'scope'         => $string('scope'),
            'scope_value'   => $string('scope_value'),
            'target'        => $string('target'),
            'target_module' => $string('target_module'),
            'target_value'  => $string('target_value'),
            'discount'      => (float)$row['discount'],
            'valid_from'    => $nullable('valid_from'),
            'valid_to'      => $nullable('valid_to'),
            'min_quantity'  => null === $nullable('min_quantity') ? null : (float)$row['min_quantity'],
            'note'          => $string('note'),
            'active'        => 1 === (int)$row['active'],
            'created_by'    => null === $nullable('created_by') ? null : (int)$row['created_by'],
            'created_time'  => $nullable('created_time'),
            'modified_time' => $nullable('modified_time'),
        ];
    }
}
