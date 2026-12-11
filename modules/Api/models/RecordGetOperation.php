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
 * Returns one record of a portal module with the fields the contact may see.
 */
class Api_RecordGetOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.get';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns one record of a portal module with its visible fields. Records of other customers are reported as not found.';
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
     * Returns the output schema: the record.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'record' => $this->getRecordSchema(),
                'label' => ['type' => 'string'],
                'items' => [
                    'type' => 'array',
                    'description' => 'Only for documents with item lines (quotes, sales orders, invoices): {id, type: product|service|text, product {id, label, module} or null, name, description, quantity, unit, '
                        . 'price, discount (null without a discount), net, tax_percent, tax, total}; amounts as {amount, currency} in the document currency, text lines have only name and description',
                ],
            ],
        ];
    }

    /**
     * Checks access before loading the record and returns its visible fields.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['record' => record data]
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $policy->checkRecordAccess($params['id'], $params['module'], Core_RecordScope_Model::ACTION_VIEW);
        // A view module (Payments) shows the record in its own module (IncomingPayment, OutgoingPayment).
        $recordModule = $policy->isViewModule($params['module']) ? (string)Vtiger_Functions::getCRMRecordType($params['id']) : $params['module'];
        $recordModel = Vtiger_Record_Model::getInstanceById($params['id'], $recordModule);
        $fieldNames = $policy->getFieldNames($params['module'], Core_RecordScope_Model::ACTION_VIEW);
        $values = Api_RecordData_Helper::getRecordValues($recordModel, $fieldNames);

        foreach ($fieldNames as $fieldName) {
            $values[$fieldName] ??= null;
        }

        $result = [
            'record' => $values,
            'label' => $this->getRecordLabel((int)$params['id']),
        ];
        $items = Api_RecordData_Helper::getInventoryItems($recordModel);

        if ($items !== null) {
            $result['items'] = $items;
        }

        return $result;
    }
}
