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
                'fields' => ['type' => 'array', 'maxItems' => 50, 'items' => ['type' => 'string', 'maxLength' => 100], 'description' => 'Fields to return; all visible fields when omitted'],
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
            'properties' => [
                'records' => ['type' => 'array', 'items' => $this->getRecordSchema()],
                'page' => ['type' => 'integer'],
                'limit' => ['type' => 'integer'],
                'total' => ['type' => 'integer'],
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
        $fieldNames = $this->getRequestedFields($params['fields'] ?? null, $visibleFields);

        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->setFields(['id', ...$fieldNames]);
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
            $fields = [];

            foreach ($fieldNames as $fieldName) {
                $fields[$fieldName] = Api_RecordData_Helper::getFieldData($moduleModel->getField($fieldName), $row[$fieldName] ?? null);
            }

            $records[] = [
                'id' => (int)$recordId,
                'module' => $moduleName,
                'label' => decode_html((string)Vtiger_Functions::getCRMRecordLabel($recordId)),
                'fields' => $fields,
            ];
        }

        return [
            'records' => $records,
            'page' => $params['page'],
            'limit' => $params['limit'],
            'total' => $total,
        ];
    }

    /**
     * Returns the requested fields, or all visible fields when none were requested.
     *
     * @param array|null $requested     Field names sent by the client
     * @param array      $visibleFields Fields visible to the contact
     * @return array Field names
     * @throws Exception VALIDATION_FAILED for a field that is not visible
     */
    protected function getRequestedFields(?array $requested, array $visibleFields): array
    {
        if (empty($requested)) {
            return $visibleFields;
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
