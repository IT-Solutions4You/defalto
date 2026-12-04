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
 * Returns the portal home page data: the announcement from the portal settings, counters of open items
 * (tickets, unpaid invoices, active projects) and the records changed most recently, all in the contact scope.
 */
class Api_DashboardOperation_Model extends Api_PortalOperation_Model
{
    /** Number of recently changed records. */
    protected const RECENT_LIMIT = 5;

    /**
     * Counters: module => [label key, conditions [field, operator, value]] all of which must match.
     * A counter is shown only for a portal module whose fields exist.
     */
    protected const COUNTERS = [
        'HelpDesk' => ['LBL_COUNTER_OPEN_TICKETS', [['ticketstatus', '!=', 'Closed']]],
        'Invoice' => ['LBL_COUNTER_UNPAID_INVOICES', [['balance', '>', 0], ['invoicestatus', '!=', 'Cancel']]],
        'Project' => ['LBL_COUNTER_ACTIVE_PROJECTS', [['projectstatus', '!=', 'completed'], ['projectstatus', '!=', 'cancelled'], ['projectstatus', '!=', 'archived']]],
    ];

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
        return 'Returns the portal announcement, counters of open tickets, unpaid invoices and active projects, and the records changed most recently, all limited to the signed-in contact.';
    }

    /**
     * Returns the output schema: announcement, counters and recent records.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'announcement' => ['type' => 'string'],
                'counters' => ['type' => 'array', 'description' => 'Items {module, label, count}'],
                'recent' => ['type' => 'array', 'description' => 'Recently changed records {module, id, label, date (YYYY-MM-DD in the database time zone), modified_at (ISO 8601 with offset)}, newest first'],
            ],
        ];
    }

    /**
     * Returns the announcement, the counters and the recently changed records of the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array Dashboard data
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $dashboardInfo = (array)Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal')->getDashboardInfo()->get('dashboardInfo');
        $portalModules = array_keys($policy->getPortalModules());
        $counters = [];

        foreach (self::COUNTERS as $moduleName => [$labelKey, $conditions]) {
            if (!in_array($moduleName, $portalModules, true) || !$this->hasCounterFields($moduleName, $conditions)) {
                continue;
            }

            $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
            $policy->addQueryConditions($queryGenerator, $moduleName);

            foreach ($conditions as [$fieldName, $operator, $value]) {
                $queryGenerator->addFieldColumnCondition($fieldName, $operator, $value);
            }

            $counters[] = [
                'module' => $moduleName,
                'label' => Api_Message_Helper::translate($context, $labelKey),
                'count' => $queryGenerator->countRecords(),
            ];
        }

        return [
            'announcement' => decode_html((string)($dashboardInfo['announcement'] ?? '')),
            'counters' => $counters,
            'recent' => $this->getRecentRecords($policy, $portalModules),
        ];
    }

    /**
     * Tells whether all fields of the counter conditions exist in the module.
     *
     * @param string $moduleName Module name
     * @param array  $conditions Conditions [field, operator, value]
     * @return bool True when the counter can be computed
     */
    protected function hasCounterFields(string $moduleName, array $conditions): bool
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);

        foreach ($conditions as [$fieldName]) {
            if (!$moduleModel->getField($fieldName)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the records of the portal modules changed most recently, in the contact scope. Shared catalogs
     * (FAQ, Products and Services visible to all contacts) are not records of the contact and are left out.
     *
     * @param Api_PortalPolicy_Model $policy        Contact policy
     * @param array                  $portalModules Portal module names
     * @return array List of {module, id, label, date, modified_at}, newest first
     */
    protected function getRecentRecords(Api_PortalPolicy_Model $policy, array $portalModules): array
    {
        $recent = [];

        foreach ($portalModules as $moduleName) {
            if ($policy->isSharedCatalogModule($moduleName)) {
                continue;
            }

            $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
            $queryGenerator->setFields(['id', 'modifiedtime']);
            $policy->addQueryConditions($queryGenerator, $moduleName);
            $queryGenerator->setOrderByColumns(['vtiger_crmentity.modifiedtime' => 'DESC', $queryGenerator->getBaseTableIndexColumn() => 'DESC']);
            $queryGenerator->setOrderByClauseRequired(true);
            $queryGenerator->setLimit(self::RECENT_LIMIT);

            foreach ($queryGenerator->getProjectedRows() as $recordId => $row) {
                $recent[] = ['module' => $moduleName, 'id' => (int)$recordId, 'modified' => (string)$row['modifiedtime']];
            }
        }

        usort($recent, fn(array $first, array $second) => [$second['modified'], $second['id']] <=> [$first['modified'], $first['id']]);
        $records = [];

        foreach (array_slice($recent, 0, self::RECENT_LIMIT) as $item) {
            $modifiedAt = (string)Api_RecordData_Helper::convertDateTime($item['modified']);
            $records[] = [
                'module' => $item['module'],
                'id' => $item['id'],
                'label' => $this->getRecordLabel($item['id']),
                // date is the database date; clients show modified_at in their own time zone.
                'date' => substr($modifiedAt, 0, 10),
                'modified_at' => $modifiedAt,
            ];
        }

        return $records;
    }
}
