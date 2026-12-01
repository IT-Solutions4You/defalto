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
 * Returns the portal home page data: the announcement from the portal settings and the number of records
 * the contact can see in each portal module.
 */
class Api_DashboardOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.dashboard';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the portal announcement and the number of records visible to the signed-in contact in each portal module.';
    }

    /**
     * Returns the output schema: announcement and module counts.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'announcement' => ['type' => 'string'],
                'modules' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'label' => ['type' => 'string'],
                            'count' => ['type' => 'integer'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Returns the announcement and counts the records of each portal module in the contact scope.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array Dashboard data
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $dashboardInfo = (array)Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getDashboardInfo()->get('dashboardInfo');
        $modules = [];

        foreach (array_keys($policy->getPortalModules()) as $moduleName) {
            $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
            $policy->addQueryConditions($queryGenerator, $moduleName);
            $modules[] = [
                'name' => $moduleName,
                'label' => decode_html(vtranslate($moduleName, $moduleName)),
                'count' => $queryGenerator->countRecords(),
            ];
        }

        return [
            'announcement' => decode_html((string)($dashboardInfo['announcement'] ?? '')),
            'modules' => $modules,
        ];
    }
}
