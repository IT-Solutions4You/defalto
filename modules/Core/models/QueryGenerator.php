<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_QueryGenerator_Model extends EnhancedQueryGenerator
{
    protected bool $groupByClauseRequired = false;
    protected array $groupByColumns = [];
    protected array $structuredWhereConditions = [];
    protected ?array $projectedColumns = null;

    public const NOT_EMPTY = 'ny';
    public const EMPTY = 'y';

    public int $limit = 0;
    protected int $offset = 0;

    public function parseAdvFilterList($advFilterList, $glue = '')
    {
        $filterModel = Core_Filter_Model::getInstance($this->module);

        foreach ($advFilterList as $groupIndex => $group) {
            if (empty($group['columns'])) {
                unset($advFilterList[$groupIndex]);
                continue;
            }

            foreach ($group['columns'] as $columnIndex => $condition) {
                $advFilterList[$groupIndex]['columns'][$columnIndex] = $filterModel->getQueryCondition($condition);
            }

            $lastColumn = array_key_last($group['columns']);
            $advFilterList[$groupIndex]['columns'][$lastColumn]['column_condition'] = '';
        }

        if (!$advFilterList) {
            return;
        }

        $lastGroup = array_key_last($advFilterList);
        $advFilterList[$lastGroup]['condition'] = '';

        // Keep OR groups inside the surrounding deleted/access/search constraints.
        $this->startGroup($glue);
        parent::parseAdvFilterList($advFilterList);
        $this->endGroup();
    }

    public static function getInstance($module, $user = false): self
    {
        if (!$user) {
            $user = Users_Record_Model::getCurrentUserModel();
        }

        $query = new self($module, $user);
        $query->setFields(['id']);

        return $query;
    }

    public function setLimit($value): void
    {
        $this->limit = $value;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    /**
     * Sets the number of rows skipped before the limit, for paging; used only together with a limit.
     *
     * @param int $value Number of skipped rows, 0 or more
     * @return void
     */
    public function setOffset(int $value): void
    {
        $this->offset = max(0, $value);
    }

    /**
     * Returns the LIMIT clause of the limit and offset, or an empty string without a limit.
     *
     * @return string LIMIT clause
     */
    public function getLimitClause(): string
    {
        if ($this->getLimit() < 1) {
            return '';
        }

        return $this->offset > 0 ? sprintf(' LIMIT %d, %d', $this->offset, $this->getLimit()) : sprintf(' LIMIT %d', $this->getLimit());
    }

    /**
     * @return array
     */
    public function getRecords(): array
    {
        $records = [];
        $adb = PearDatabase::getInstance();
        $query = $this->getQuery() . $this->getLimitClause();

        $result = $adb->pquery($query, $this->getQueryParameters());
        $index = $this->getBaseTableIndex();

        while ($row = $adb->fetchByAssoc($result)) {
            $recordId = (int)$row[$index];
            $records[$recordId] = Vtiger_Record_Model::getInstanceById($recordId);
        }

        return $records;
    }

    /**
     * Counts the records matching the conditions, ignoring the limit, offset and order.
     *
     * @return int Number of records
     */
    public function countRecords(): int
    {
        $query = clone $this;
        $query->reset();
        $sql = 'SELECT COUNT(DISTINCT ' . $query->getBaseTableIndexColumn() . ') AS record_count'
            . $query->getFromClause()
            . $query->getWhereClause();
        $db = PearDatabase::getInstance();
        $result = $db->pquery($sql, $query->getQueryParameters());

        return (int)$db->query_result($result, 0, 'record_count');
    }

    /**
     * Return selected values keyed by record ID and query field name, without loading record models.
     * Additional columns must belong to the base table or the entity table.
     */
    public function getProjectedRows(array $additionalColumns = []): array
    {
        $query = clone $this;
        $query->reset();
        $query->projectedColumns = [];
        $moduleFields = $query->getModuleFields() ?? [];
        $query->fields = array_intersect($query->fields, ['id', ...array_keys($moduleFields)]);
        $aliases = [];

        foreach ($query->fields as $field) {
            $definition = $moduleFields[$field] ?? false;
            $query->projectedColumns[$field] = $query->getSQLColumn($field, $definition);
        }

        foreach ($additionalColumns as $name => [$table, $column]) {
            $query->projectedColumns[$name] = $query->getQualifiedColumn($table, $column);
        }

        foreach (array_keys($query->projectedColumns) as $name) {
            $aliases['df_projection_' . count($aliases)] = $name;
        }

        $sql = $query->getQuery() . $query->getLimitClause();

        $db = PearDatabase::getInstance();
        $result = $db->pquery($sql, $query->getQueryParameters());
        $rows = [];

        while ($row = $db->fetchByAssoc($result)) {
            $values = [];

            foreach ($aliases as $alias => $name) {
                $values[$name] = decode_html($row[$alias] ?? '');
            }

            $rows[(int)$values['id']] = $values;
        }

        return $rows;
    }

    public function getSelectClauseColumnSQL()
    {
        if (null === $this->projectedColumns) {
            return parent::getSelectClauseColumnSQL();
        }

        $columns = [];

        foreach ($this->projectedColumns as $column) {
            $columns[] = $column . ' AS df_projection_' . count($columns);
        }

        return implode(', ', $columns);
    }

    public function addColumnCondition(
        string $tableName,
        string $columnName,
        string $operator,
        mixed $value
    ): self {
        $qualifiedColumn = $this->getQualifiedColumn($tableName, $columnName);
        $operator = strtoupper(trim($operator));

        if (!in_array($operator, ['=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
            throw new InvalidArgumentException('Unsupported SQL column operator.');
        }

        if ($value === null) {
            if ($operator === '=') {
                return $this->addStructuredWhereCondition($qualifiedColumn . ' IS NULL');
            }

            if (in_array($operator, ['!=', '<>'], true)) {
                return $this->addStructuredWhereCondition($qualifiedColumn . ' IS NOT NULL');
            }

            throw new InvalidArgumentException('NULL supports only equality operators.');
        }

        return $this->addStructuredWhereCondition(
            $qualifiedColumn . ' ' . $operator . ' ?',
            [$value]
        );
    }

    public function addFieldColumnCondition(string $fieldName, string $operator, mixed $value): self
    {
        $field = $this->getModuleFields()[$fieldName] ?? null;

        if (!$field) {
            throw new InvalidArgumentException('Unknown module field.');
        }

        $this->addWhereField($fieldName);

        return $this->addColumnCondition(
            $field->getTableName(),
            $field->getColumnName(),
            $operator,
            $value
        );
    }

    /**
     * Adds one parameterized contains condition across several module fields.
     * Percent and underscore in the user value are treated as literal characters.
     *
     * @param array<string> $fieldNames
     */
    public function addAnyFieldContainsCondition(array $fieldNames, string $value): self
    {
        $expressions = $parameters = [];
        $escapedValue = str_replace(['=', '%', '_'], ['==', '=%', '=_'], $value);
        $moduleFields = $this->getModuleFields();

        foreach (array_unique($fieldNames) as $fieldName) {
            $field = $moduleFields[$fieldName] ?? null;

            if (!$field) {
                continue;
            }

            $this->addWhereField($fieldName);
            $expressions[] = $this->getQualifiedColumn($field->getTableName(), $field->getColumnName())
                . " LIKE ? ESCAPE '='";
            $parameters[] = '%' . $escapedValue . '%';
        }

        if (!$expressions) {
            return $this->addStructuredWhereCondition('1=0');
        }

        return $this->addStructuredWhereCondition(
            '(' . implode(' OR ', $expressions) . ')',
            $parameters
        );
    }

    public function addColumnValuesCondition(
        string $tableName,
        string $columnName,
        array $values,
        bool $exclude = false
    ): self {
        $values = array_values($values);

        if (!$values) {
            return $this->addStructuredWhereCondition($exclude ? '1=1' : '1=0');
        }

        return $this->addStructuredWhereCondition(
            $this->getQualifiedColumn($tableName, $columnName)
            . ($exclude ? ' NOT IN (' : ' IN (')
            . generateQuestionMarks($values)
            . ')',
            $values
        );
    }

    public function addRecordIdsCondition(array $recordIds, bool $exclude = false): self
    {
        return $this->addColumnValuesCondition(
            $this->meta->getEntityBaseTable(),
            $this->getBaseTableIndex(),
            $recordIds,
            $exclude
        );
    }

    public function getQueryParameters(): array
    {
        $parameters = [];

        foreach ($this->structuredWhereConditions as $condition) {
            array_push($parameters, ...$condition['parameters']);
        }

        return $parameters;
    }

    public function getQueryData(bool $sortClause = false): array
    {
        return [
            'query' => $this->getQuery($sortClause),
            'parameters' => $this->getQueryParameters(),
        ];
    }

    public function clearConditionals(): void
    {
        parent::clearConditionals();
        $this->structuredWhereConditions = [];
        $this->reset();
    }

    public function getWhereClause(): string
    {
        if ($this->query || $this->whereClause) {
            return $this->whereClause;
        }

        $whereClause = parent::getWhereClause();

        foreach ($this->structuredWhereConditions as $condition) {
            $whereClause .= ' AND (' . $condition['expression'] . ')';
        }

        $this->whereClause = $whereClause;

        return $whereClause;
    }

    protected function addStructuredWhereCondition(string $expression, array $parameters = []): self
    {
        $this->structuredWhereConditions[] = [
            'expression' => $expression,
            'parameters' => array_values($parameters),
        ];
        $this->reset();

        return $this;
    }

    protected function getQualifiedColumn(string $tableName, string $columnName): string
    {
        if (!$this->isSqlIdentifier($tableName) || !$this->isSqlIdentifier($columnName)) {
            throw new InvalidArgumentException('Invalid SQL identifier.');
        }

        return $tableName . '.' . $columnName;
    }

    protected function isSqlIdentifier(string $value): bool
    {
        return $value !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $value) === 1;
    }
    public function getBaseTableIndex()
    {
        $baseTable = $this->meta->getEntityBaseTable();
        $moduleTableIndexList = $this->meta->getEntityTableIndexList();

        return $moduleTableIndexList[$baseTable];
    }

    public function getBaseTableIndexColumn(): string
    {
        return $this->getQualifiedColumn(
            $this->meta->getEntityBaseTable(),
            $this->getBaseTableIndex()
        );
    }

    /**
     * @return string
     */
    public function getGroupByClause(): string
    {
        return ' GROUP BY ' . implode(', ', $this->getGroupByColumns());
    }

    /**
     * @param array $columns
     * @return void
     */
    public function setGroupByColumns(array $columns): self
    {
        $this->groupByColumns = $columns;

        return $this;
    }

    /**
     * @return array
     */
    public function getGroupByColumns(): array
    {
        return $this->groupByColumns;
    }

    /**
     * @return bool
     */
    public function isGroupByClauseRequired(): bool
    {
        return $this->groupByClauseRequired;
    }

    /**
     * @param bool $value
     * @return void
     */
    public function setGroupByClauseRequired(bool $value): self
    {
        $this->groupByClauseRequired = $value;

        return $this;
    }

    public function getQuery(bool $sortClause = false): string
    {
        if (empty($this->query)) {
            $conditionedReferenceFields = [];
            $allFields = array_merge($this->fields, (array)$this->whereFields);
            foreach ($allFields as $fieldName) {
                if (in_array($fieldName, $this->referenceFieldList)) {
                    $moduleList = $this->referenceFieldInfoList[$fieldName];
                    foreach ($moduleList as $module) {
                        if (empty($this->moduleNameFields[$module])) {
                            $meta = $this->getMeta($module);
                        }
                    }
                } elseif (in_array($fieldName, $this->ownerFields)) {
                    $meta = $this->getMeta('Users');
                    $meta = $this->getMeta('Groups');
                }
            }

            $query = "SELECT ";
            $query .= $this->getSelectClauseColumnSQL();
            $query .= $this->getFromClause();
            $query .= $this->getWhereClause();

            if ($this->isGroupByClauseRequired()) {
                $query .= $this->getGroupByClause();
            }

            if ($this->isOrderByClauseRequired()) {
                $query .= $this->getOrderByClause();
            }

            $this->query = $query;

            return $query;
        } else {
            return $this->query;
        }
    }
}
