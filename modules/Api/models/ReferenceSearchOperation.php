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
 * Searches the records a contact may choose in a reference field of a portal form (for example the product of a
 * ticket). Only reference fields the contact may fill in are searchable, and only records of the referenced portal
 * modules in the contact scope are returned, the same records portal.records.save accepts.
 */
class Api_ReferenceSearchOperation_Model extends Api_PortalOperation_Model
{
    /** Largest number of returned records. */
    protected const MAX_LIMIT = 20;

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.reference.search';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Searches the records the signed-in contact may choose in an editable reference field of a portal module, by their name. '
            . 'Returns the records ordered by name; an empty search returns the first records.';
    }

    /**
     * Returns the input schema: module and reference field of the form, search text and limit.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'field'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'field' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Reference field of the module, editable according to portal.module.describe'],
                'search' => ['type' => 'string', 'maxLength' => 100, 'default' => '', 'description' => 'Text searched in the record names'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'default' => 10],
            ],
        ];
    }

    /**
     * Returns the output schema: the found records.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'records' => ['type' => 'array', 'description' => 'Records {id, label, module} ordered by label; id is the value of the field in portal.records.save'],
            ],
        ];
    }

    /**
     * Searches the records of the referenced portal modules in the contact scope.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['records' => [['id', 'label', 'module'], ...]]
     * @throws Exception ACCESS_DENIED for a module the contact may not change, VALIDATION_FAILED for another field
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $this->checkModuleAccess($policy, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $fieldModel = Vtiger_Module_Model::getInstance($moduleName)->getField($params['field']);

        if (!$fieldModel || !$policy->isReferenceFieldWritable($moduleName, $fieldModel)) {
            throw new Exception('params.field: ' . $params['field'] . ' is not available', Core_OperationError_Helper::VALIDATION_FAILED);
        }

        $search = trim($params['search']);
        $records = [];

        foreach ($policy->getReferenceModuleNames($fieldModel) as $referenceModule) {
            array_push($records, ...$this->retrieveRecords($policy, $referenceModule, $search, $params['limit']));
        }

        usort($records, fn(array $first, array $second) => [mb_strtolower($first['label']), $first['id']] <=> [mb_strtolower($second['label']), $second['id']]);

        return ['records' => array_slice($records, 0, $params['limit'])];
    }

    /**
     * Returns the records of one module in the contact scope whose name contains the search text.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param string                 $moduleName Referenced portal module
     * @param string                 $search     Search text, empty for the first records
     * @param int                    $limit      Largest number of records
     * @return array List of ['id', 'label', 'module']
     */
    protected function retrieveRecords(Api_PortalPolicy_Model $policy, string $moduleName, string $search, int $limit): array
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $nameFields = $this->getNameFieldNames($moduleModel);

        if (empty($nameFields)) {
            return [];
        }

        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->setFields(['id', ...$nameFields]);
        $policy->addQueryConditions($queryGenerator, $moduleName);

        if ($search !== '') {
            $queryGenerator->addAnyFieldContainsCondition($nameFields, $search);
        }

        $firstNameField = $moduleModel->getField($nameFields[0]);
        $queryGenerator->setOrderByColumns([
            $firstNameField->get('table') . '.' . $firstNameField->get('column') => 'ASC',
            $queryGenerator->getBaseTableIndexColumn() => 'ASC',
        ]);
        $queryGenerator->setOrderByClauseRequired(true);
        $queryGenerator->setLimit($limit);
        $recordIds = array_map('intval', array_keys($queryGenerator->getProjectedRows()));
        $labels = empty($recordIds) ? [] : (array)Vtiger_Functions::getCRMRecordLabels($moduleName, $recordIds);
        $records = [];

        foreach ($recordIds as $recordId) {
            $records[] = ['id' => $recordId, 'label' => decode_html((string)($labels[$recordId] ?? '')), 'module' => $moduleName];
        }

        return $records;
    }

    /**
     * Returns the fields forming the record name of a module (vtiger_entityname stores their columns).
     *
     * @param Vtiger_Module_Model $moduleModel Module
     * @return array Field names
     */
    protected function getNameFieldNames(Vtiger_Module_Model $moduleModel): array
    {
        $fieldNames = [];

        foreach ((array)$moduleModel->getNameFields() as $column) {
            $fieldModel = $moduleModel->getFieldByColumn(trim((string)$column)) ?: $moduleModel->getField(trim((string)$column));

            if ($fieldModel) {
                $fieldNames[] = $fieldModel->getName();
            }
        }

        return array_values(array_unique($fieldNames));
    }
}
