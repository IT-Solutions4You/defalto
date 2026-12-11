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
 * Lists the modules available to the signed-in contact with their labels and create and edit rights.
 */
class Api_ModulesListOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.modules.list';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Lists the modules available in the portal with translated labels and whether records can be created or edited.';
    }

    /**
     * Returns the output schema: list of modules.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'modules' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'label' => ['type' => 'string'],
                            'createable' => ['type' => 'boolean', 'description' => 'The contact may create records'],
                            'editable' => ['type' => 'boolean', 'description' => 'The contact may edit its records'],
                            'comments' => ['type' => 'boolean', 'description' => 'Records have comments the contact may read and add'],
                            'pdf' => ['type' => 'boolean', 'description' => 'Records can be downloaded as PDF from a template marked for the customer portal'],
                            'history' => ['type' => 'boolean', 'description' => 'The change history of records is shown (Settings → Customer Portal, tracked module)'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Returns the portal modules of the contact in the order of the portal settings.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array ['modules' => list]
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $modules = [];

        foreach (array_keys($policy->getPortalModules()) as $moduleName) {
            $modules[] = [
                'name' => $moduleName,
                'label' => decode_html(vtranslate($moduleName, $moduleName)),
                'createable' => $policy->isModuleAccessible($moduleName, Core_RecordScope_Model::ACTION_CREATE),
                'editable' => $policy->isModuleAccessible($moduleName, Core_RecordScope_Model::ACTION_EDIT),
                'comments' => $policy->hasComments($moduleName),
                'pdf' => $policy->isPdfModule($moduleName),
                'history' => $policy->isHistoryModule($moduleName),
            ];
        }

        return ['modules' => $modules];
    }
}
