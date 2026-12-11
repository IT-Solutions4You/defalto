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
 * Lists records of a portal module limited to the contact scope, with equality filters, full-text search,
 * sorting and paging.
 */
class Api_RecordsListOperation_Model extends Api_PortalOperation_Model
{
    /** Field types searched by the search parameter. */
    protected const SEARCH_FIELD_TYPES = ['string', 'text', 'email', 'phone', 'url', 'picklist', 'salutation'];

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.list';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Lists records of a portal module visible to the signed-in contact. Supports equality filters on visible fields, text search, sorting and paging.';
    }

    /**
     * Returns the input schema: module, filter, search, sort, fields and paging.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'filter' => ['type' => 'object', 'description' => 'Field name => exact value; all conditions must match'],
                'search' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Text searched in the visible text fields'],
                'sort' => [
                    'type' => 'object',
                    'required' => ['field'],
                    'properties' => [
                        'field' => ['type' => 'string', 'maxLength' => 100],
                        'direction' => ['type' => 'string', 'enum' => ['asc', 'desc'], 'default' => 'asc'],
                    ],
                ],
                'fields' => ['type' => 'array', 'maxItems' => 50, 'items' => ['type' => 'string', 'maxLength' => 100], 'description' => 'Fields to return; the list fields (list: true in portal.module.describe) when omitted'],
                'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => Api_Config_Model::getInt('max_page_size'), 'default' => 20],
            ],
        ];
    }

    /**
     * Returns the output schema: records and paging.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Paging is sent in meta: page, limit (the limit actually used) and total',
            'properties' => [
                'records' => ['type' => 'array', 'items' => $this->getRecordSchema()],
            ],
        ];
    }

    /**
     * Builds the list query with the contact scope and returns one page of records.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Records and paging
     * @throws Exception ACCESS_DENIED or VALIDATION_FAILED
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $this->checkModuleAccess($policy, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $visibleFields = $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $fieldNames = $this->getRequestedFields($params['fields'] ?? null, $visibleFields, $policy->getListFieldNames($moduleName));

        if ($policy->isViewModule($moduleName)) {
            return $this->getViewRecords($context, $policy, $moduleName, $params, $visibleFields, $fieldNames);
        }

        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->setFields(['id', ...$fieldNames, ...Api_RecordData_Helper::getAdditionalListFields($moduleModel, $fieldNames)]);
        $policy->addQueryConditions($queryGenerator, $moduleName);
        $this->addFilterConditions($queryGenerator, (array)($params['filter'] ?? []), $visibleFields);

        if (isset($params['search']) && trim($params['search']) !== '') {
            $queryGenerator->addAnyFieldContainsCondition($this->getSearchFields($moduleModel, $visibleFields), trim($params['search']));
        }

        $total = $queryGenerator->countRecords();
        $this->setOrder($queryGenerator, $moduleModel, $params['sort'] ?? null, $visibleFields);
        $queryGenerator->setLimit($params['limit']);
        $queryGenerator->setOffset(($params['page'] - 1) * $params['limit']);
        $rows = $queryGenerator->getProjectedRows();
        $this->retrieveReferenceLabels($moduleModel, $fieldNames, $rows);
        $records = [];

        foreach ($rows as $recordId => $row) {
            $records[] = Api_RecordData_Helper::getRowValues($moduleModel, (int)$recordId, $row, $fieldNames);
        }

        $context->setResponseMeta(['page' => $params['page'], 'limit' => $params['limit'], 'total' => $total]);

        return ['records' => $records];
    }

    /**
     * Lists the records of a view module (for example Payments): the records of every source module in the contact
     * scope, merged by the requested order (the last modification, newest first, by default). Each source returns
     * at most the rows up to the requested page, so the merged page is exact. A filter on a field a source does not
     * have leaves that source out; a sort field it does not have sorts its rows last.
     *
     * @param Core_OperationContext_Model $context       Call context
     * @param Api_PortalPolicy_Model      $policy        Contact policy
     * @param string                      $viewModule    View module
     * @param array                       $params        Validated parameters
     * @param array                       $visibleFields Fields of the view visible to the contact
     * @param array                       $fieldNames    Returned fields
     * @return array ['records' => list]
     * @throws Exception VALIDATION_FAILED for a field that is not visible
     */
    protected function getViewRecords(Core_OperationContext_Model $context, Api_PortalPolicy_Model $policy, string $viewModule, array $params, array $visibleFields, array $fieldNames): array
    {
        $sort = $params['sort'] ?? null;
        $filter = (array)($params['filter'] ?? []);
        $descending = $sort === null || $sort['direction'] === 'desc';
        $total = 0;
        $rows = [];

        if ($sort !== null && !in_array($sort['field'], $visibleFields, true)) {
            throw new Exception('params.sort.field: ' . $sort['field'] . ' is not available', Core_OperationError_Helper::VALIDATION_FAILED);
        }

        foreach ($policy->getViewSourceModules($viewModule) as $sourceModule) {
            $sourceModel = Vtiger_Module_Model::getInstance($sourceModule);
            $sourceVisible = array_values(array_filter($visibleFields, fn(string $fieldName) => (bool)$sourceModel->getField($fieldName)));
            $sourceFields = array_values(array_intersect($fieldNames, $sourceVisible));

            if (array_diff(array_keys($filter), $sourceVisible) && !array_diff(array_keys($filter), $visibleFields)) {
                continue;
            }

            $queryGenerator = Core_QueryGenerator_Model::getInstance($sourceModule);
            $queryGenerator->setFields(['id', ...$sourceFields, ...Api_RecordData_Helper::getAdditionalListFields($sourceModel, $sourceFields)]);
            $policy->addQueryConditions($queryGenerator, $sourceModule);
            $this->addFilterConditions($queryGenerator, $filter, $sourceVisible);

            if (isset($params['search']) && trim($params['search']) !== '') {
                $queryGenerator->addAnyFieldContainsCondition($this->getSearchFields($sourceModel, $sourceVisible), trim($params['search']));
            }

            $total += $queryGenerator->countRecords();
            $sourceSort = $sort !== null && in_array($sort['field'], $sourceVisible, true) ? $sort : null;
            $this->setOrder($queryGenerator, $sourceModel, $sourceSort, $sourceVisible);
            $queryGenerator->setLimit($params['page'] * $params['limit']);
            $queryGenerator->setOffset(0);
            $sortColumn = ['vtiger_crmentity', 'modifiedtime'];

            if ($sort !== null) {
                $sortField = $sourceModel->getField($sort['field']);
                $sortColumn = $sourceSort !== null ? [$sortField->get('table'), $sortField->get('column')] : null;
            }

            $projectedRows = $queryGenerator->getProjectedRows($sortColumn !== null ? ['df_view_sort' => $sortColumn] : []);
            $this->retrieveReferenceLabels($sourceModel, $sourceFields, $projectedRows);

            foreach ($projectedRows as $recordId => $row) {
                $rows[] = ['module' => $sourceModel, 'id' => (int)$recordId, 'row' => $row, 'fields' => $sourceFields, 'sort' => $row['df_view_sort'] ?? null];
            }
        }

        usort($rows, function (array $first, array $second) use ($descending): int {
            $order = $this->compareSortValues($first['sort'], $second['sort']);

            return ($descending ? -$order : $order) ?: $second['id'] <=> $first['id'];
        });

        $records = [];

        foreach (array_slice($rows, ($params['page'] - 1) * $params['limit'], $params['limit']) as $item) {
            $values = Api_RecordData_Helper::getRowValues($item['module'], $item['id'], $item['row'], $item['fields']);

            foreach ($fieldNames as $fieldName) {
                $values[$fieldName] ??= null;
            }

            $records[] = $values;
        }

        $context->setResponseMeta(['page' => $params['page'], 'limit' => $params['limit'], 'total' => $total]);

        return ['records' => $records];
    }

    /**
     * Compares two sort values of a view list: numbers as numbers, other values as text; a missing value (a field
     * the source does not have) sorts after the others in ascending order.
     *
     * @param mixed $first  First value
     * @param mixed $second Second value
     * @return int Negative, zero or positive
     */
    protected function compareSortValues(mixed $first, mixed $second): int
    {
        if ($first === null || $second === null) {
            return ($first === null) <=> ($second === null);
        }

        if (is_numeric($first) && is_numeric($second)) {
            return (float)$first <=> (float)$second;
        }

        return strcmp((string)$first, (string)$second);
    }

    /**
     * Returns the requested fields, or the list fields when none were requested.
     *
     * @param array|null $requested     Field names sent by the client
     * @param array      $visibleFields Fields visible to the contact
     * @param array      $listFields    Columns of the record list
     * @return array Field names
     * @throws Exception VALIDATION_FAILED for a field that is not visible
     */
    protected function getRequestedFields(?array $requested, array $visibleFields, array $listFields): array
    {
        if (empty($requested)) {
            return $listFields;
        }

        foreach ($requested as $fieldName) {
            if (!in_array($fieldName, $visibleFields, true)) {
                throw new Exception('params.fields: ' . $fieldName . ' is not available', Core_OperationError_Helper::VALIDATION_FAILED);
            }
        }

        return array_values(array_unique($requested));
    }

    /**
     * Adds the equality filters of the client.
     *
     * @param Core_QueryGenerator_Model $queryGenerator Record query
     * @param array                     $filter         Field name => value
     * @param array                     $visibleFields  Fields visible to the contact
     * @return void
     * @throws Exception VALIDATION_FAILED for a field that is not visible or a value that is not scalar
     */
    protected function addFilterConditions(Core_QueryGenerator_Model $queryGenerator, array $filter, array $visibleFields): void
    {
        foreach ($filter as $fieldName => $value) {
            if (!in_array($fieldName, $visibleFields, true)) {
                throw new Exception('params.filter.' . $fieldName . ' is not available', Core_OperationError_Helper::VALIDATION_FAILED);
            }

            if (!is_scalar($value) && $value !== null) {
                throw new Exception('params.filter.' . $fieldName . ' must be a single value', Core_OperationError_Helper::VALIDATION_FAILED);
            }

            $queryGenerator->addFieldColumnCondition($fieldName, '=', is_bool($value) ? (int)$value : $value);
        }
    }

    /**
     * Returns the visible text fields searched by the search parameter.
     *
     * @param Vtiger_Module_Model $moduleModel   Module
     * @param array               $visibleFields Fields visible to the contact
     * @return array Field names
     */
    protected function getSearchFields(Vtiger_Module_Model $moduleModel, array $visibleFields): array
    {
        return array_values(array_filter(
            $visibleFields,
            fn(string $fieldName) => in_array($moduleModel->getField($fieldName)->getFieldDataType(), self::SEARCH_FIELD_TYPES, true)
        ));
    }

    /**
     * Sorts by the requested visible field, otherwise by the last modification, newest first.
     *
     * @param Core_QueryGenerator_Model $queryGenerator Record query
     * @param Vtiger_Module_Model       $moduleModel    Module
     * @param array|null                $sort           ['field' => name, 'direction' => asc|desc]
     * @param array                     $visibleFields  Fields visible to the contact
     * @return void
     * @throws Exception VALIDATION_FAILED for a field that is not visible
     */
    protected function setOrder(Core_QueryGenerator_Model $queryGenerator, Vtiger_Module_Model $moduleModel, ?array $sort, array $visibleFields): void
    {
        $orderColumns = ['vtiger_crmentity.modifiedtime' => 'DESC'];

        if ($sort !== null) {
            if (!in_array($sort['field'], $visibleFields, true)) {
                throw new Exception('params.sort.field: ' . $sort['field'] . ' is not available', Core_OperationError_Helper::VALIDATION_FAILED);
            }

            $fieldModel = $moduleModel->getField($sort['field']);
            $orderColumns = [$fieldModel->get('table') . '.' . $fieldModel->get('column') => strtoupper($sort['direction'])];
        }

        // The record id keeps the order stable between pages when the sort values are equal.
        $orderColumns[$queryGenerator->getBaseTableIndexColumn()] = 'DESC';
        $queryGenerator->setOrderByColumns($orderColumns);
        $queryGenerator->setOrderByClauseRequired(true);
    }

    /**
     * Loads the labels of all referenced records of the page at once, so display values need no query per row.
     *
     * @param Vtiger_Module_Model $moduleModel Module
     * @param array               $fieldNames  Returned fields
     * @param array               $rows        Record id => field values
     * @return void
     */
    protected function retrieveReferenceLabels(Vtiger_Module_Model $moduleModel, array $fieldNames, array $rows): void
    {
        $recordIds = array_keys($rows);

        foreach ($fieldNames as $fieldName) {
            if ($moduleModel->getField($fieldName)->getFieldDataType() !== 'reference') {
                continue;
            }

            foreach ($rows as $row) {
                if ((int)($row[$fieldName] ?? 0) > 0) {
                    $recordIds[] = (int)$row[$fieldName];
                }
            }
        }

        if (!empty($recordIds)) {
            Vtiger_Functions::getCRMRecordLabels('', array_values(array_unique($recordIds)));
        }
    }
}
