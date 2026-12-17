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
 * Describes the fields of a portal module that the contact may see, with types, picklist values and
 * whether the contact may write them.
 */
class Api_ModuleDescribeOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.module.describe';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Describes the fields of a portal module: translated labels, types, mandatory flag, picklist values and whether the field can be written on create and edit.';
    }

    /**
     * Returns the input schema: module name.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module'],
            'properties' => ['module' => $this->getModuleSchema()],
        ];
    }

    /**
     * Returns the output schema: module labels, rights and fields.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'module' => ['type' => 'string'],
                'label' => ['type' => 'string'],
                'fields' => [
                    'type' => 'array',
                    'description' => 'Fields in the order of the CRM detail: name, label, type, block (translated), block_name (untranslated, e.g. LBL_ITEM_DETAILS), list, list_sequence (column position in the record list, record number first; null outside the list), editable, mandatory, options [{value, label}], default',
                    'items' => ['type' => 'object'],
                ],
            ],
        ];
    }

    /**
     * Returns the readable fields of the module; writable on create or edit is reported per field.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array Module description
     * @throws Exception ACCESS_DENIED for a module not available to the contact
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $this->checkModuleAccess($policy, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);
        $canCreate = $policy->isModuleAccessible($moduleName, Core_RecordScope_Model::ACTION_CREATE);
        $canEdit = $policy->isModuleAccessible($moduleName, Core_RecordScope_Model::ACTION_EDIT);
        $writableFields = array_unique(array_merge(
            $canCreate ? $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_CREATE) : [],
            $canEdit ? $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_EDIT) : []
        ));
        $listFields = $policy->getListFieldNames($moduleName);
        $fields = [];

        foreach ($policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_VIEW) as $fieldName) {
            $listPosition = array_search($fieldName, $listFields, true);
            $fields[] = Api_RecordData_Helper::getFieldDescription(
                $moduleModel->getField($fieldName),
                in_array($fieldName, $writableFields, true),
                false !== $listPosition
            ) + ['list_sequence' => false !== $listPosition ? $listPosition + 1 : null];
        }

        return [
            'module' => $moduleName,
            'label' => decode_html(vtranslate($moduleName, $moduleName)),
            'fields' => $fields,
        ];
    }
}
