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
 * Record scope: an additional limit of modules, records and fields on top of the CRM permissions
 * of the run-as user, e.g. the records of one customer portal contact.
 *
 * Operations call the scope on every read and write when the context has one. The scope never widens
 * access: CRM permissions of the run-as user still apply.
 */
abstract class Core_RecordScope_Model
{
    public const ACTION_VIEW = 'view';
    public const ACTION_CREATE = 'create';
    public const ACTION_EDIT = 'edit';

    /**
     * Tells whether the module is available in the scope for an action.
     *
     * @param string $moduleName Module name
     * @param string $action     ACTION_* constant
     * @return bool True when the action is allowed in the module
     */
    abstract public function isModuleAccessible(string $moduleName, string $action): bool;

    /**
     * Checks that a record belongs to the scope before it is loaded or changed.
     *
     * @param int    $recordId   CRM record id
     * @param string $moduleName Module of the record
     * @param string $action     ACTION_* constant
     * @return void
     * @throws Exception NOT_FOUND for a record outside the scope (its existence is not revealed)
     */
    abstract public function checkRecordAccess(int $recordId, string $moduleName, string $action): void;

    /**
     * Limits a list query of the module to the records of the scope.
     *
     * @param Core_QueryGenerator_Model $queryGenerator Query of the module records
     * @param string                    $moduleName     Module name
     * @return void
     */
    abstract public function addQueryConditions(Core_QueryGenerator_Model $queryGenerator, string $moduleName): void;

    /**
     * Returns the fields of the module available in the scope for an action.
     *
     * @param string $moduleName Module name
     * @param string $action     ACTION_VIEW for readable fields, ACTION_EDIT or ACTION_CREATE for writable fields
     * @return array Field names
     */
    abstract public function getFieldNames(string $moduleName, string $action): array;

    /**
     * Removes the fields outside the scope from a list of field names, keeping their order.
     *
     * @param string $moduleName Module name
     * @param array  $fieldNames Field names to filter
     * @param string $action     ACTION_* constant
     * @return array Field names available in the scope
     */
    public function filterFieldNames(string $moduleName, array $fieldNames, string $action): array
    {
        return array_values(array_intersect($fieldNames, $this->getFieldNames($moduleName, $action)));
    }
}
