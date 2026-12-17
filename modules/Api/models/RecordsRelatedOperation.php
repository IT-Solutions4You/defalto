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
 * Returns the records related to a record of the contact, grouped by portal module: only modules shown in the
 * portal and only records the contact may see, at most RECORDS_LIMIT per group (total is the full count). Every related
 * module selected in Settings → Customer Portal is returned, also without records (total 0).
 */
class Api_RecordsRelatedOperation_Model extends Api_PortalOperation_Model
{
    /** Records returned in one group. */
    protected const RECORDS_LIMIT = 20;

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.related';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the records related to a record visible to the signed-in contact, grouped by portal module (also modules without records), with the list fields of each group.';
    }

    /**
     * Returns the input schema: module and record id.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'id'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'id' => $this->getRecordIdSchema(),
            ],
        ];
    }

    /**
     * Returns the output schema: groups of related records.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'related' => [
                    'type' => 'array',
                    'description' => 'Groups {module, label, total, fields (as in portal.module.describe, list fields only), records (flat records, newest first)}',
                ],
            ],
        ];
    }

    /**
     * Checks access to the record and returns its related records by module.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['related' => groups]
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $groups = [];

        foreach ($policy->getRelatedModuleNames($moduleName) as $relatedModule) {
            // Modules without related records are returned too (total 0), so the portal shows every selected module.
            $groups[] = $this->getGroup($policy, $relatedModule, $policy->getRelatedRecordIdsOf($recordId, $moduleName, $relatedModule));
        }

        return ['related' => $groups];
    }

    /**
     * Returns one group of related records with the list fields of the module.
     *
     * @param Api_PortalPolicy_Model $policy        Contact policy
     * @param string                 $relatedModule Related module
     * @param array                  $relatedIds    Related record ids visible to the contact
     * @return array ['module', 'label', 'total', 'fields', 'records']
     */
    protected function getGroup(Api_PortalPolicy_Model $policy, string $relatedModule, array $relatedIds): array
    {
        $moduleModel = Vtiger_Module_Model::getInstance($relatedModule);
        $fieldNames = $policy->getListFieldNames($relatedModule);
        $fields = [];
        $records = [];

        foreach ($fieldNames as $fieldName) {
            $fields[] = Api_RecordData_Helper::getFieldDescription($moduleModel->getField($fieldName), false, true);
        }

        if (!empty($relatedIds)) {
            $queryGenerator = Core_QueryGenerator_Model::getInstance($relatedModule);
            $queryGenerator->setFields(['id', ...$fieldNames, ...Api_RecordData_Helper::getAdditionalListFields($moduleModel, $fieldNames)]);
            $queryGenerator->addRecordIdsCondition($relatedIds);
            $queryGenerator->setOrderByColumns(['vtiger_crmentity.modifiedtime' => 'DESC', $queryGenerator->getBaseTableIndexColumn() => 'DESC']);
            $queryGenerator->setOrderByClauseRequired(true);
            $queryGenerator->setLimit(self::RECORDS_LIMIT);

            foreach ($queryGenerator->getProjectedRows() as $recordId => $row) {
                $records[] = Api_RecordData_Helper::getRowValues($moduleModel, (int)$recordId, $row, $fieldNames);
            }
        }

        return [
            'module' => $relatedModule,
            'label' => decode_html(vtranslate($relatedModule, $relatedModule)),
            'total' => count($relatedIds),
            'fields' => $fields,
            'records' => $records,
        ];
    }
}
